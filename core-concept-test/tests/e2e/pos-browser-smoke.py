"""Browser acceptance with synthetic data ONLY. Requires a disposable local SQLite runtime.

Run in CI, never against production. Capture search/cart/checkout, then simulate a
committed server sale whose HTTP response is lost, reload, and safely retry.
"""
import os
import sqlite3
from pathlib import Path

from playwright.sync_api import sync_playwright, expect

BASE = os.environ.get("ENVAX_BROWSER_BASE", "http://127.0.0.1:18000")
DB_FILE = Path(os.environ["ENVAX_BROWSER_SQLITE_DB"])
OUT = Path("artifacts/pos-browser")
OUT.mkdir(parents=True, exist_ok=True)
TEAM = "/envax-pos-local-integration"


def add_one_product(page):
    search = page.locator("#pos-search")
    search.fill("ENVAX-LOCAL-VASO")
    expect(page.get_by_text("Vaso 7 oz de integración (FICTICIO)").first).to_be_visible(timeout=20000)
    page.get_by_role("button", name="Agregar", exact=False).first.click()
    expect(page.get_by_text("Venta actual")).to_be_visible()


def set_customer_and_continue(page):
    customer = page.get_by_placeholder("Número de cliente")
    customer.fill("ENVAX-LOCAL-001")
    customer.press("Enter")
    expect(page.get_by_text("Cliente de integración (FICTICIO)")).to_be_visible(timeout=15000)
    button = page.get_by_role("button", name="Continuar", exact=True)
    expect(button).to_be_enabled()
    button.click()
    expect(page.get_by_text("Pago en efectivo")).to_be_visible()


with sync_playwright() as playwright:
    browser = playwright.chromium.launch(headless=True)
    context = browser.new_context(viewport={"width": 1440, "height": 900}, device_scale_factor=1)
    page = context.new_page()
    page.set_default_timeout(15000)
    page.goto(BASE + "/login", wait_until="domcontentloaded")
    page.locator("#email").fill("pos-integration@envax.local")
    page.locator("#password").fill(os.environ["ENVAX_LOCAL_POS_PASSWORD"])
    page.locator('[data-test="login-button"]').click()
    page.wait_for_url("**/dashboard", timeout=20000)
    page.goto(BASE + TEAM + "/cash", wait_until="domcontentloaded")
    expect(page.get_by_text("Caja", exact=False).first).to_be_visible()
    page.get_by_role("button", name="Abrir caja").click()
    expect(page.get_by_text("Turno abierto.", exact=False).first).to_be_visible(timeout=15000)

    page.goto(BASE + TEAM + "/pos", wait_until="domcontentloaded")
    expect(page.locator("#pos-search")).to_be_visible()
    page.screenshot(path=str(OUT / "01-pos-busqueda-vacia.png"), full_page=True)
    add_one_product(page)
    set_customer_and_continue(page)
    page.screenshot(path=str(OUT / "02-pos-registro-pago.png"), full_page=True)
    page.get_by_role("button", name="Registrar pago").click()
    expect(page.get_by_text("Venta registrada")).to_be_visible(timeout=15000)
    page.screenshot(path=str(OUT / "03-pos-venta-confirmada.png"), full_page=True)

    # Second sale: commit at server but abort the response in the browser.
    page.get_by_role("button", name="Nueva venta").click()
    add_one_product(page)
    set_customer_and_continue(page)
    captured = {"committed": False}

    def drop_committed_response(route):
        response = route.fetch()
        assert response.status == 201, f"Expected a new sale, got HTTP {response.status}"
        captured["committed"] = True
        route.abort("failed")

    page.route("**/api/v1/sales", drop_committed_response)
    page.get_by_role("button", name="Registrar pago").click()
    expect(page.get_by_text("Existe un cobro pendiente de verificar.", exact=False)).to_be_visible()
    assert captured["committed"], "Server request was not committed"
    page.unroute("**/api/v1/sales")

    page.reload(wait_until="domcontentloaded")
    expect(page.get_by_role("button", name="Reintentar el mismo registro")).to_be_enabled(timeout=15000)
    page.get_by_role("button", name="Reintentar el mismo registro").click()
    expect(page.get_by_text("Venta registrada")).to_be_visible(timeout=15000)
    page.screenshot(path=str(OUT / "04-pos-venta-recuperada.png"), full_page=True)

    mobile = context.new_page()
    mobile.set_viewport_size({"width": 390, "height": 844})
    mobile.goto(BASE + TEAM + "/pos", wait_until="domcontentloaded")
    expect(mobile.locator("#pos-search")).to_be_visible()
    mobile.screenshot(path=str(OUT / "05-pos-movil.png"), full_page=True)

    browser.close()

with sqlite3.connect(DB_FILE) as db:
    sales = db.execute("SELECT COUNT(*) FROM sales").fetchone()[0]
    cash = db.execute("SELECT COUNT(*) FROM cash_movements WHERE reference_type = 'sale'").fetchone()[0]
    stock = db.execute("SELECT COUNT(*) FROM stock_movements WHERE reference_type = 'sale'").fetchone()[0]
    assert (sales, cash, stock) == (2, 2, 2), (
        f"Duplicate or missing transaction: sales={sales}, cash={cash}, stock={stock}"
    )

print("PASS: two sales, two cash movements, two stock movements; lost-response retry did not duplicate sale.")
print("Screenshots:", OUT.resolve())
