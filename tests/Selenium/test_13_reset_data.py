"""Tahap 13 (terakhir): reset seluruh data operasional oleh Super Admin."""


def test_admin_biasa_tidak_melihat_tombol_reset(ui, state):
    from conftest import login_as
    login_as(ui, "admin", state)
    ui.go("/master/documents")
    assert not ui.all("[data-bs-target='#resetModal']")


def test_reset_semua_data(ui):
    ui.as_admin()
    ui.go("/master/documents")
    ui.open_modal("[data-bs-target='#resetModal']", "#resetModal")
    ui.click_nav("#resetModal button[type=submit]", timeout=120)
    assert "berhasil di-reset" in ui.flash("success")
    for page, table in [("/master/vehicles", "vehicle-table"), ("/master/companies", "company-table"),
                        ("/master/documents", "document-table"), ("/transaction/billings", "billing-table"),
                        ("/transaction/payments", "payment-table"), ("/transaction/visits/completed", "completed-table")]:
        ui.go(page)
        assert ui.dt_total(table) == 0, f"{page} masih berisi data setelah reset"
    ui.go("/dashboard")
    ui.no_error()
    assert "Rp 0" in ui.text
