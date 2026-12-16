import os; os.makedirs("hasil_uji", exist_ok=True)
from playwright.sync_api import sync_playwright
import os
B=os.environ.get("BASE","http://127.0.0.1:8002")
UKURAN={"desktop":(1440,900),"tablet":(820,1100),"hp":(390,844)}
hasil=[]
def overflow(page,nama):
    w=page.evaluate("[document.documentElement.scrollWidth, window.innerWidth]")
    hasil.append((nama, w[0]<=w[1]+1, w))
with sync_playwright() as p:
    br=p.chromium.launch()
    for kode,(w,h) in UKURAN.items():
        ctx=br.new_context(viewport={"width":w,"height":h}, device_scale_factor=1)
        pg=ctx.new_page()
        # publik
        pg.goto(B+"/index.php"); pg.wait_for_timeout(1200)
        pg.screenshot(path=f"./hasil_uji/{kode}_publik_atas.png"); overflow(pg,f"{kode} publik")
        pg.evaluate("window.scrollTo(0, document.getElementById('janji').offsetTop-60)"); pg.wait_for_timeout(700)
        pg.screenshot(path=f"./hasil_uji/{kode}_publik_form.png")
        # login
        pg.goto(B+"/admin/login.php"); pg.wait_for_timeout(900)
        pg.screenshot(path=f"./hasil_uji/{kode}_login.png"); overflow(pg,f"{kode} login")
        pg.fill("#username","admin"); pg.fill("#password","admin123"); pg.click("#tombol-masuk")
        pg.wait_for_url("**/admin/index.php"); pg.wait_for_selector(".kartu-stat strong", timeout=8000); pg.wait_for_timeout(1500)
        pg.screenshot(path=f"./hasil_uji/{kode}_dashboard.png"); overflow(pg,f"{kode} dashboard")
        pg.goto(B+"/admin/janji.php"); pg.wait_for_selector("#daftar-janji table", timeout=8000); pg.wait_for_timeout(1200)
        pg.screenshot(path=f"./hasil_uji/{kode}_janji.png"); overflow(pg,f"{kode} janji")
        pg.goto(B+"/admin/layanan.php"); pg.wait_for_timeout(600)
        pg.screenshot(path=f"./hasil_uji/{kode}_layanan.png"); overflow(pg,f"{kode} layanan")
        if kode!="desktop":
            pg.goto(B+"/admin/index.php"); pg.wait_for_selector(".kartu-stat strong"); pg.click("#buka-sisi"); pg.wait_for_timeout(500)
            pg.screenshot(path=f"./hasil_uji/{kode}_sidebar_terbuka.png")
        ctx.close()
    br.close()
for n,ok,w in hasil: print(("OK    " if ok else "MELUBER"), n, w)
