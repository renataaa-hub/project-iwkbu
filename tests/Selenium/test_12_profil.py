"""Tahap 12: profil pengguna (ubah data, ubah sandi, konfirmasi sandi, hapus akun sendiri)."""
from conftest import ACCOUNTS, PASSWORD, login_as

TMP = {"name": "Akun Hapus Diri Uji", "email": "hapus.diri@iwkbu.test", "role": "petugas", "branch": "CABANG SURABAYA"}


def test_ubah_data_profil(ui, state):
    login_as(ui, "pimpinan", state)
    ui.go("/profile")
    ui.fill("form[action$='/profile'] #name", ACCOUNTS["pimpinan"]["name"] + " Baru")
    ui.click_nav("form[action$='/profile'] button[type=submit]")
    assert ui.all(".fade-out"), "Status 'Tersimpan' tidak muncul"
    assert ui.el("form[action$='/profile'] #name").get_attribute("value").endswith(" Baru")


def test_ubah_sandi_salah_sandi_lama(ui, state):
    ui.go("/profile")
    ui.fill("#update_password_current_password", "bukan-sandi-lama")
    ui.fill("#update_password_password", "Sandi-Lain-2026")
    ui.fill("#update_password_password_confirmation", "Sandi-Lain-2026")
    ui.click_nav("form[action$='/password'] button[type=submit]")
    assert ui.all("#update_password_current_password.is-invalid") or "salah" in ui.text.lower()


def test_ubah_sandi(ui, state):
    acc = ACCOUNTS["pimpinan"]
    new = "Sandi-Pimpinan-2026"
    ui.go("/profile")
    ui.fill("#update_password_current_password", PASSWORD)
    ui.fill("#update_password_password", new)
    ui.fill("#update_password_password_confirmation", new)
    ui.click_nav("form[action$='/password'] button[type=submit]")
    assert ui.all(".fade-out")
    state["pw_pimpinan"] = new
    ui.logout()
    login_as(ui, "pimpinan", state)
    assert ui.path == "/dashboard"


def test_konfirmasi_sandi(ui, state):
    login_as(ui, "pimpinan", state)
    ui.go("/confirm-password")
    ui.fill("#password", state["pw_pimpinan"])
    ui.click_nav("form[action$='/confirm-password'] button[type=submit]")
    assert ui.path == "/dashboard"


def test_hapus_akun_sendiri(ui, state):
    # Buat akun sementara lewat admin
    ui.as_admin()
    ui.go("/setting/users")
    ui.open_modal("[data-bs-target='#createModal']", "#createModal")
    ui.fill("#createModal #name", TMP["name"])
    ui.fill("#createModal #email", TMP["email"])
    ui.fill("#createModal #password", PASSWORD)
    ui.fill("#createModal #password_confirmation", PASSWORD)
    ui.select("#createModal #branch_id", text=TMP["branch"])
    ui.select("#createModal #roles", value=TMP["role"])
    ui.submit_modal("#createModal")
    ui.flash("success")

    ui.login(TMP["email"], PASSWORD)
    ui.go("/profile")
    ui.open_modal("[data-bs-target='#confirmUserDeletionModal']", "#confirmUserDeletionModal")
    ui.fill("#confirmUserDeletionModal #password", PASSWORD)
    ui.click_nav("#confirmUserDeletionModal button[type=submit]")
    assert ui.path == "/"
    ui.user = None
    ui.login(TMP["email"], PASSWORD, expect_ok=False)
    ui.wait_text("tidak cocok")
