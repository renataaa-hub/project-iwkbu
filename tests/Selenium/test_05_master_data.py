"""Tahap 5: tambah, ubah, hapus semua master data + filter drill-down Cabang -> Perusahaan -> Kendaraan."""
import re

import pytest

PREFIX = "SEL"


def _create(ui, page, fields: dict, selects: dict | None = None):
    ui.as_admin()
    ui.go(page)
    ui.open_modal("[data-bs-target='#createModal']", "#createModal")
    for sel, (value, text) in (selects or {}).items():
        ui.select(f"#createModal {sel}", value=value, text=text)
    for name, value in fields.items():
        ui.fill(f"#createModal [name='{name}']", value)
    ui.submit_modal("#createModal")
    return ui.flash("success")


def _edit(ui, page, table, find, fields: dict):
    ui.go(page)
    row = ui.dt_row(table, find)
    ui.click(row.find_element("css selector", "button[onclick^='edit']"))
    ui.visible("#editModal")
    for name, value in fields.items():
        ui.fill(f"#editModal [name='{name}']", value)
    ui.submit_modal("#editModal")
    return ui.flash("success")


def _delete(ui, page, table, find):
    ui.go(page)
    row = ui.dt_row(table, find)
    ui.click(row.find_element("css selector", "button[onclick*='confirmDelete']"))
    ui.swal_confirm()
    msg = ui.flash("success")
    assert not [r for r in ui.dt(table, search=find) if find in r], f"{find} masih ada setelah dihapus"
    return msg


# ---- Tambah ---------------------------------------------------------------------------------
def test_tambah_cabang(ui):
    msg = _create(ui, "/master/branches", {"code": "CABANG_SEL", "name": "CABANG SELENIUM", "address": "Jl. Uji", "phone": "0341", "email": "cabang@iwkbu.test"})
    assert "berhasil ditambahkan" in msg
    assert any("CABANG SELENIUM" in r for r in ui.dt("branch-table", search="SELENIUM"))


def test_tambah_perusahaan(ui):
    msg = _create(ui, "/master/companies", {"code": "PO-SEL", "name": "PO SELENIUM BARU", "address": "Jl. Uji No. 1", "npwp": "01.234.567.8-901.000", "phone": "0341", "email": "po@iwkbu.test"})
    assert "berhasil ditambahkan" in msg


def test_tambah_jenis_kendaraan(ui):
    msg = _create(ui, "/master/vehicle-types", {"code": "SEL", "name": "Kendaraan Selenium", "description": "Jenis uji"})
    assert "berhasil ditambahkan" in msg


def test_tambah_tarif(ui):
    msg = _create(ui, "/master/tariffs", {"code": "TRF-SEL", "name": "Tarif Selenium", "amount": "35000"},
                  {"#vehicle_type_id": (None, "Kendaraan Selenium")})
    assert "berhasil ditambahkan" in msg
    assert any("35.000" in r for r in ui.dt("tariff-table", search="Tarif Selenium"))


def test_tambah_kendaraan(ui):
    ui.as_admin()
    ui.go("/master/vehicles")
    ui.open_modal("[data-bs-target='#createModal']", "#createModal")
    ui.fill("#createModal #plate_number", "W 9999 SEL")
    ui.select("#createModal #company_id", text="PO SELENIUM BARU")
    ui.select("#createModal #branch_id", text="CABANG SELENIUM")
    ui.select("#createModal #vehicle_type_id", text="Kendaraan Selenium")
    ui.wait().until(lambda d: len(ui.all("#createModal #tariff_id option")) > 1)  # tarif terfilter per jenis
    ui.select("#createModal #tariff_id", text="Tarif Selenium")
    ui.fill("#createModal #route", "Malang - Batu")
    ui.fill("#createModal #registration_date", "2025-01-01")
    ui.fill("#createModal #expiry_date", "2026-01-01")
    ui.submit_modal("#createModal")
    assert "berhasil ditambahkan" in ui.flash("success")
    assert any("W 9999 SEL" in r for r in ui.dt("vehicle-table", search="W 9999 SEL"))


def test_validasi_tambah_cabang_kode_ganda(ui):
    ui.as_admin()
    ui.go("/master/branches")
    ui.open_modal("[data-bs-target='#createModal']", "#createModal")
    ui.fill("#createModal #code", "CABANG_SEL")
    ui.fill("#createModal #name", "CABANG SELENIUM GANDA")
    ui.submit_modal("#createModal")
    assert ui.flash("danger")


# ---- Ubah -----------------------------------------------------------------------------------
def test_ubah_cabang(ui):
    assert "berhasil diperbarui" in _edit(ui, "/master/branches", "branch-table", "CABANG SELENIUM", {"address": "Jl. Uji Diubah"})


def test_ubah_perusahaan(ui):
    assert "berhasil diperbarui" in _edit(ui, "/master/companies", "company-table", "PO SELENIUM BARU", {"name": "PO SELENIUM DIUBAH"})
    assert any("PO SELENIUM DIUBAH" in r for r in ui.dt("company-table", search="SELENIUM DIUBAH"))


def test_ubah_jenis_kendaraan(ui):
    assert "berhasil diperbarui" in _edit(ui, "/master/vehicle-types", "vehicle-type-table", "Kendaraan Selenium", {"description": "Diubah"})


def test_ubah_tarif(ui):
    # Form edit harus terisi data lama (nama, tanggal, nominal tanpa desimal)
    ui.go("/master/tariffs")
    row = ui.dt_row("tariff-table", "Tarif Selenium")
    ui.click(row.find_element("css selector", "button[onclick^='edit']"))
    ui.visible("#editModal")
    assert ui.el("#editModal [name=name]").get_attribute("value") == "Tarif Selenium"
    assert ui.el("#editModal [name=amount]").get_attribute("value") == "35.000"
    assert len(ui.el("#editModal [name=effective_date]").get_attribute("value")) == 10

    assert "berhasil diperbarui" in _edit(ui, "/master/tariffs", "tariff-table", "Tarif Selenium",
                                          {"name": "Tarif Selenium", "amount": "40000"})
    row = ui.dt_row("tariff-table", "Tarif Selenium").text
    assert "Rp 40.000" in row and "Rp 4.000.000" not in row, row
    assert "T00:00" not in row, f"Tanggal tampil mentah: {row}"

    # Simpan ulang tanpa mengubah apa pun: nominal tidak boleh berubah (dulu 35000.00 -> 3500000)
    assert "berhasil diperbarui" in _edit(ui, "/master/tariffs", "tariff-table", "Tarif Selenium", {})
    assert "Rp 40.000" in ui.dt_row("tariff-table", "Tarif Selenium").text


def test_ubah_kendaraan(ui):
    ui.go("/master/vehicles")
    row = ui.dt_row("vehicle-table", "W 9999 SEL")
    ui.click(row.find_element("css selector", "button[onclick^='edit']"))
    ui.visible("#editModal")
    assert "W 9999 SEL" in ui.el("#editModal .modal-title").text
    assert ui.el("#editModal [name=plate_number]").get_attribute("value") == "W 9999 SEL"
    for name, text in [("company_id", "PO SELENIUM"), ("branch_id", "CABANG SELENIUM"), ("vehicle_type_id", "Kendaraan Selenium")]:
        selected = ui.el(f"#editModal [name={name}] option:checked").text
        assert text in selected, f"{name} tidak terisi: {selected}"
    assert ui.el("#editModal [name=expiry_date]").get_attribute("value") == "2026-01-01"
    assert ui.el("#editModal [name=is_active]").is_selected()

    assert "berhasil diperbarui" in _edit(ui, "/master/vehicles", "vehicle-table", "W 9999 SEL", {"route": "Malang - Kediri"})
    ui.go("/master/vehicles")
    row = ui.dt_row("vehicle-table", "W 9999 SEL")
    ui.click(row.find_element("css selector", "button[onclick^='edit']"))
    ui.visible("#editModal")
    assert ui.el("#editModal [name=route]").get_attribute("value") == "Malang - Kediri"
    assert ui.el("#editModal [name=expiry_date]").get_attribute("value") == "2026-01-01", "Tanggal hilang setelah diedit"


# ---- Drill-down -----------------------------------------------------------------------------
def test_drill_down_cabang_perusahaan_kendaraan(ui):
    ui.as_admin()
    ui.go("/master/branches")
    row = ui.dt_row("branch-table", "CABANG MALANG")
    ui.click_nav(row.find_element("css selector", "a[href*='companies?branch_id=']"))
    ui.wait_text("Cabang: CABANG MALANG")
    companies = "\n".join(ui.dt("company-table"))
    assert "PO UJI SELENIUM SATU" in companies and "PO UJI SELENIUM TIGA" not in companies
    row = ui.dt_row("company-table", "PO UJI SELENIUM SATU")
    ui.click_nav(row.find_element("css selector", "a[href*='vehicles?']"))
    ui.wait_text("Perusahaan: PO UJI SELENIUM SATU")
    plates = "\n".join(ui.dt("vehicle-table"))
    assert "N 7001 UA" in plates and "N 7101 UB" not in plates
    ui.click_nav("a[href$='/master/vehicles']")
    assert ui.dt_total("vehicle-table") >= 12


def test_drill_down_jenis_kendaraan(ui):
    ui.go("/master/vehicle-types")
    row = ui.dt_row("vehicle-type-table", "Mobil Penumpang Umum")
    ui.click_nav(row.find_element("css selector", "a[href*='vehicle_type_id=']"))
    ui.wait_text("Jenis: Mobil Penumpang Umum")
    assert ui.dt_total("vehicle-table") == 4


def test_pencarian_tabel(ui):
    ui.go("/master/vehicles")
    rows = ui.dt("vehicle-table", search="L 7302")
    assert len(rows) == 1 and "L 7302 UD" in rows[0], rows


# ---- Hapus (urutan terbalik karena saling terkait) ------------------------------------------
def test_hapus_kendaraan(ui):
    assert "berhasil dihapus" in _delete(ui, "/master/vehicles", "vehicle-table", "W 9999 SEL")


def test_hapus_tarif(ui):
    assert "berhasil dihapus" in _delete(ui, "/master/tariffs", "tariff-table", "Tarif Selenium")


def test_hapus_jenis_kendaraan(ui):
    assert "berhasil dihapus" in _delete(ui, "/master/vehicle-types", "vehicle-type-table", "Kendaraan Selenium")


def test_hapus_perusahaan(ui):
    assert "berhasil dihapus" in _delete(ui, "/master/companies", "company-table", "PO SELENIUM DIUBAH")


def test_hapus_cabang(ui):
    assert "berhasil dihapus" in _delete(ui, "/master/branches", "branch-table", "CABANG SELENIUM")
