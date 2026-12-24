"""Tahap 2: upload Excel, pratinjau (rumus terbaca sebagai hasil), unduh, eksekusi sinkronisasi, hapus dokumen."""
import re

import pytest

from conftest import TODAY, TODAY_WIB, VEHICLES, expected_company_total, months_overdue


def _upload(ui, path):
    ui.go("/master/documents")
    ui.open_modal("[data-bs-target='#uploadModal']", "#uploadModal")
    ui.upload("#uploadModal #file", path)
    ui.click_nav("#btnUpload", timeout=120)


def _latest_document_id(ui) -> int:
    ui.go("/master/documents")
    ui.dt("document-table")
    links = [a.get_attribute("href") for a in ui.all("#document-table a[href*='/master/documents/']")
             if re.search(r"/master/documents/\d+$", a.get_attribute("href") or "")]
    assert links, "Tidak ada dokumen di riwayat upload"
    return max(int(l.rsplit("/", 1)[1]) for l in links)


def test_tolak_file_bukan_excel(ui, files):
    ui.as_admin()
    _upload(ui, files["bad"])
    ui.wait_text("Format file yang didukung hanya Excel")


def test_upload_excel(ui, files, state):
    ui.as_admin()
    _upload(ui, files["excel"])
    assert "berhasil diunggah" in ui.flash("success")
    rows = ui.dt("document-table")
    assert any(files["excel"].name in r for r in rows), rows
    state["doc_id"] = _latest_document_id(ui)


def test_pratinjau_isi_excel_rumus_terbaca_sebagai_hasil(ui, state):
    ui.go(f"/master/documents/{state['doc_id']}")
    ui.wait_text("Selesai")
    assert ui.dt_total("rows-table") == len(VEHICLES)
    ui.d.execute_script("jQuery('#rows-table').DataTable().page.len(50).draw()")
    rows = ui.dt("rows-table")
    body = "\n".join(rows)
    assert "=IF(" not in body and "=DATEDIF(" not in body, "Rumus Excel terbaca sebagai teks"
    assert "TIDAK LUNAS" in body and re.search(r"(^|\s)LUNAS", body)
    for plate, *_ in VEHICLES:
        assert plate in body, f"{plate} tidak ada di pratinjau"


def test_unduh_file_excel_asli(ui, state):
    res = ui.fetch(f"/master/documents/{state['doc_id']}/download")
    assert res["status"] == 200 and res["size"] > 1000, res
    assert "spreadsheet" in res["type"] or "octet-stream" in res["type"], res


def test_eksekusi_sinkronisasi_data(ui, state):
    ui.go(f"/master/documents/{state['doc_id']}")
    ui.click_text("Proses & Eksekusi Data", "button")
    ui.swal_confirm("disinkronkan", timeout=300)
    ui.wait_text("Tersinkronisasi", timeout=180)
    progress = ui.fetch(f"/master/documents/{state['doc_id']}/progress")
    assert progress["status"] == 200 and "json" in progress["type"], progress


def test_hasil_sinkronisasi_master_data(ui):
    ui.go("/master/vehicles")
    assert ui.dt_total("vehicle-table") == len(VEHICLES)
    ui.go("/master/companies")
    assert ui.dt_total("company-table") == 4
    ui.go("/master/branches")
    rows = ui.dt("branch-table")
    assert any("CABANG MALANG" in r for r in rows) and any("CABANG SURABAYA" in r for r in rows), rows
    ui.go("/master/vehicle-types")
    assert ui.dt_total("vehicle-type-table") >= 2
    ui.go("/master/tariffs")
    rows = ui.dt("tariff-table")
    assert any("25.000" in r for r in rows) and any("15.000" in r for r in rows), rows


def test_tagihan_otomatis_dihitung_bulan_kali_tarif(ui):
    """Setelah sinkronisasi, tagihan dibuat per perusahaan = jumlah (bulan menunggak x tarif)."""
    ui.go("/transaction/billings")
    ui.d.execute_script("jQuery('#billing-table').DataTable().page.len(50).draw()")
    rows = ui.dt("billing-table")
    for code, name in [("PO-T01", "PO UJI SELENIUM SATU"), ("PO-T02", "PO UJI SELENIUM DUA"), ("PO-T03", "PO UJI SELENIUM TIGA")]:
        total = expected_company_total(code)
        row = next((r for r in rows if name in r), None)
        assert row, f"Tagihan {name} tidak dibuat otomatis. Baris: {rows}"
        assert f"{total:,}".replace(",", ".") in row, f"Total {name} seharusnya Rp {total:,}: {row}"
    assert not any("PO UJI SELENIUM EMPAT" in r for r in rows), "Perusahaan yang semua kendaraannya lunas tidak boleh ditagih"


def test_hitungan_bulan_sesuai_aturan():
    # Contoh di dokumen penjelasan: 43 bulan penuh + 1 bulan berjalan = 44
    import datetime as dt
    assert months_overdue(dt.date(2023, 5, 7), dt.date(2026, 12, 23)) == 44
    assert months_overdue(TODAY, TODAY) == 0


def test_upload_ulang_lalu_hapus_dokumen(ui, files):
    ui.as_admin()
    _upload(ui, files["excel"])
    ui.flash("success")
    doc_id = _latest_document_id(ui)
    ui.go("/master/documents")
    ui.dt("document-table")
    ui.click(f"button[onclick*=\"delete-form-{doc_id}\"]")
    ui.swal_confirm()
    assert "berhasil dihapus" in ui.flash("success")
    ui.go("/master/vehicles")
    assert ui.dt_total("vehicle-table") == len(VEHICLES), "Menghapus dokumen tidak boleh menghapus kendaraan"


def test_tanggal_aplikasi_mengikuti_wib(ui):
    """Tanggal tagihan yang dibuat hari ini harus tanggal WIB (Asia/Jakarta)."""
    import datetime as dt
    bulan = ["January", "February", "March", "April", "May", "June", "July", "August", "September",
             "October", "November", "December"]
    ui.as_admin()
    ui.go("/transaction/billings")
    rows = ui.dt("billing-table")
    expected = f"{TODAY_WIB.day:02d} {bulan[TODAY_WIB.month - 1]} {TODAY_WIB.year}"
    expected_short = f"{TODAY_WIB.day} {bulan[TODAY_WIB.month - 1]} {TODAY_WIB.year}"
    assert any(expected in r or expected_short in r for r in rows), f"Tanggal tagihan bukan {expected} (WIB): {rows[:1]}"
