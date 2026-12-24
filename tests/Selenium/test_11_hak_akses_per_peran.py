"""Tahap 11: matriks hak akses. Setiap peran hanya bisa membuka halaman & aksi yang diizinkan."""
import pytest

from conftest import ADMIN_EMAIL, ADMIN_PASSWORD, login_as

PAGES = [
    "/dashboard", "/profile",
    "/master/branches", "/master/companies", "/master/vehicle-types", "/master/tariffs", "/master/vehicles", "/master/documents",
    "/transaction/billings", "/transaction/billings/create", "/transaction/payments",
    "/transaction/visits/ongoing", "/transaction/visits/completed", "/transaction/rekap-pembayaran",
    "/setting/users", "/setting/roles",
]

# Halaman yang DITOLAK (403) per peran; sisanya harus 200
FORBIDDEN = {
    "admin": set(),
    "pimpinan": {"/master/vehicle-types", "/master/documents", "/transaction/billings/create",
                 "/transaction/visits/ongoing", "/transaction/rekap-pembayaran", "/setting/roles"},
    "finance": {"/master/vehicle-types", "/master/documents", "/transaction/billings/create",
                "/transaction/visits/ongoing", "/setting/users", "/setting/roles"},
    "petugas": {"/master/vehicle-types", "/master/tariffs", "/master/documents", "/setting/users", "/setting/roles"},
}


@pytest.mark.parametrize("role", ["admin", "pimpinan", "finance", "petugas"])
def test_akses_halaman(ui, state, role):
    login_as(ui, role, state)
    ui.go("/dashboard")
    wrong = {}
    for page in PAGES:
        status = ui.fetch(page)["status"]
        expected = 403 if page in FORBIDDEN[role] else 200
        if status != expected:
            wrong[page] = f"dapat {status}, seharusnya {expected}"
    assert not wrong, f"Hak akses {role} tidak sesuai: {wrong}"


def test_super_admin_bisa_membuka_semua(ui):
    ui.as_admin()
    ui.go("/dashboard")
    bad = {p: ui.fetch(p)["status"] for p in PAGES}
    assert all(s == 200 for s in bad.values()), bad


def _post(ui, url):
    return ui.d.execute_async_script("""
        const done = arguments[arguments.length - 1];
        const token = document.querySelector('meta[name=csrf-token]').content;
        fetch(arguments[0], {method: 'POST', credentials: 'same-origin', redirect: 'manual',
              headers: {'X-CSRF-TOKEN': token, 'Accept': 'text/html'}, body: new FormData()})
          .then(r => done(r.status)).catch(() => done(0));
    """, url)


def test_aksi_terlarang_ditolak(ui, state):
    checks = [
        ("pimpinan", "/transaction/billings"),                               # buat tagihan
        ("pimpinan", f"/transaction/visits/{state['visit_id']}/complete"),   # kelola kunjungan
        ("finance", "/master/documents/reset"),                              # reset data
        ("petugas", "/master/documents/reset"),
        ("admin", "/master/documents/reset"),                                # hanya Super Admin
        ("petugas", "/transaction/payments/1/verify"),                       # verifikasi khusus finance
        ("petugas", "/master/branches"),                                     # tambah cabang
    ]
    wrong = []
    for role, url in checks:
        login_as(ui, role, state)
        ui.go("/profile")
        status = _post(ui, url)
        if status != 403:
            wrong.append(f"{role} POST {url} -> {status}")
    assert not wrong, wrong


@pytest.mark.parametrize("role,visible,hidden", [
    ("petugas", ["/transaction/visits/ongoing", "/transaction/rekap-pembayaran"], ["/setting/users", "/master/documents"]),
    ("finance", ["/transaction/payments", "/transaction/rekap-pembayaran"], ["/transaction/visits/ongoing", "/setting/users"]),
    ("pimpinan", ["/transaction/visits/completed", "/setting/users"], ["/transaction/visits/ongoing", "/master/documents"]),
])
def test_menu_sidebar_sesuai_peran(ui, state, role, visible, hidden):
    login_as(ui, role, state)
    ui.go("/dashboard")
    hrefs = {a.get_attribute("href").split("?")[0].replace(ui.d.current_url.split("/dashboard")[0], "")
             for a in ui.all(".main-sidebar a[href]")}
    for h in visible:
        assert h in hrefs, f"Menu {h} seharusnya tampil untuk {role}"
    for h in hidden:
        assert h not in hrefs, f"Menu {h} seharusnya tersembunyi untuk {role}"
