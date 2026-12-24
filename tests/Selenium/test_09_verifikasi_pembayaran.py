"""Tahap 9: finance memeriksa bukti, menyetujui & menolak pembayaran; super admin menghapus pembayaran yang masih menunggu."""
from conftest import login_as, rupiah


def _open_payment(ui, amount: str):
    ui.go("/transaction/payments?status=PENDING")
    row = ui.dt_row("payment-table", amount)
    ui.click_nav(row.find_element("css selector", "a[href*='/transaction/payments/']"))


def test_daftar_pembayaran_dan_filter_status(ui, state):
    login_as(ui, "finance", state)
    ui.go("/transaction/payments")
    rows = "\n".join(ui.dt("payment-table"))
    for amount in ["20.000", "10.000", "5.000"]:
        assert amount in rows, amount
    ui.click_nav("a[href*='/transaction/payments?status=PENDING']")
    assert len(ui.dt("payment-table")) == 3
    for status in ["VERIFIED", "REJECTED"]:
        ui.go(f"/transaction/payments?status={status}")
        assert ui.dt("payment-table") == [], status


def test_bukti_pembayaran_bisa_dibuka(ui, state):
    login_as(ui, "finance", state)
    _open_payment(ui, "20.000")
    img = ui.el("img[alt='Bukti pembayaran']")
    res = ui.fetch(img.get_attribute("src"))
    assert res["status"] == 200 and "image" in res["type"], res
    assert "BCA" in ui.text and "1234567890" in ui.text


def test_setujui_pembayaran(ui, state):
    login_as(ui, "finance", state)
    _open_payment(ui, "20.000")
    ui.click("#approveBtn")
    ui.swal_confirm("Rp 20.000")
    assert "diverifikasi" in ui.flash("success")
    ui.wait_text("Terverifikasi")
    ui.wait_text("Bayar Sebagian")


def test_tolak_pembayaran_wajib_alasan(ui, state):
    login_as(ui, "finance", state)
    _open_payment(ui, "10.000")
    ui.click("#rejectBtn")
    ui.first_visible(".swal2-popup .swal2-textarea")
    ui.click(".swal2-confirm")  # tanpa alasan -> ditahan
    ui.visible(".swal2-validation-message")
    ui.swal_input("Nominal di bukti transfer tidak sesuai (tes)")
    assert "ditolak" in ui.flash("success").lower()
    ui.wait_text("Ditolak")
    ui.wait_text("Nominal di bukti transfer tidak sesuai (tes)")


def test_finance_tidak_bisa_menghapus_pembayaran(ui, state):
    login_as(ui, "finance", state)
    ui.go("/transaction/payments?status=PENDING")
    row = ui.dt_row("payment-table", "5.000")
    assert not row.find_elements("css selector", "button[onclick*='confirmDelete']")


def test_super_admin_menghapus_pembayaran_menunggu(ui, state):
    ui.as_admin()
    ui.go("/transaction/payments?status=PENDING")
    row = ui.dt_row("payment-table", "5.000")
    ui.click(row.find_element("css selector", "button[onclick*='confirmDelete']"))
    ui.swal_confirm()
    assert "berhasil dibatalkan" in ui.flash("success")
    ui.go("/transaction/payments?status=PENDING")
    assert ui.dt("payment-table") == []


def test_sisa_tagihan_berkurang_hanya_oleh_pembayaran_terverifikasi(ui, state):
    ui.as_admin()
    ui.go(f"/transaction/billings/{state['billing_id']}")
    paid = ui.el("th.text-success.fs-5").text
    outstanding = ui.el("th.text-danger.fs-5").text
    # Hanya pembayaran A (Rp 20.000) yang disetujui; B ditolak, C dihapus
    assert paid == rupiah(20000), f"Sudah dibayar {paid}, seharusnya {rupiah(20000)}"
    assert outstanding == rupiah(state["billing_total"] - 20000), f"Sisa tagihan {outstanding}"
