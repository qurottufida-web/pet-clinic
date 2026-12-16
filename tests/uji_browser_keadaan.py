import os; os.makedirs("hasil_uji", exist_ok=True)
from playwright.sync_api import sync_playwright
import os
B=os.environ.get("BASE","http://127.0.0.1:8002")
with sync_playwright() as p:
    br=p.chromium.launch(); ctx=br.new_context(viewport={"width":1280,"height":800}); pg=ctx.new_page()
    pg.goto(B+"/admin/login.php"); pg.fill("#username","admin"); pg.fill("#password","admin123"); pg.click("#tombol-masuk"); pg.wait_for_url("**/admin/index.php")
    # LOADING: tahan respons API 2,5 detik
    pg.route("**/api/janji_daftar.php*", lambda r: (pg.wait_for_timeout(2500), r.continue_()))
    pg.goto(B+"/admin/janji.php"); pg.wait_for_selector(".skeleton", timeout=4000); pg.wait_for_timeout(300)
    pg.screenshot(path="./hasil_uji/state_loading.png"); print("loading: skeleton =", pg.locator(".skeleton").count()==1)
    pg.wait_for_selector("#daftar-janji table", timeout=8000); pg.unroute("**/api/janji_daftar.php*")
    # EMPTY: pencarian tanpa hasil
    pg.fill("#cari","zzzzzz"); pg.wait_for_selector(".keadaan-kosong", timeout=5000); pg.wait_for_timeout(500)
    pg.screenshot(path="./hasil_uji/state_kosong.png"); print("empty  :", pg.locator(".keadaan-kosong h2").inner_text())
    pg.click(".keadaan-kosong button"); pg.wait_for_selector("#daftar-janji table")
    # ERROR: jaringan offline lalu COBA LAGI
    ctx.set_offline(True); pg.click("#segarkan"); pg.wait_for_selector(".keadaan-galat", timeout=5000); pg.wait_for_timeout(400)
    pg.screenshot(path="./hasil_uji/state_error.png"); print("error  :", pg.locator(".keadaan-galat h2").inner_text(), "|", pg.locator(".keadaan-galat p").inner_text())
    ctx.set_offline(False); pg.click(".keadaan-galat button"); pg.wait_for_selector("#daftar-janji table", timeout=6000); print("retry  : tabel kembali =", pg.locator("#daftar-janji tbody tr").count(), "baris")
    # Ubah status tanpa reload
    pg.evaluate("window.__t = 1")
    row=pg.locator("#daftar-janji tbody tr").first; kode=row.locator("td").first.inner_text()
    row.locator("select").select_option("selesai"); row.locator("button:has-text('Simpan')").click(); pg.wait_for_timeout(900)
    print("status :", kode, "->", row.locator("[data-lencana]").inner_text(), "| tanpa reload:", pg.evaluate("window.__t")==1)
    pg.screenshot(path="./hasil_uji/state_status.png")
    br.close()
