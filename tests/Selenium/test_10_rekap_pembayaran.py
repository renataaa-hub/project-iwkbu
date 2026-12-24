"""Tahap 10: Rekap Pembayaran. Kartu perusahaan, cari & filter, rincian per jenis & per kendaraan, riwayat, catat bayar."""
from conftest import TODAY

COMPANY = "PO UJI SELENIUM SATU"
PLATE = "N 7001 UA"


def _visible_companies(ui):
    return [e.get_attribute("data-name") for e in ui.all(".company-item") if e.is_displayed()]


def test_kartu_perusahaan_dan_pencarian(ui):
    ui.as_admin()
    ui.go("/transaction/rekap-pembayaran")
    names = _visible_companies(ui)
    assert len(names) == 4 and COMPANY.lower() in names, names
    ui.fill("#searchCompany", "tiga")
    ui.d.execute_script("document.getElementById('searchCompany').dispatchEvent(new Event('input'))")
    assert _visible_companies(ui) == ["po uji selenium tiga"]
    ui.fill("#searchCompany", "")
    ui.d.execute_script("document.getElementById('searchCompany').dispatchEvent(new Event('input'))")
    assert len(_visible_companies(ui)) == 4


def test_filter_hanya_menunggak(ui):
    ui.go("/transaction/rekap-pembayaran")
    ui.click("#filterUnpaid")
    names = _visible_companies(ui)
    assert "po uji selenium empat" not in names, "Perusahaan yang lunas semua ikut tampil"
    assert COMPANY.lower() in names
    ui.click("#filterAll")
    assert len(_visible_companies(ui)) == 4


def test_rincian_per_jenis_lalu_per_kendaraan(ui, state):
    ui.go("/transaction/rekap-pembayaran")
    card = next(e for e in ui.all(".company-item") if e.get_attribute("data-name") == COMPANY.lower())
    ui.click_nav(card.find_element("css selector", "a[href*='/vehicle-types']"))
    ui.wait_text(COMPANY)
    ui.click_nav(ui.first_visible("a[href*='/vehicle-types/'][href$='/vehicles']"))
    ui.wait_text(PLATE)
    state["rekap_vehicle_list_url"] = ui.d.current_url
    assert ui.el(f"#vehicle-row-1, tr.vehicle-row")


def test_catat_pembayaran_rekap_wajib_bukti(ui, state):
    ui.go(state["rekap_vehicle_list_url"])
    row = next(r for r in ui.all("tr.vehicle-row") if PLATE in r.text)
    ui.click(row.find_element("css selector", ".btn-pay"))
    ui.visible("#payModal")
    assert PLATE in ui.el("#modalPlate").text
    ui.fill("#paymentDate", TODAY.isoformat())
    ui.click("#submitPayBtn")  # tanpa bukti -> ditahan di browser
    ui.wait().until(lambda d: ui.el("#proofFileError").is_displayed() or ui.el("#payModal").is_displayed())
    assert ui.el("#payModal").is_displayed()


def test_catat_pembayaran_rekap(ui, state, files):
    ui.go(state["rekap_vehicle_list_url"])
    row = next(r for r in ui.all("tr.vehicle-row") if PLATE in r.text)
    ui.click(row.find_element("css selector", ".btn-pay"))
    ui.visible("#payModal")
    ui.fill("#paymentDate", TODAY.isoformat())
    ui.upload("#proofFile", files["proof_jpg"])
    ui.wait().until(lambda d: ui.el("#proofPreview").get_attribute("src").startswith("data:"), message="Pratinjau bukti tidak tampil")
    ui.fill("#payAmount", "25000")
    ui.fill("#payNotes", "Bayar lewat rekap (tes Selenium)")
    ui.click_nav("#submitPayBtn")
    assert f"Pembayaran kendaraan {PLATE} berhasil dicatat" in ui.flash("success")


def test_riwayat_pembayaran_kendaraan(ui, state):
    ui.go(state["rekap_vehicle_list_url"])
    row = next(r for r in ui.all("tr.vehicle-row") if PLATE in r.text)
    ui.click(row.find_element("css selector", ".btn-history"))
    ui.visible("#historyModal")
    ui.wait().until(lambda d: "25.000" in ui.el("#historyBody").text, message="Riwayat pembayaran tidak memuat data")
    thumb = ui.all("#historyBody img")
    if thumb:
        ui.click(thumb[0])
        ui.visible("#previewModal")
        assert ui.el("#previewBigImg").get_attribute("src").startswith("http")


def test_petugas_bisa_catat_rekap_finance_hanya_lihat(ui, state):
    from conftest import login_as
    login_as(ui, "finance", state)
    ui.go(state["rekap_vehicle_list_url"])
    assert ui.all(".btn-history") and not ui.all(".btn-pay"), "Finance seharusnya hanya melihat riwayat"
    login_as(ui, "petugas", state)
    ui.go(state["rekap_vehicle_list_url"])
    assert ui.all(".btn-pay"), "Petugas seharusnya bisa mencatat pembayaran rekap"
