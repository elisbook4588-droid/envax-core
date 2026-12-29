#requires -Version 7.4
# One synthetic RC050 sale only. Stream a custom archive directly between
# native commands (PowerShell 7.4+); never materialize a dump on the host.
$ErrorActionPreference = 'Stop'
$PSNativeCommandUseErrorActionPreference = $true
Push-Location (Split-Path $PSScriptRoot -Parent)
try {
    $endpoint = if ($env:DOCKER_HOST) { $env:DOCKER_HOST } else {
        docker context inspect --format '{{.Endpoints.docker.Host}}'
    }
    if ($endpoint -notmatch '^(npipe|unix)://') { throw 'Local Docker only.' }
    $source = docker compose -p envax-pos-v1-local ps -q postgres
    if ($source -notmatch '^[a-f0-9]{64}$') { throw 'Expected one local PostgreSQL container.' }
    $query = @'
SELECT s.id, s.sale_number, s.total_amount, c.expected_amount, b.quantity_on_hand, a.id
FROM sales s
JOIN users u ON u.id=s.user_id AND u.email='pos-integration@envax.local'
JOIN organizations o ON o.id=s.organization_id AND o.slug='envax-pos-local-integration'
JOIN customers k ON k.id=s.customer_id AND k.customer_number='ENVAX-LOCAL-001'
JOIN sale_lines l ON l.sale_id=s.id AND l.quantity=2 AND l.unit_price=4500 AND l.line_total=9000
JOIN products p ON p.id=l.product_id AND p.sku='ENVAX-LOCAL-VASO-7OZ'
JOIN sale_payments pay ON pay.sale_id=s.id AND pay.amount=9000 AND pay.method='cash' AND pay.status='captured'
JOIN cash_sessions c ON c.id=s.cash_session_id AND c.opening_amount=50000 AND c.expected_amount=59000
JOIN cash_movements m ON m.cash_session_id=c.id AND m.reference_document=s.sale_number
    AND m.reference_type='sale' AND m.movement_type='income' AND m.amount=9000
JOIN stock_balances b ON b.product_id=p.id AND b.location='DEFAULT' AND b.quantity_on_hand=23
JOIN stock_movements w ON w.product_id=p.id AND w.reference_document=s.sale_number
    AND w.reference_type='sale' AND w.movement_type='issue' AND w.quantity=-2
JOIN audit_logs a ON a.subject_id=s.id AND a.user_id=u.id AND a.action='sales.sale.completed' AND a.subject_type='sale'
WHERE s.status='completed' AND s.currency='COP' AND s.total_amount=9000
    AND (SELECT count(*) FROM users)=1 AND (SELECT count(*) FROM organizations)=1
    AND (SELECT count(*) FROM customers)=1 AND (SELECT count(*) FROM products)=1
    AND (SELECT count(*) FROM sales)=1 AND (SELECT count(*) FROM sale_payments)=1
    AND (SELECT count(*) FROM sale_lines)=1 AND (SELECT count(*) FROM stock_movements)=1
    AND (SELECT count(*) FROM cash_movements)=1 AND (SELECT count(*) FROM cash_sessions)=1;
'@
    function Read-Sale($container) {
        $rows = @(docker exec $container psql -XAt -U envax_local -d envax_local -v ON_ERROR_STOP=1 -c $query)
        if ($rows.Count -ne 1) { throw 'Expected exactly one complete RC050 synthetic sale with matching ledger entries.' }
        $rows[0]
    }
    $before = Read-Sale $source
    $target = docker run --pull=never --rm -d --network none --tmpfs /var/lib/postgresql/data:rw,size=256m `
        -e POSTGRES_HOST_AUTH_METHOD=trust -e POSTGRES_USER=envax_local -e POSTGRES_DB=envax_local `
        postgres:16-alpine -c "listen_addresses=localhost"
    try {
        $deadline = (Get-Date).AddSeconds(120)
        # TCP is available only once the entrypoint's temporary socket-only server exits.
        do {
            Start-Sleep -Seconds 2
            $ready = docker exec $target sh -c 'pg_isready -q -h localhost -U envax_local -d envax_local && echo ready || echo waiting'
            if ((Get-Date) -gt $deadline) { throw 'Restore target startup timed out.' }
        } until ($ready -eq 'ready')
        docker exec $source pg_dump -U envax_local -d envax_local -Fc --lock-wait-timeout=5s |
            docker exec -i $target pg_restore --single-transaction --no-owner --no-privileges -U envax_local -d envax_local
        if ((Read-Sale $target) -cne $before) { throw 'Restored ledger does not match source.' }
        Write-Output "PASS: restored sale ID|number|COP|expected cash|stock|audit ID: $before"
    } finally {
        docker stop -t 10 $target | Out-Null
    }
} finally {
    Pop-Location
}
