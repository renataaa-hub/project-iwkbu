"""
Fixture & helper bersama untuk tes Selenium IWKBU.

Tes dijalankan berurutan (nama file test_01 ... test_13) karena setiap tahap memakai data
dari tahap sebelumnya, persis seperti alur kerja nyata: upload Excel -> pengguna -> master data
-> tagihan -> kunjungan petugas -> pembayaran -> verifikasi finance -> rekap -> reset data.

Jalankan lewat run.sh agar memakai database & storage terpisah.
"""
from __future__ import annotations

import datetime as dt
import io
import os
import re
import time
from pathlib import Path
from urllib.parse import urlparse
from zoneinfo import ZoneInfo

import pytest
from openpyxl import Workbook
from PIL import Image, ImageDraw
from selenium import webdriver
from selenium.common.exceptions import StaleElementReferenceException, TimeoutException, WebDriverException
from selenium.webdriver.common.by import By
from selenium.webdriver.remote.webelement import WebElement
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.support.ui import Select, WebDriverWait

BASE_URL = os.environ.get("BASE_URL", "http://127.0.0.1:8010").rstrip("/")
LOG_FILE = os.environ.get("IWKBU_LOG_FILE")
HEADLESS = os.environ.get("HEADLESS", "1") != "0"
TIMEOUT = int(os.environ.get("SELENIUM_TIMEOUT", "20"))

# Tes ini membuat, mengubah, dan MERESET semua data. Jangan pernah diarahkan ke server sungguhan.
if urlparse(BASE_URL).hostname not in {"127.0.0.1", "localhost"}:
    raise SystemExit(f"Menolak menjalankan tes ke {BASE_URL}: hanya boleh server lokal (lihat run.sh).")

ADMIN_EMAIL = os.environ.get("ADMIN_EMAIL", "admin@iwkbu.jasaraharja.co.id")
ADMIN_PASSWORD = os.environ.get("ADMIN_PASSWORD", "password")
PASSWORD = "Uji-Selenium-2026"  # sandi semua akun yang dibuat tes

# "Hari ini" menurut aplikasi (config/app.php: Asia/Jakarta / WIB)
APP_TIMEZONE = os.environ.get("APP_TIMEZONE", "Asia/Jakarta")
TODAY = dt.datetime.now(ZoneInfo(APP_TIMEZONE)).date()
TODAY_WIB = dt.datetime.now(ZoneInfo("Asia/Jakarta")).date()

# Lokasi palsu untuk foto kunjungan (Kota Malang)
GEO = {"latitude": -7.966620, "longitude": 112.632632, "accuracy": 12}


# --------------------------------------------------------------------------------------------
# Perhitungan acuan (harus sama dengan Vehicle::monthsOverdue di aplikasi)
# --------------------------------------------------------------------------------------------
def months_overdue(expiry: dt.date, today: dt.date = TODAY) -> int:
    if expiry >= today:
        return 0
    months = (today.year - expiry.year) * 12 + (today.month - expiry.month)
    if today.day < expiry.day:
        months -= 1
    return months + 1


def add_months(d: dt.date, months: int) -> dt.date:
    y, m = divmod(d.month - 1 + months, 12)
    year, month = d.year + y, m + 1
    for day in (d.day, 30, 29, 28):
        try:
            return dt.date(year, month, day)
        except ValueError:
            continue
    raise ValueError(d)


def rupiah(amount: float) -> str:
    return "Rp " + f"{int(round(amount)):,}".replace(",", ".")


# --------------------------------------------------------------------------------------------
# Data uji Excel: 4 perusahaan, 2 cabang, 12 kendaraan (sebagian lunas, sebagian menunggak)
# --------------------------------------------------------------------------------------------
VEHICLES = [
    # nopol, kode_po, nama_po, cabang, jenis, tarif, akhir berlaku
    ("N 7001 UA", "PO-T01", "PO UJI SELENIUM SATU", "CABANG MALANG", "BUS - Bus Umum", 25000, add_months(TODAY, -40)),
    ("N 7002 UA", "PO-T01", "PO UJI SELENIUM SATU", "CABANG MALANG", "BUS - Bus Umum", 25000, add_months(TODAY, -7)),
    ("N 7003 UA", "PO-T01", "PO UJI SELENIUM SATU", "CABANG MALANG", "BUS - Bus Umum", 25000, add_months(TODAY, 5)),
    ("N 7101 UB", "PO-T02", "PO UJI SELENIUM DUA", "CABANG MALANG", "MPU - Mobil Penumpang Umum", 15000, add_months(TODAY, -3)),
    ("N 7102 UB", "PO-T02", "PO UJI SELENIUM DUA", "CABANG MALANG", "MPU - Mobil Penumpang Umum", 15000, add_months(TODAY, -15)),
    ("N 7103 UB", "PO-T02", "PO UJI SELENIUM DUA", "CABANG MALANG", "MPU - Mobil Penumpang Umum", 15000, add_months(TODAY, -1)),
    ("L 7201 UC", "PO-T03", "PO UJI SELENIUM TIGA", "CABANG SURABAYA", "BUS - Bus Umum", 25000, add_months(TODAY, -24)),
    ("L 7202 UC", "PO-T03", "PO UJI SELENIUM TIGA", "CABANG SURABAYA", "BUS - Bus Umum", 25000, add_months(TODAY, -2)),
    ("L 7203 UC", "PO-T03", "PO UJI SELENIUM TIGA", "CABANG SURABAYA", "MPU - Mobil Penumpang Umum", 15000, add_months(TODAY, 2)),
    ("L 7301 UD", "PO-T04", "PO UJI SELENIUM EMPAT", "CABANG SURABAYA", "BUS - Bus Umum", 25000, add_months(TODAY, 1)),
    ("L 7302 UD", "PO-T04", "PO UJI SELENIUM EMPAT", "CABANG SURABAYA", "BUS - Bus Umum", 25000, add_months(TODAY, 11)),
    ("L 7303 UD", "PO-T04", "PO UJI SELENIUM EMPAT", "CABANG SURABAYA", "BUS - Bus Umum", 25000, TODAY),  # hari terakhir: masih lunas
]


def expected_company_total(code: str) -> int:
    """Total tagihan otomatis per perusahaan: jumlah (bulan menunggak x tarif) kendaraan yang menunggak."""
    return sum(months_overdue(exp) * tarif for _, kode, _, _, _, tarif, exp in VEHICLES if kode == code and exp < TODAY)


def build_excel(path: Path) -> None:
    """Meniru format Excel kantor, termasuk kolom rumus N/O/P yang harus diabaikan sistem."""
    wb = Workbook()
    ws = wb.active
    ws.title = "DATA"
    ws.append([
        "NO", "NOMOR POLISI", "STATUS KENDARAAN", "KODE PO", "NAMA PO", "NAMA CABANG / WILAYAH",
        "FORMULA", "TARIF", "JENIS KENDARAAN", "TANGGAL TRANSAKSI TERAKHIR", "LOKET",
        "MULAI BERLAKU", "AKHIR BERLAKU", "STATUS LUNAS IWKBU", "JMLH BULAN MENUNGGAK", "JMLH Rp MENUNGGAK",
    ])
    for i, (plate, kode, nama, cabang, jenis, tarif, expiry) in enumerate(VEHICLES, start=2):
        loket = "MALANG" if "MALANG" in cabang else "SURABAYA"
        ws.append([
            i - 1, plate, "AKTIF", kode, nama, cabang, "F-01", tarif, jenis,
            add_months(expiry, -12), loket, add_months(expiry, -12), expiry,
            f'=IF(M{i}>=TODAY(),"LUNAS","TIDAK LUNAS")', f'=DATEDIF(M{i},TODAY(),"M")', f"=O{i}*H{i}",
        ])
        for col in ("J", "L", "M"):
            ws[f"{col}{i}"].number_format = "DD/MM/YYYY"
    wb.save(path)


def build_image(path: Path, text: str, size=(1280, 960), fmt="JPEG") -> None:
    img = Image.new("RGB", size, (230, 236, 245))
    draw = ImageDraw.Draw(img)
    draw.rectangle([80, 200, size[0] - 80, size[1] - 120], fill=(41, 82, 140))
    draw.rectangle([size[0] // 2 - 90, size[1] - 330, size[0] // 2 + 90, size[1] - 120], fill=(250, 250, 250))
    draw.text((100, 80), text, fill=(20, 20, 20))
    img.save(path, fmt)


def build_pdf(path: Path, text: str) -> None:
    img = Image.new("RGB", (1240, 1754), "white")
    ImageDraw.Draw(img).text((120, 120), text, fill="black")
    img.save(path, "PDF")


@pytest.fixture(scope="session")
def files(tmp_path_factory) -> dict[str, Path]:
    d = tmp_path_factory.mktemp("berkas-uji")
    out = {
        "excel": d / "Data Kendaraan Uji Selenium.xlsx",
        "photo": d / "foto-kunjungan.jpg",
        "proof": d / "bukti-transfer.png",
        "proof_jpg": d / "bukti-rekap.jpg",
        "signed": d / "spk-bertanda-tangan.pdf",
        "bad": d / "bukan-excel.txt",
    }
    build_excel(out["excel"])
    build_image(out["photo"], "FOTO KUNJUNGAN UJI SELENIUM - KANTOR PO")
    build_image(out["proof"], "BUKTI TRANSFER UJI (CONTOH)", (900, 1200), "PNG")
    build_image(out["proof_jpg"], "BUKTI BAYAR REKAP UJI (CONTOH)", (900, 1200))
    build_pdf(out["signed"], "SPK BERTANDA TANGAN & STEMPEL - UJI SELENIUM")
    out["bad"].write_text("ini bukan file excel")
    return out


# --------------------------------------------------------------------------------------------
# Browser
# --------------------------------------------------------------------------------------------
def make_driver() -> webdriver.Chrome:
    opts = webdriver.ChromeOptions()
    if HEADLESS:
        opts.add_argument("--headless=new")
    opts.add_argument("--window-size=1440,1000")
    opts.add_argument("--use-fake-device-for-media-stream")  # kamera palsu untuk fitur foto kunjungan
    opts.add_argument("--use-fake-ui-for-media-stream")      # izin kamera otomatis
    opts.add_argument("--disable-search-engine-choice-screen")
    opts.add_argument("--lang=id-ID")
    opts.add_experimental_option("prefs", {
        "profile.default_content_setting_values.geolocation": 1,
        "profile.default_content_setting_values.media_stream_camera": 1,
        "credentials_enable_service": False,
        "profile.password_manager_enabled": False,
        "profile.password_manager_leak_detection": False,
    })
    driver = webdriver.Chrome(options=opts)
    driver.set_page_load_timeout(60)
    try:
        driver.execute_cdp_cmd("Browser.grantPermissions", {"origin": BASE_URL, "permissions": ["geolocation", "videoCapture"]})
    except Exception:
        pass
    driver.execute_cdp_cmd("Emulation.setGeolocationOverride", GEO)
    return driver


class UI:
    """Pembungkus kecil di atas WebDriver supaya tes mudah dibaca."""

    def __init__(self, driver: webdriver.Chrome):
        self.d = driver
        self.user: str | None = None

    # ---- navigasi & tunggu --------------------------------------------------------------
    def go(self, path: str) -> "UI":
        self.d.get(path if path.startswith("http") else BASE_URL + path)
        self.wait_ready()
        return self

    def wait(self, timeout: int = TIMEOUT) -> WebDriverWait:
        return WebDriverWait(self.d, timeout, ignored_exceptions=(StaleElementReferenceException,))

    def wait_ready(self) -> None:
        self.wait().until(lambda d: d.execute_script("return document.readyState") == "complete")
        self.wait_ajax()

    def wait_ajax(self) -> None:
        self.wait().until(lambda d: d.execute_script("return !window.jQuery || jQuery.active === 0"))

    @property
    def path(self) -> str:
        return urlparse(self.d.current_url).path

    @property
    def text(self) -> str:
        return self.d.find_element(By.TAG_NAME, "body").text

    def el(self, css: str, timeout: int = TIMEOUT) -> WebElement:
        return self.wait(timeout).until(EC.presence_of_element_located((By.CSS_SELECTOR, css)))

    def visible(self, css: str, timeout: int = TIMEOUT) -> WebElement:
        return self.wait(timeout).until(EC.visibility_of_element_located((By.CSS_SELECTOR, css)))

    def first_visible(self, css: str, timeout: int = TIMEOUT) -> WebElement:
        """Elemen pertama yang terlihat (mis. tautan di tabel desktop, bukan versi HP yang tersembunyi)."""
        found = []
        def _find(d):
            found[:] = [e for e in d.find_elements(By.CSS_SELECTOR, css) if e.is_displayed()]
            return bool(found)
        try:
            self.wait(timeout).until(_find)
        except TimeoutException:
            raise AssertionError(f"Tidak ada elemen terlihat untuk '{css}' di {self.d.current_url}")
        return found[0]

    def all(self, css: str) -> list[WebElement]:
        return self.d.find_elements(By.CSS_SELECTOR, css)

    def click(self, target: str | WebElement) -> None:
        el = self.wait().until(EC.element_to_be_clickable((By.CSS_SELECTOR, target))) if isinstance(target, str) else target
        self.d.execute_script("arguments[0].scrollIntoView({block:'center'})", el)
        try:
            el.click()
        except Exception:
            self.d.execute_script("arguments[0].click()", el)

    def click_nav(self, target: str | WebElement, timeout: int = TIMEOUT) -> None:
        """Klik yang memicu pindah halaman; tunggu sampai halaman lama benar-benar diganti."""
        old = self.d.find_element(By.TAG_NAME, "html")
        self.click(target)

        def _replaced(_):
            try:
                old.is_enabled()
                return False
            except (StaleElementReferenceException, WebDriverException):
                return True  # Chrome baru: "Node ... does not belong to the document"
        self.wait(timeout).until(_replaced)
        self.wait_ready()

    def click_text(self, text: str, tag: str = "*") -> None:
        xp = f"//{tag}[normalize-space()={xq(text)} or .//text()[normalize-space()={xq(text)}]]"
        el = self.wait().until(EC.element_to_be_clickable((By.XPATH, xp)))
        self.click(el)

    def wait_text(self, text: str, timeout: int = TIMEOUT) -> None:
        try:
            self.wait(timeout).until(lambda d: text.lower() in d.find_element(By.TAG_NAME, "body").text.lower())
        except TimeoutException:
            raise AssertionError(f"Teks '{text}' tidak muncul di {self.d.current_url}.\nIsi halaman:\n{self.text[:1500]}")

    def wait_url(self, fragment: str, timeout: int = TIMEOUT) -> None:
        try:
            self.wait(timeout).until(lambda d: fragment in d.current_url)
        except TimeoutException:
            raise AssertionError(f"URL tidak berisi '{fragment}', sekarang {self.d.current_url}\n{self.text[:1200]}")
        self.wait_ready()

    # ---- form ---------------------------------------------------------------------------
    def fill(self, target: str | WebElement, value) -> WebElement:
        el = self.el(target) if isinstance(target, str) else target
        typ = (el.get_attribute("type") or "").lower()
        if typ in {"date", "hidden"} or not el.is_displayed():
            self.d.execute_script(
                "arguments[0].value = arguments[1];"
                "arguments[0].dispatchEvent(new Event('input', {bubbles:true}));"
                "arguments[0].dispatchEvent(new Event('change', {bubbles:true}));", el, str(value))
        else:
            el.clear()
            el.send_keys(str(value))
        return el

    def select(self, target: str | WebElement, value: str | None = None, text: str | None = None) -> None:
        el = self.el(target) if isinstance(target, str) else target
        s = Select(el)
        if value is not None:
            s.select_by_value(str(value))
        else:
            option = next((o for o in s.options if text.lower() in o.text.lower()), None)
            assert option is not None, f"Pilihan '{text}' tidak ada. Tersedia: {[o.text for o in s.options]}"
            s.select_by_visible_text(option.text)
        self.d.execute_script("arguments[0].dispatchEvent(new Event('change', {bubbles:true})); if (window.jQuery) jQuery(arguments[0]).trigger('change');", el)

    def check(self, target: str | WebElement, on: bool = True) -> None:
        el = self.el(target) if isinstance(target, str) else target
        if el.is_selected() != on:
            self.click(el)

    def upload(self, target: str | WebElement, path: Path) -> None:
        el = self.el(target) if isinstance(target, str) else target
        self.d.execute_script("arguments[0].classList.remove('d-none'); arguments[0].style.display='block';", el)
        el.send_keys(str(path))

    def submit_modal(self, modal_css: str) -> None:
        self.click_nav(f"{modal_css} button[type=submit]")

    def open_modal(self, trigger_css: str, modal_css: str) -> WebElement:
        self.click(trigger_css)
        modal = self.visible(modal_css)
        self.wait().until(lambda d: "show" in modal.get_attribute("class"))
        return modal

    # ---- pesan & dialog -----------------------------------------------------------------
    def flash(self, kind: str = "success", timeout: int = TIMEOUT) -> str:
        """Teks notifikasi (.alert-success / .alert-danger ...) setelah redirect."""
        try:
            return self.visible(f".content .alert-{kind}", timeout).text
        except TimeoutException:
            raise AssertionError(f"Notifikasi '{kind}' tidak muncul di {self.d.current_url}.\n{self.text[:1500]}")

    def no_error(self) -> None:
        errors = [e.text for e in self.all(".content .alert-danger") if e.is_displayed()]
        assert not errors, f"Ada pesan error: {errors}"
        assert "Server Error" not in self.d.title and "Exception" not in self.d.title, self.d.title

    def swal_confirm(self, text_contains: str | None = None, nav: bool = True, timeout: int = TIMEOUT) -> None:
        """Klik tombol konfirmasi SweetAlert. nav=True: tunggu halaman berikutnya selesai dimuat."""
        popup = self.visible(".swal2-popup")
        if text_contains:
            assert text_contains.lower() in popup.text.lower(), popup.text
        if nav:
            self.click_nav(".swal2-confirm", timeout)
        else:
            self.click(".swal2-confirm")

    def swal_input(self, value: str) -> None:
        field = self.first_visible(".swal2-popup .swal2-textarea, .swal2-popup .swal2-input")
        field.clear()
        field.send_keys(value)
        self.click_nav(".swal2-confirm")

    # ---- DataTables ---------------------------------------------------------------------
    def dt(self, table_id: str, search: str | None = None) -> list[str]:
        """Isi baris DataTable (server-side) setelah data selesai dimuat."""
        self.el(f"#{table_id} tbody")
        self.wait().until(lambda d: d.execute_script(
            "return window.jQuery && jQuery.fn.dataTable && jQuery.fn.dataTable.isDataTable('#' + arguments[0])", table_id))
        if search is not None:
            self.d.execute_script("jQuery('#' + arguments[0]).DataTable().search(arguments[1]).draw()", table_id, search)
        self.wait_ajax()
        self.wait().until(lambda d: not d.execute_script(
            "var p = document.getElementById(arguments[0] + '_processing'); return p && getComputedStyle(p).display !== 'none'", table_id))
        rows = self.all(f"#{table_id} tbody tr")
        return [r.text for r in rows if "dataTables_empty" not in (r.get_attribute("innerHTML") or "")]

    def dt_total(self, table_id: str) -> int:
        self.dt(table_id)
        return int(self.d.execute_script("return jQuery('#' + arguments[0]).DataTable().page.info().recordsTotal", table_id))

    def dt_row(self, table_id: str, contains: str) -> WebElement:
        """Baris pertama yang memuat teks. Coba pencarian DataTables dulu; jika tidak cocok
        (mis. nominal 'Rp 20.000' tersimpan sebagai angka 20000), pindai semua baris."""
        self.dt(table_id, search=contains)
        for attempt in range(2):
            for row in self.all(f"#{table_id} tbody tr"):
                if contains.lower() in row.text.lower():
                    return row
            if attempt == 0:
                self.d.execute_script("jQuery('#' + arguments[0]).DataTable().search('').page.len(100).draw()", table_id)
                self.dt(table_id)
        raise AssertionError(f"Baris berisi '{contains}' tidak ada di tabel #{table_id}")

    # ---- HTTP lewat sesi browser --------------------------------------------------------
    def fetch(self, url: str) -> dict:
        """GET dengan cookie sesi browser; kembalikan status, content-type, dan ukuran."""
        url = url if url.startswith("http") else BASE_URL + url
        return self.d.execute_async_script("""
            const done = arguments[arguments.length - 1];
            fetch(arguments[0], {credentials: 'same-origin', redirect: 'follow', headers: {'Accept': 'text/html,application/pdf,*/*'}})
              .then(async r => { const b = await r.arrayBuffer();
                  done({status: r.status, type: r.headers.get('content-type') || '', size: b.byteLength, url: r.url}); })
              .catch(e => done({status: 0, type: '', size: 0, error: String(e)}));
        """, url)

    # ---- sesi ---------------------------------------------------------------------------
    def logout(self) -> None:
        if self.user:
            self.go("/dashboard")
            if "/login" not in self.d.current_url:
                self.d.execute_script("""
                    const f = document.querySelector('form[action$="/logout"]');
                    if (f) { f.submit(); }
                """)
                self.wait_url("/")
        self.d.delete_all_cookies()
        self.user = None

    def login(self, email: str, password: str, expect_ok: bool = True) -> None:
        if self.user == email:
            return
        self.logout()
        for attempt in range(3):
            self.go("/login")
            self.fill("#email", email)
            self.fill("#password", password)
            self.click_nav("form[action$='/login'] button[type=submit]")
            # Aplikasi membatasi 20 login/menit per IP (throttle:login). Tunggu lalu coba lagi.
            if "Too Many Requests" in self.d.title or "429" in self.d.title:
                print(f"\n  [batas login per menit tercapai, menunggu 60 detik... ({attempt + 1}/3)]")
                time.sleep(61)
                continue
            break
        if expect_ok:
            self.wait_url("/dashboard")
            self.user = email

    def as_admin(self) -> None:
        self.login(ADMIN_EMAIL, ADMIN_PASSWORD)


def xq(s: str) -> str:
    """Literal string XPath yang aman untuk tanda kutip."""
    if "'" not in s:
        return f"'{s}'"
    if '"' not in s:
        return f'"{s}"'
    return "concat(" + ", \"'\", ".join(f"'{p}'" for p in s.split("'")) + ")"


def read_reset_link(email: str) -> str:
    """Tautan reset kata sandi dari email yang dicatat MAIL_MAILER=log."""
    assert LOG_FILE, "IWKBU_LOG_FILE tidak diset (jalankan lewat run.sh)"
    deadline = time.time() + 10
    while time.time() < deadline:
        if Path(LOG_FILE).exists():
            content = Path(LOG_FILE).read_text(errors="ignore").replace("=\r\n", "").replace("=\n", "").replace("=3D", "=")
            links = re.findall(r"(https?://[^\s\"'<>\]]+/reset-password/[A-Za-z0-9]+\?email=[^\s\"'<>\]]+)", content)
            links = [l for l in links if email.replace("@", "%40") in l or email in l]
            if links:
                return links[-1].replace("&amp;", "&")
        time.sleep(0.5)
    raise AssertionError(f"Email reset untuk {email} tidak ditemukan di {LOG_FILE}")


# --------------------------------------------------------------------------------------------
# Fixture pytest
# --------------------------------------------------------------------------------------------
@pytest.fixture(scope="session")
def driver():
    drv = make_driver()
    yield drv
    drv.quit()


@pytest.fixture(scope="session")
def ui(driver) -> UI:
    return UI(driver)


@pytest.fixture(scope="session")
def state() -> dict:
    """Data yang dibagi antar-tahap tes (id tagihan, kunjungan, akun, dst.)."""
    return {}


@pytest.hookimpl(hookwrapper=True)
def pytest_runtest_makereport(item, call):
    outcome = yield
    rep = outcome.get_result()
    if rep.when == "call" and rep.failed:
        drv = item.funcargs.get("driver") or getattr(item.funcargs.get("ui"), "d", None)
        if drv:
            out = Path(__file__).parent / "hasil" / "gagal"
            out.mkdir(parents=True, exist_ok=True)
            try:
                drv.save_screenshot(str(out / f"{item.name}.png"))
            except Exception:
                pass


# Akun yang dibuat selama tes (semua fiktif). Sandi: PASSWORD, kecuali yang diubah lewat reset sandi.
ACCOUNTS = {
    "petugas": {"name": "Rina Petugas Uji", "email": "rina.petugas@iwkbu.test", "role": "petugas", "branch": "CABANG MALANG"},
    "petugas_sby": {"name": "Bayu Petugas Uji", "email": "bayu.petugas@iwkbu.test", "role": "petugas", "branch": "CABANG SURABAYA"},
    "finance": {"name": "Sari Finance Uji", "email": "sari.finance@iwkbu.test", "role": "finance", "branch": None},
    "pimpinan": {"name": "Hendra Pimpinan Uji", "email": "hendra.pimpinan@iwkbu.test", "role": "pimpinan", "branch": None},
    "admin": {"name": "Adi Admin Uji", "email": "adi.admin@iwkbu.test", "role": "admin", "branch": None},
}
NEW_PASSWORD = "Sandi-Baru-Uji-2026"  # sandi petugas setelah tes reset kata sandi


def login_as(ui: "UI", key: str, state: dict) -> None:
    acc = ACCOUNTS[key]
    ui.login(acc["email"], state.get(f"pw_{key}", PASSWORD))
