import os; os.makedirs("hasil_uji", exist_ok=True)
import os
import datetime
from playwright.sync_api import sync_playwright
B=os.environ.get("BASE","http://127.0.0.1:8002")
def hari(n_dow, mulai=2):
    d=datetime.date.today()+datetime.timedelta(days=mulai)
    while d.isoweekday()!=n_dow: d+=datetime.timedelta(days=1)
    return d.isoformat()
with sync_playwright() as p:
    br=p.chromium.launch(); ctx=br.new_context(viewport={"width":390,"height":844}); pg=ctx.new_page()
    reqs=[]; pg.on("request", lambda r: reqs.append((r.method, r.url.split("/")[-1])) if "api/" in r.url else None)
    pg.goto(B+"/index.php"); pg.wait_for_timeout(800)
    # C2: kirim kosong -> tidak ada request
    pg.evaluate("document.getElementById('janji').scrollIntoView()")
    pg.click("#tombol-kirim"); pg.wait_for_timeout(400)
    print("C2 kosong : request ke server =", [r for r in reqs if r[1]=='janji_buat.php'], "| error nama =", pg.inner_text("#err-nama"))
    pg.screenshot(path="./hasil_uji/hp_form_error.png", full_page=False)
    # C1: tanggal Minggu -> jam nonaktif
    pg.fill("#tanggal", hari(7)); pg.dispatch_event("#tanggal","change")
    print("C1 Minggu : opsi jam aktif =", pg.evaluate("[...document.querySelectorAll('#jam option')].filter(o=>o.value&&!o.disabled).length"), "|", pg.inner_text("#info-jam"))
    # isi valid
    pg.fill("#nama","Tes Browser"); pg.fill("#telepon","0812-5555-6666"); pg.fill("#hewan","Poppy"); pg.select_option("#jenis","Kucing"); pg.fill("#usia","2")
    pg.check("input[name=layanan][value='1']", force=True); pg.fill("#tanggal", hari(3)); pg.dispatch_event("#tanggal","change"); pg.select_option("#jam","10:00"); pg.check("#setuju")
    # C4: offline -> banner
    ctx.set_offline(True); pg.click("#tombol-kirim"); pg.wait_for_selector("#banner-form:not([hidden])", timeout=5000)
    print("C4 offline: banner =", pg.inner_text("#teks-banner"))
    ctx.set_offline(False); pg.click("#coba-lagi"); pg.wait_for_selector("#hasil:not([hidden])", timeout=8000); pg.wait_for_timeout(600)
    print("C3 sukses : kode =", pg.inner_text("#hasil-kode"), "| URL tetap =", pg.url.endswith("/index.php"))
    print("request   :", [r for r in reqs if r[1]=='janji_buat.php'])
    pg.screenshot(path="./hasil_uji/hp_form_sukses.png")
    br.close()
