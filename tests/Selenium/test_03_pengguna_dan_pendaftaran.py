"""Tahap 3: pendaftaran mandiri petugas, aktivasi, tambah/edit/hapus pengguna, lupa & reset kata sandi."""
from conftest import ACCOUNTS, NEW_PASSWORD, PASSWORD, login_as, read_reset_link


def test_daftar_mandiri_petugas(ui):
    acc = ACCOUNTS["petugas"]
    ui.logout()
    ui.go("/register")
    ui.fill("#name", acc["name"])
    ui.fill("#email", acc["email"])
    ui.select("#branch_id", text=acc["branch"])
    ui.fill("#password", PASSWORD)
    ui.fill("#password_confirmation", PASSWORD)
    ui.click("form[action$='/register'] button[type=submit]")
    ui.wait_url("/login")
    ui.wait_text("akan aktif setelah disetujui")


def test_daftar_validasi_email_ganda_dan_sandi_beda(ui):
    acc = ACCOUNTS["petugas"]
    ui.go("/register")
    ui.fill("#name", "Duplikat")
    ui.fill("#email", acc["email"])
    ui.select("#branch_id", text=acc["branch"])
    ui.fill("#password", PASSWORD)
    ui.fill("#password_confirmation", PASSWORD + "x")
    ui.click_nav("form[action$='/register'] button[type=submit]")
    assert ui.path == "/register"
    errors = ui.visible(".field__error").text
    assert errors, "Pesan validasi tidak muncul"


def test_akun_baru_belum_bisa_login(ui):
    acc = ACCOUNTS["petugas"]
    ui.login(acc["email"], PASSWORD, expect_ok=False)
    ui.wait_text("belum diaktifkan")
    assert ui.path == "/login"


def test_admin_mengaktifkan_akun_pendaftaran(ui):
    acc = ACCOUNTS["petugas"]
    ui.as_admin()
    ui.go("/setting/users")
    ui.wait_text("menunggu aktivasi")
    ui.click("a[href*='status=pending']")
    ui.wait_url("status=pending")
    row = ui.dt_row("user-table", acc["email"])
    ui.click(row.find_element("css selector", ".btn-activate-user"))
    ui.swal_confirm(acc["name"])
    assert "diaktifkan" in ui.flash("success")


def test_petugas_terdaftar_bisa_login(ui, state):
    login_as(ui, "petugas", state)
    assert ui.path == "/dashboard"


def _create_user(ui, acc, password=PASSWORD):
    ui.go("/setting/users")
    modal = ui.open_modal("[data-bs-target='#createModal']", "#createModal")
    ui.fill("#createModal #name", acc["name"])
    ui.fill("#createModal #email", acc["email"])
    ui.fill("#createModal #password", password)
    ui.fill("#createModal #password_confirmation", password)
    if acc.get("branch"):
        ui.select("#createModal #branch_id", text=acc["branch"])
    ui.select("#createModal #roles", value=acc["role"])
    ui.check("#createModal #is_active", True)
    ui.submit_modal("#createModal")


def test_admin_menambah_pengguna_semua_peran(ui):
    ui.as_admin()
    for key in ["petugas_sby", "finance", "pimpinan", "admin"]:
        _create_user(ui, ACCOUNTS[key])
        assert "berhasil ditambahkan" in ui.flash("success"), key
    ui.go("/setting/users")
    rows = "\n".join(ui.dt("user-table", search="iwkbu.test"))
    for key in ["petugas", "petugas_sby", "finance", "pimpinan", "admin"]:
        assert ACCOUNTS[key]["email"] in rows, key


def test_tambah_pengguna_email_ganda_ditolak(ui):
    ui.as_admin()
    _create_user(ui, ACCOUNTS["finance"])
    ui.wait_text("email")
    assert "berhasil ditambahkan" not in ui.text


def test_edit_pengguna(ui):
    acc = ACCOUNTS["admin"]
    ui.as_admin()
    ui.go("/setting/users")
    row = ui.dt_row("user-table", acc["email"])
    ui.click(row.find_element("css selector", ".btn-edit-user"))
    ui.visible("#editModal")
    assert ui.el("#edit_email").get_attribute("value") == acc["email"]
    ui.fill("#edit_name", acc["name"] + " (Diedit)")
    ui.submit_modal("#editModal")
    assert "berhasil diperbarui" in ui.flash("success")
    assert acc["name"] + " (Diedit)" in "\n".join(ui.dt("user-table", search=acc["email"]))


def test_hapus_pengguna(ui):
    tmp = {"name": "Pengguna Sementara Uji", "email": "sementara@iwkbu.test", "role": "petugas", "branch": "CABANG MALANG"}
    ui.as_admin()
    _create_user(ui, tmp)
    ui.flash("success")
    row = ui.dt_row("user-table", tmp["email"])
    ui.click(row.find_element("css selector", ".btn-delete-user"))
    ui.swal_confirm(tmp["name"])
    assert "berhasil dihapus" in ui.flash("success")
    assert not any(tmp["email"] in r for r in ui.dt("user-table", search=tmp["email"]))


def test_tidak_bisa_mengubah_akun_sendiri_dari_daftar(ui):
    ui.as_admin()
    ui.go("/setting/users")
    row = ui.dt_row("user-table", "admin@iwkbu.jasaraharja.co.id")
    assert not row.find_elements("css selector", ".btn-edit-user, .btn-delete-user")


def test_lupa_dan_reset_kata_sandi(ui, state):
    acc = ACCOUNTS["petugas"]
    ui.logout()
    ui.go("/forgot-password")
    ui.fill("input[name=email]", acc["email"])
    ui.click_nav("form button[type=submit]")
    assert "tautan atur ulang kata sandi sudah dikirim" in ui.visible(".notice").text
    link = read_reset_link(acc["email"])
    ui.go(link)
    assert "/reset-password/" in ui.d.current_url
    ui.fill("input[name=password]", NEW_PASSWORD)
    ui.fill("input[name=password_confirmation]", NEW_PASSWORD)
    ui.click("form button[type=submit]")
    ui.wait_url("/login")
    state["pw_petugas"] = NEW_PASSWORD
    login_as(ui, "petugas", state)
    assert ui.path == "/dashboard"
    ui.logout()
    ui.login(acc["email"], PASSWORD, expect_ok=False)
    ui.wait_text("tidak cocok")
