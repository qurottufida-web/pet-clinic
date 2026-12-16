import datetime, os, subprocess
os.makedirs("hasil_uji", exist_ok=True)
from playwright.sync_api import sync_playwright
B=os.environ.get("BASE","http://127.0.0.1:8002")
def hari(n):
    d=datetime.date.today()+datetime.timedelta(days=n)
    while d.isoweekday()>=6: d+=datetime.timedelta(days=1)
    return d.isoformat()
with sync_playwright() as p:
    br=p.chromium.launch()
    # ---- WhatsApp mengambang di website publik
    for nama,(w,h) in {"desktop":(1440,900),"hp":(390,844)}.items():
        pg=br.new_context(viewport={"width":w,"height":h}).new_page(); pg.goto(B+"/index.php"); pg.wait_for_timeout(700)
        a=pg.locator(".wa-tombol"); box=a.bounding_box()
        print(f"WA {nama}: href={a.get_attribute('href')[:48]}... | kanan-bawah={box['x']+box['width']>w-90 and box['y']+box['height']>h-90} | tampil={a.is_visible()}")
        pg.screenshot(path=f"./hasil_uji/{nama}_publik_wa.png")
    ctx=br.new_context(viewport={"width":1280,"height":860}); pg=ctx.new_page()
    pg.goto(B+"/admin/login.php"); pg.fill("#username","admin"); pg.fill("#password","admin123"); pg.click("#tombol-masuk"); pg.wait_for_url("**/admin/index.php"); pg.wait_for_selector(".kartu-stat strong")
    print("Admin: ikon WhatsApp di bilah atas =", pg.locator(".ikon-wa").count())
    # ---- LAYANAN: CRUD
    pg.goto(B+"/admin/layanan.php"); pg.wait_for_selector(".kartu-panel[data-id]"); pg.wait_for_timeout(500)
    print("Layanan awal:", pg.locator(".kartu-panel[data-id]").count())
    pg.screenshot(path="./hasil_uji/crud_layanan.png")
    pg.click("#tambah-layanan"); pg.wait_for_selector("dialog[open]")
    pg.click("dialog[open] button[type=submit]"); pg.wait_for_timeout(300)
    errs=pg.locator("dialog[open] .error").all_inner_texts(); print("Tambah layanan kosong -> error:", [e for e in errs if e])
    pg.screenshot(path="./hasil_uji/crud_layanan_form.png")
    pg.fill("dialog[open] [name=nama]","Spa Hewan"); pg.fill("dialog[open] [name=deskripsi]","Pijat dan aromaterapi untuk hewan."); pg.select_option("dialog[open] [name=ikon]","i-heart"); pg.select_option("dialog[open] [name=warna]","rose")
    pg.click("dialog[open] button[type=submit]"); pg.wait_for_selector("dialog[open]",state="detached",timeout=5000); pg.wait_for_selector(".kartu-panel:has-text('Spa Hewan')")
    print("TAMBAH layanan -> kartu muncul, total =", pg.locator(".kartu-panel[data-id]").count(), "| toast:", pg.locator(".toast").first.inner_text().split("\n")[0])
    kartu=pg.locator(".kartu-panel:has-text('Spa Hewan')")
    kartu.locator("button:has-text('Tambah harga')").click(); pg.wait_for_selector("dialog[open]")
    pg.fill("dialog[open] [name=nama_item]","Spa dasar"); pg.fill("dialog[open] [name=harga]","12.5"); pg.click("dialog[open] button[type=submit]"); pg.wait_for_timeout(300)
    print("Harga 12.5 -> error:", pg.locator("dialog[open] .error").all_inner_texts()[1][:50])
    pg.fill("dialog[open] [name=harga]","90000"); pg.click("dialog[open] button[type=submit]"); pg.wait_for_selector("dialog[open]",state="detached"); pg.wait_for_selector(".kartu-panel:has-text('Spa dasar')")
    print("TAMBAH harga ->", pg.locator(".kartu-panel:has-text('Spa Hewan') .daftar-harga li").first.inner_text().replace("\n"," | "))
    kartu.locator(".daftar-harga li button[aria-label^='Edit']").click(); pg.wait_for_selector("dialog[open]"); pg.fill("dialog[open] [name=harga]","95000"); pg.click("dialog[open] button[type=submit]"); pg.wait_for_selector("dialog[open]",state="detached"); pg.wait_for_selector(".kartu-panel:has-text('95.000')")
    print("EDIT harga -> Rp 95.000 tampil: True")
    kartu.locator("button:has-text('Edit')").first.click(); pg.wait_for_selector("dialog[open]"); pg.fill("dialog[open] [name=nama]","Spa Premium"); pg.click("dialog[open] button[type=submit]"); pg.wait_for_selector("dialog[open]",state="detached"); pg.wait_for_selector(".kartu-panel:has-text('Spa Premium')")
    print("EDIT layanan -> nama jadi Spa Premium: True")
    # hapus layanan yang dipakai janji -> ditolak
    pg.locator(".kartu-panel:has-text('Periksa kesehatan') button:has-text('Hapus')").click(); pg.wait_for_selector("dialog[open]"); pg.click("dialog[open] button[value=ya]"); pg.wait_for_selector(".toast-galat",timeout=5000)
    print("HAPUS layanan terpakai ->", pg.locator(".toast-galat span").first.inner_text()[:70])
    # hapus layanan baru
    pg.locator(".kartu-panel:has-text('Spa Premium') button:has-text('Hapus')").click(); pg.wait_for_selector("dialog[open]"); pg.click("dialog[open] button[value=ya]"); pg.wait_for_function("!document.querySelector('.kartu-panel[data-id]') || ![...document.querySelectorAll('.kartu-panel h2')].some(h=>h.textContent.includes('Spa Premium'))",timeout=5000)
    print("HAPUS layanan baru -> sisa kartu =", pg.locator(".kartu-panel[data-id]").count())
    # ---- JANJI: tambah + edit
    pg.goto(B+"/admin/janji.php"); pg.wait_for_selector("#daftar-janji table"); n0=pg.locator("#daftar-janji tbody tr").count()
    pg.click("#tambah-janji"); pg.wait_for_selector("dialog[open]")
    pg.fill("dialog[open] [name=nama]","Tamu Admin"); pg.fill("dialog[open] [name=telepon]","0812-9999-0000"); pg.fill("dialog[open] [name=hewan]","Boncel"); pg.select_option("dialog[open] [name=jenis]","Kucing"); pg.fill("dialog[open] [name=usia]","2")
    pg.select_option("dialog[open] [name=layanan]","1"); pg.fill("dialog[open] [name=tanggal]",hari(5)); pg.dispatch_event("dialog[open] [name=tanggal]","change"); pg.select_option("dialog[open] [name=jam]","09:00")
    pg.screenshot(path="./hasil_uji/crud_janji_form.png")
    pg.click("dialog[open] button[type=submit]"); pg.wait_for_selector("dialog[open]",state="detached",timeout=6000); pg.wait_for_function(f"document.querySelectorAll('#daftar-janji tbody tr').length=={n0+1}",timeout=5000)
    print(f"TAMBAH janji (admin) -> baris {n0} -> {pg.locator('#daftar-janji tbody tr').count()}")
    pg.fill("#cari","Tamu Admin"); pg.wait_for_function("document.querySelectorAll('#daftar-janji tbody tr').length==1"); 
    pg.locator("#daftar-janji tbody tr button[aria-label^='Edit']").click(); pg.wait_for_selector("dialog[open]"); pg.fill("dialog[open] [name=nama]","Tamu Admin Edit"); pg.select_option("dialog[open] [name=status]","dikonfirmasi")
    pg.click("dialog[open] button[type=submit]"); pg.wait_for_selector("dialog[open]",state="detached"); pg.fill("#cari","Edit"); pg.wait_for_function("document.querySelectorAll('#daftar-janji tbody tr').length==1")
    print("EDIT janji ->", pg.locator("#daftar-janji tbody tr").inner_text().replace("\n"," ")[:90])
    # edit janji lama (jadwal tidak diubah) tetap bisa
    pg.fill("#cari","DEMO-018"); pg.wait_for_function("document.querySelectorAll('#daftar-janji tbody tr').length==1"); pg.locator("#daftar-janji tbody tr button[aria-label^='Edit']").click(); pg.wait_for_selector("dialog[open]")
    pg.fill("dialog[open] [name=keluhan]","Catatan edit janji lama"); pg.click("dialog[open] button[type=submit]"); pg.wait_for_selector("dialog[open]",state="detached",timeout=5000)
    print("EDIT janji lama (tanggal lampau, jadwal tetap) -> berhasil: True")
    ctx.close(); br.close()
    subprocess.run(["mysql","-uroot","-e","delete from mochi_pet.layanan where nama like 'Spa%'; delete from mochi_pet.janji where nama_pemilik like 'Tamu Admin%'"])   # bersihkan data uji
