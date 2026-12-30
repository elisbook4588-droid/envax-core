# Read-only inventory for ENVAX Windows worktrees (PowerShell 5.1+).
# Does NOT fetch, pull, commit, push, reset, or print remote URLs / file contents.
param(
    [string[]] $Roots = @(
        'D:\ENVAX-OS\ENVAX-CORE-WORKTREE',
        'D:\ENVAX-OS\ENVAX_RC050',
        'D:\core\core-comercial',
        'D:\ENVAX-OS\Minicrm',
        'D:\Minicrm',
        'D:\ENVAX-OS\HOLAMIGO\01-erp\holamigo-15'
    ),
    [string] $OutputPath = (Join-Path $env:TEMP 'envax-worktree-inventory.md')
)

function Get-GitOutput {
    param([string] $Directory, [string[]] $Arguments)
    $result = & git -C $Directory @Arguments 2>$null
    if ($LASTEXITCODE -ne 0) { return '' }
    return (($result | Out-String).Trim())
}

$rows = New-Object System.Collections.Generic.List[string]
$rows.Add('# ENVAX — Inventario local de Git')
$rows.Add('Generado: ' + (Get-Date).ToString('yyyy-MM-dd HH:mm:ss zzz'))
$rows.Add('Sin fetch; las cifras ahead/behind usan referencias remotas guardadas en este equipo.')
$rows.Add('')
$seen = @{}

foreach ($candidate in $Roots) {
    if (-not (Test-Path -LiteralPath $candidate -PathType Container)) { continue }
    $actualRoot = Get-GitOutput -Directory $candidate -Arguments @('rev-parse', '--show-toplevel')
    if (-not $actualRoot) { continue }
    $rootKey = $actualRoot.ToLowerInvariant()
    if ($seen.ContainsKey($rootKey)) { continue }
    $seen[$rootKey] = $true

    $branch = Get-GitOutput -Directory $actualRoot -Arguments @('branch', '--show-current')
    $head = Get-GitOutput -Directory $actualRoot -Arguments @('rev-parse', '--short=12', 'HEAD')
    $last = Get-GitOutput -Directory $actualRoot -Arguments @('log', '-1', '--format=%cs %s')
    $upstream = Get-GitOutput -Directory $actualRoot -Arguments @('rev-parse', '--abbrev-ref', '--symbolic-full-name', '@{upstream}')
    $changes = Get-GitOutput -Directory $actualRoot -Arguments @('status', '--porcelain=v1', '--untracked-files=normal')
    $dirtyCount = if ($changes) { @($changes -split "`r?`n").Count } else { 0 }
    $aheadBehind = if ($upstream) { Get-GitOutput -Directory $actualRoot -Arguments @('rev-list', '--left-right', '--count', 'HEAD...@{upstream}') } else { '' }
    $notPublished = if ($upstream) { Get-GitOutput -Directory $actualRoot -Arguments @('log', '--format=%h %cs %s', '@{upstream}..HEAD') } else { '' }
    $worktrees = Get-GitOutput -Directory $actualRoot -Arguments @('worktree', 'list', '--porcelain')

    $rows.Add('## ' + $actualRoot)
    $rows.Add('- Rama: `' + $branch + '`')
    $rows.Add('- HEAD: `' + $head + '`')
    $rows.Add('- Último commit: ' + $last)
    $rows.Add('- Upstream: `' + $(if ($upstream) { $upstream } else { '(sin seguimiento)' }) + '`')
    $rows.Add('- Cambios sin commit (entradas de status): **' + $dirtyCount + '**')
    $rows.Add('- Ahead/behind respecto al tracking local (ahead behind): `' + $(if ($aheadBehind) { $aheadBehind } else { '(no disponible)' }) + '`')
    if ($notPublished) {
        $rows.Add('- Commits locales aún ausentes del tracking guardado:')
        $rows.Add('```text')
        $rows.Add($notPublished)
        $rows.Add('```')
    }
    if ($worktrees) {
        $rows.Add('- Worktrees asociados:')
        $rows.Add('```text')
        $rows.Add($worktrees)
        $rows.Add('```')
    }
    $rows.Add('')
}

if ($seen.Count -eq 0) {
    $rows.Add('No se encontraron los checkouts en las rutas sugeridas. Vuelve a ejecutar con -Roots "D:\ruta1","D:\ruta2".')
}
$directory = Split-Path -Parent $OutputPath
if ($directory -and -not (Test-Path $directory)) { New-Item -ItemType Directory -Path $directory -Force | Out-Null }
$rows | Set-Content -LiteralPath $OutputPath -Encoding UTF8
Write-Host "Informe de repositorios generado: $OutputPath"
Write-Host "No se hizo ningún cambio en los repositorios."
