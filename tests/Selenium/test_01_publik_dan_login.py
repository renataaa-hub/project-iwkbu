"""Tahap 1: halaman publik, PWA, login, salah sandi, penguncian akun, logout."""
from conftest import ADMIN_EMAIL, ADMIN_PASSWORD


def test_landing_page(ui):
    ui.logout()
    ui.go("/")
    assert "IWKBU" in ui.d.title or "IWKBU" in ui.text
    assert ui.all("a[href$='/login']"), "Tidak ada tautan ke halaman login"
    assert ui.all("a[href$='/register']"), "Tidak ada tautan pendaftaran petugas"


def test_pwa_manifest_service_worker_dan_offline(ui):
    ui.go("/")
    for path, kind in [("/manifest.webmanifest", ""), ("/sw.js", "javascript"), ("/offline.html", "html")]:
        res = ui.fetch(path)
        assert res["status"] == 200 and res["size"] > 0, (path, res)
        assert kind in res["type"], (path, res)
    assert ui.all("link[rel='manifest']"), "Tag manifest PWA tidak ada"


def test_halaman_terlindungi_mengarah_ke_login(ui):
    for path in ["/dashboard", "/master/vehicles", "/transaction/billings", "/setting/users", "/profile"]:
        ui.go(path)
        assert ui.path == "/login", f"{path} tidak mengarah ke login, tapi {ui.d.current_url}"


def test_login_salah_sandi(ui):
    ui.go("/login")
    ui.fill("#email", ADMIN_EMAIL)
    ui.fill("#password", "sandi-yang-salah")
    ui.click("form[action$='/login'] button[type=submit]")
    ui.wait_text("Email atau kata sandi tidak cocok")
    assert ui.path == "/login"


def test_login_validasi_kosong(ui):
    ui.go("/login")
    ui.click_nav("form[action$='/login'] button[type=submit]")
    assert ui.path == "/login"
    assert ui.all(".field__error"), "Pesan validasi tidak muncul untuk form kosong"


def test_akun_terkunci_setelah_5_kali_salah(ui):
    email = "kunci.uji@iwkbu.test"  # akun fiktif supaya akun asli tidak ikut terkunci
    for _ in range(6):
        ui.go("/login")
        ui.fill("#email", email)
        ui.fill("#password", "salah-terus")
        ui.click_nav("form[action$='/login'] button[type=submit]")
    ui.wait_text("Terlalu banyak percobaan masuk")


def test_login_berhasil_dan_logout(ui):
    ui.login(ADMIN_EMAIL, ADMIN_PASSWORD)
    assert ui.path == "/dashboard"
    ui.wait_text("Dashboard")
    ui.logout()
    ui.go("/dashboard")
    assert ui.path == "/login", "Setelah logout masih bisa membuka dashboard"


def test_halaman_lupa_sandi_dan_daftar_tampil(ui):
    ui.go("/login")
    ui.click("a[href$='/forgot-password']")
    ui.wait_url("/forgot-password")
    assert ui.all("input[name=email]")
    ui.go("/login")
    ui.click("form + p a[href$='/register'], a[href$='/register']")
    ui.wait_url("/register")
    for name in ["name", "email", "branch_id", "password", "password_confirmation"]:
        assert ui.all(f"[name={name}]"), f"Field {name} tidak ada di form daftar"
