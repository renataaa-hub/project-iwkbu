"""Tahap 4: halaman Role & Permission. Ubah hak akses role, cek efeknya, lalu kembalikan."""
from conftest import login_as

PERMISSION = "rekap-pembayaran.view"


def _toggle_pimpinan_permission(ui, on: bool):
    ui.as_admin()
    ui.go("/setting/roles")
    row = ui.dt_row("role-table", "Pimpinan")
    ui.click(row.find_element("css selector", "button[onclick^='editRole']"))
    ui.visible("#editModal")
    ui.check(f"#editModal input[name='permissions[]'][value='{PERMISSION}']", on)
    ui.submit_modal("#editModal")
    ui.flash("success")


def test_daftar_role_lengkap(ui):
    ui.as_admin()
    ui.go("/setting/roles")
    rows = "\n".join(ui.dt("role-table"))
    for label in ["Super Admin", "Admin", "Pimpinan", "Finance", "Petugas"]:
        assert label in rows, label


def test_tambah_hak_akses_role_berlaku(ui, state):
    login_as(ui, "pimpinan", state)
    assert ui.fetch("/transaction/rekap-pembayaran")["status"] == 403
    _toggle_pimpinan_permission(ui, True)
    login_as(ui, "pimpinan", state)
    assert ui.fetch("/transaction/rekap-pembayaran")["status"] == 200


def test_cabut_hak_akses_role_berlaku(ui, state):
    _toggle_pimpinan_permission(ui, False)
    login_as(ui, "pimpinan", state)
    assert ui.fetch("/transaction/rekap-pembayaran")["status"] == 403
