"""
Tahap 8: alur petugas di tab On Going.
SPK -> PDF SPK -> unggah SPK bertanda tangan -> foto galeri (lokasi perangkat) -> foto kamera (cap waktu & lokasi)
-> hapus foto -> keterangan per kendaraan & massal -> cari nopol -> catat pembayaran -> selesai -> Data Selesai -> PDF laporan.
"""
import pytest

from conftest import ACCOUNTS, login_as

PLATES = ["N 7101 UB", "N 7102 UB", "N 7103 UB"]


def _open_visit(ui, state):
    ui.go(f"/transaction/visits/{state['visit_id']}")
    ui.no_error()


def test_petugas_melihat_on_going(ui, state):
    login_as(ui, "petugas", state)
    ui.go("/transaction/visits/ongoing")
    row = ui.dt_row("ongoing-table", "PO UJI SELENIUM DUA")
    ui.click_nav(row.find_element("css selector", f"a[href$='/transaction/visits/{state['visit_id']}']"))
    for plate in PLATES:
        assert plate in ui.text


def test_belum_bisa_selesai_sebelum_lengkap(ui, state):
    _open_visit(ui, state)
    text = ui.text
    for msg in ["Surat Perintah Kerja belum dibuat", "SPK bertanda tangan", "Foto kunjungan belum diunggah"]:
        assert msg in text, msg
    assert not ui.el("#completeBtn").is_enabled()


def test_buat_spk(ui, state):
    _open_visit(ui, state)
    ui.click_nav(f"a[href$='/transaction/visits/{state['visit_id']}/letter']")
    number = ui.el("input[name=letter_number]").get_attribute("value")
    assert number, "Nomor SPK tidak terisi otomatis"
    ui.click("#addOfficer")
    rows = ui.all("#officerList .row")
    last = rows[-1]
    ui.fill(last.find_element("css selector", "input[name$='[name]']"), ACCOUNTS["petugas"]["name"])
    ui.fill(last.find_element("css selector", "input[name$='[nip]']"), "NPP-0001")
    ui.fill(last.find_element("css selector", "input[name$='[position]']"), "Petugas Lapangan")
    ui.fill("textarea[name=letter_notes]", "Catatan SPK dari tes Selenium.")
    ui.fill("input[name=signer_name]", "Kepala Uji Selenium")
    ui.fill("input[name=signer_nip]", "NPP-9999")
    ui.click_nav("form[action$='/letter'] button[type=submit]")
    ui.flash("success")
    assert "Surat Perintah Kerja belum dibuat" not in ui.text


def test_hapus_baris_petugas_spk(ui, state):
    ui.go(f"/transaction/visits/{state['visit_id']}/letter")
    before = len(ui.all("#officerList .row"))
    ui.click("#addOfficer")
    assert len(ui.all("#officerList .row")) == before + 1
    ui.click(ui.all("#officerList .remove-officer")[-1])
    assert len(ui.all("#officerList .row")) == before


def test_unduh_pdf_spk(ui, state):
    res = ui.fetch(f"/transaction/visits/{state['visit_id']}/letter/pdf")
    assert res["status"] == 200 and "pdf" in res["type"] and res["size"] > 1000, res


def test_unggah_spk_bertanda_tangan(ui, state, files):
    _open_visit(ui, state)
    ui.upload("input[name=signed_letter]", files["signed"])
    form = ui.el("input[name=signed_letter]").find_element("xpath", "./ancestor::form")
    ui.click_nav(form.find_element("css selector", "button[type=submit]"))
    ui.flash("success")
    res = ui.fetch(f"/transaction/visits/{state['visit_id']}/signed-letter")
    assert res["status"] == 200 and res["size"] > 500, res


def test_tautan_unggah_galeri_membuka_form(ui, state):
    _open_visit(ui, state)
    ui.click("a[href='#photoForm']")
    ui.visible("#photoForm", timeout=5)


def test_unggah_foto_dari_galeri_dengan_lokasi(ui, state, files):
    _open_visit(ui, state)
    ui.click("a[href='#photoForm']")
    ui.visible("#photoForm")
    ui.upload("#photoInput", files["photo"])
    ui.wait().until(lambda d: ui.el("#latitude").get_attribute("value"), message="Lokasi perangkat tidak terisi")
    ui.fill("#photoCaption", "Kantor PO tampak depan (galeri)")
    ui.click_nav("#photoForm button[type=submit]")
    ui.flash("success")
    assert "Kantor PO tampak depan (galeri)" in ui.text
    assert "-7.96" in ui.text, "Koordinat lokasi tidak tercatat pada foto"


def test_ambil_foto_dengan_kamera(ui, state):
    _open_visit(ui, state)
    before = len(ui.all("a[href*='/photos/'] img"))
    ui.click("#openCameraBtn")
    ui.wait(30).until(lambda d: ui.el("#shutterBtn").is_enabled(), message="Tombol jepret tidak aktif (kamera/lokasi)")
    ui.wait().until(lambda d: d.execute_script("const v=document.querySelector('video'); return v && v.videoWidth > 0"))
    ui.fill("#cameraCaption", "Foto kamera tes Selenium")
    ui.click("#shutterBtn")
    ui.visible("#usePhotoBtn")
    ui.click_nav("#usePhotoBtn", timeout=60)
    ui.flash("success")
    assert len(ui.all("a[href*='/photos/'] img")) == before + 1
    assert "Foto kamera tes Selenium" in ui.text


def test_foto_bisa_dibuka(ui, state):
    _open_visit(ui, state)
    src = ui.el("a[href*='/photos/'] img").get_attribute("src")
    res = ui.fetch(src)
    assert res["status"] == 200 and "image" in res["type"], res


def test_hapus_foto(ui, state):
    _open_visit(ui, state)
    before = len(ui.all("a[href*='/photos/'] img"))
    ui.click(ui.all("button[onclick*='delete-photo-']")[0])
    ui.swal_confirm("Hapus foto")
    ui.flash("success")
    assert len(ui.all("a[href*='/photos/'] img")) == before - 1


def test_keterangan_per_kendaraan_tersimpan_otomatis(ui, state):
    _open_visit(ui, state)
    row = ui.el(f"tr[data-plate='{PLATES[0]}']")
    ui.select(row.find_element("css selector", ".remark-select"), value="SUDAH_BAYAR")
    ui.wait_ajax()
    notes = row.find_element("css selector", ".notes-input")
    ui.fill(notes, "Bayar via transfer")
    ui.d.execute_script("jQuery(arguments[0]).trigger('change')", notes)
    ui.wait_ajax()
    ui.wait().until(lambda d: ui.el("#remarkCounter").text.startswith("1/3"))
    _open_visit(ui, state)  # muat ulang: nilai harus tetap tersimpan
    row = ui.el(f"tr[data-plate='{PLATES[0]}']")
    assert row.find_element("css selector", ".remark-select").get_attribute("value") == "SUDAH_BAYAR"
    assert row.find_element("css selector", ".notes-input").get_attribute("value") == "Bayar via transfer"


def test_keterangan_massal_hanya_yang_kosong(ui, state):
    _open_visit(ui, state)
    ui.select("#bulkRemarkSelect", value="RUSAK_SEMENTARA")
    ui.fill("#bulkNotes", "Diisi massal oleh tes")
    ui.check("#bulkOnlyEmpty", True)
    ui.click("#bulkApplyBtn")
    ui.swal_confirm("Isi 2 kendaraan", nav=False)
    ui.wait_ajax()
    ui.wait().until(lambda d: ui.el("#remarkCounter").text.startswith("3/3"))
    _open_visit(ui, state)
    values = {r.get_attribute("data-plate"): r.find_element("css selector", ".remark-select").get_attribute("value")
              for r in ui.all("tr[data-plate]")}
    assert values == {PLATES[0]: "SUDAH_BAYAR", PLATES[1]: "RUSAK_SEMENTARA", PLATES[2]: "RUSAK_SEMENTARA"}, values


def test_cari_nopol(ui, state):
    _open_visit(ui, state)
    ui.fill("#vehicleSearch", "7102")
    ui.d.execute_script("jQuery('#vehicleSearch').trigger('input')")
    visible = [r.get_attribute("data-plate") for r in ui.all("tr[data-plate]") if r.is_displayed()]
    assert visible == [PLATES[1]], visible


def _record_payment(ui, state, files, amount, note, method="TRANSFER"):
    _open_visit(ui, state)
    ui.open_modal("[data-bs-target='#paymentModal']", "#paymentModal")
    ui.fill("#paymentModal #amount", str(amount))
    ui.select("#paymentModal #payment_method", value=method)
    if method == "TRANSFER":
        ui.fill("#paymentModal #bank_name", "BCA")
        ui.fill("#paymentModal #account_number", "1234567890")
        ui.fill("#paymentModal #account_name", "PO UJI SELENIUM DUA")
    ui.fill("#paymentModal #reference_number", f"REF-{amount}")
    ui.upload("#paymentModal #proof_file", files["proof"])
    ui.fill("#paymentModal #notes", note)
    ui.click_nav("#paymentModal button[type=submit], button[form=paymentForm]")
    ui.flash("success")


def test_catat_pembayaran_transfer_dan_tunai(ui, state, files):
    login_as(ui, "petugas", state)
    _record_payment(ui, state, files, 20000, "Pembayaran A (akan disetujui)")
    _record_payment(ui, state, files, 10000, "Pembayaran B (akan ditolak)")
    _record_payment(ui, state, files, 5000, "Pembayaran C (akan dihapus)", method="CASH")
    _open_visit(ui, state)
    text = ui.text
    for amount in ["Rp 20.000", "Rp 10.000", "Rp 5.000"]:
        assert amount in text, amount


def test_validasi_pembayaran_transfer_wajib_data_bank(ui, state):
    _open_visit(ui, state)
    ui.open_modal("[data-bs-target='#paymentModal']", "#paymentModal")
    ui.fill("#paymentModal #amount", "1000")
    ui.select("#paymentModal #payment_method", value="TRANSFER")
    for f in ["bank_name", "account_number", "account_name"]:
        ui.fill(f"#paymentModal #{f}", "")
    ui.d.execute_script("document.querySelectorAll('#paymentForm [required]').forEach(e => e.removeAttribute('required'))")
    ui.click_nav("#paymentModal button[type=submit], button[form=paymentForm]")
    assert ui.flash("danger")


def test_selesaikan_kunjungan(ui, state):
    _open_visit(ui, state)
    assert ui.el("#completeBtn").is_enabled()
    ui.fill("textarea[name=completion_notes]", "Diterima Bpk. Uji (keuangan). Tes Selenium.")
    ui.click("#completeBtn")
    ui.swal_confirm("Data Selesai")
    ui.flash("success")
    ui.go("/transaction/visits/ongoing")
    assert not any("PO UJI SELENIUM DUA" in r for r in ui.dt("ongoing-table"))


def test_data_selesai_dan_laporan_pdf(ui, state):
    ui.go("/transaction/visits/completed")
    row = ui.dt_row("completed-table", "PO UJI SELENIUM DUA")
    pdf = row.find_element("css selector", "a[href$='/report']").get_attribute("href")
    res = ui.fetch(pdf)
    assert res["status"] == 200 and "pdf" in res["type"] and res["size"] > 2000, res
    ui.click_nav(row.find_element("css selector", f"a[href$='/transaction/visits/{state['visit_id']}']"))
    assert "Diterima Bpk. Uji" in ui.text
    assert not ui.all(".remark-select"), "Kunjungan selesai masih bisa diubah"
    assert not ui.all("#openCameraBtn")


def test_kunjungan_selesai_tidak_bisa_diubah_lewat_url(ui, state):
    res = ui.d.execute_async_script("""
        const done = arguments[arguments.length - 1];
        const token = document.querySelector('meta[name=csrf-token]').content;
        fetch(arguments[0], {method: 'POST', credentials: 'same-origin',
              headers: {'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}})
          .then(r => done(r.status)).catch(() => done(0));
    """, f"/transaction/visits/{state['visit_id']}/complete")
    assert res not in (0, 500), f"Server error saat menyelesaikan ulang: {res}"
    ui.go("/transaction/visits/completed")
    assert any("PO UJI SELENIUM DUA" in r for r in ui.dt("completed-table"))
