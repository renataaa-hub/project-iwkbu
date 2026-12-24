"""Tahap 7: daftar tagihan per status, batalkan tagihan, buat tagihan baru, detail, mode edit, cetak -> On Going."""
import pytest

from conftest import expected_company_total, rupiah

COMPANY = "PO UJI SELENIUM DUA"   # cabang Malang -> ditangani petugas Rina


def test_daftar_tagihan_belum_lunas(ui):
    """Menu Tagihan > Belum Lunas: tagihan belum bayar/sebagian yang belum dicetak ke On Going."""
    ui.as_admin()
    ui.go("/dashboard")
    menu = ui.d.find_element("xpath", "//a[contains(@class,'nav-link') and @href='#' and .//p[contains(normalize-space(),'Tagihan')]]")
    ui.click(menu)  # buka submenu Tagihan
    ui.click_nav(ui.first_visible("a[href*='/transaction/billings?status=UNPAID']"))
    rows = "\n".join(ui.dt("billing-table"))
    for name in ["PO UJI SELENIUM SATU", COMPANY, "PO UJI SELENIUM TIGA"]:
        assert name in rows, name
    assert "Belum Bayar" in rows


def test_batalkan_tagihan(ui):
    ui.as_admin()
    ui.go("/transaction/billings")
    row = ui.dt_row("billing-table", COMPANY)
    ui.click(row.find_element("css selector", "button[onclick*='confirmDelete']"))
    ui.swal_confirm("membatalkan tagihan")
    assert "berhasil dibatalkan" in ui.flash("success")
    assert not any(COMPANY in r for r in ui.dt("billing-table")), "Tagihan yang dibatalkan masih ada di daftar"


def test_buat_tagihan_baru(ui, state):
    expected = expected_company_total("PO-T02")
    ui.as_admin()
    ui.go("/transaction/billings")
    ui.click_nav("a[href$='/transaction/billings/create']")
    ui.select("#company_id", text=COMPANY)
    ui.wait().until(lambda d: len(ui.all(".vehicle-checkbox")) == 3, message="Kendaraan perusahaan tidak termuat")
    assert ui.el("#totalAmount").text == rupiah(expected)

    # Batal pilih semua -> total 0 & tombol simpan nonaktif; pilih semua -> kembali
    ui.click("#bDeselectAll")
    assert ui.el("#totalAmount").text == "Rp 0"
    assert not ui.el("#btnSubmit").is_enabled()
    ui.click("#btnSelectAll")
    assert ui.el("#totalAmount").text == rupiah(expected)
    first = ui.all(".vehicle-checkbox")[0]
    amount = float(first.get_attribute("data-amount"))
    ui.click(first)
    assert ui.el("#totalAmount").text == rupiah(expected - amount)
    ui.click("#checkAllVehicles")
    assert ui.el("#totalAmount").text == rupiah(expected)

    ui.fill("#notes", "Tagihan dibuat oleh tes Selenium")
    ui.click_nav("#btnSubmit")
    assert "Tagihan berhasil dibuat" in ui.flash("success")
    assert "/transaction/billings/" in ui.path
    state["billing_id"] = int(ui.path.rstrip("/").rsplit("/", 1)[1])
    state["billing_total"] = expected
    text = ui.text
    assert COMPANY in text
    for plate in ["N 7101 UB", "N 7102 UB", "N 7103 UB"]:
        assert plate in text


def test_total_tagihan_tersimpan_bulan_kali_tarif(ui, state):
    ui.go(f"/transaction/billings/{state['billing_id']}")
    assert rupiah(state["billing_total"]) in ui.text, f"Total tersimpan bukan {rupiah(state['billing_total'])}"


def test_mode_edit_surat_tagihan(ui, state):
    ui.go(f"/transaction/billings/{state['billing_id']}")
    ui.click("#editModeBtn")
    assert ui.el("#printArea").get_attribute("contenteditable") == "true"
    ui.click("#editModeBtn")
    assert ui.el("#printArea").get_attribute("contenteditable") == "false"


def test_cetak_tagihan_pindah_ke_on_going(ui, state):
    ui.go(f"/transaction/billings/{state['billing_id']}")
    # Dialog cetak browser diganti agar tes tidak tertahan
    ui.d.execute_script("window.print = () => setTimeout(() => window.dispatchEvent(new Event('afterprint')), 100);")
    ui.click("#printBtn")
    ui.swal_confirm("On Going", nav=False)
    ui.wait_url("/transaction/visits/", timeout=30)
    state["visit_id"] = int(ui.path.rstrip("/").rsplit("/", 1)[1])
    ui.go("/transaction/visits/ongoing")
    assert any(COMPANY in r for r in ui.dt("ongoing-table"))


def test_tagihan_tercetak_keluar_dari_daftar_belum_lunas(ui, state):
    ui.go("/transaction/billings")
    assert not any(COMPANY in r for r in ui.dt("billing-table")), "Tagihan yang sudah dicetak masih di Belum Lunas"
    ui.go(f"/transaction/billings/{state['billing_id']}")
    ui.wait_text("Kunjungan: On Going")
