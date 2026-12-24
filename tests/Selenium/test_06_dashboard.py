"""Tahap 6: dashboard (KPI, grafik, peringkat), drill-down cabang & perusahaan, filter tanggal & tahun, tampilan HP."""
import re

from conftest import TODAY, VEHICLES, expected_company_total, login_as, rupiah

OVERDUE = [v for v in VEHICLES if v[6] < TODAY]
TOTAL_ESTIMASI = sum(expected_company_total(c) for c in ["PO-T01", "PO-T02", "PO-T03", "PO-T04"])


def _charts_rendered(ui, ids):
    for cid in ids:
        ui.wait().until(lambda d: d.find_elements("css selector", f"#{cid} svg, #{cid} .apexcharts-canvas"),
                        message=f"Grafik #{cid} tidak tergambar")


def test_kpi_dashboard_admin(ui):
    ui.as_admin()
    ui.go("/dashboard")
    ui.wait_text("Estimasi Tunggakan")
    text = ui.text
    assert rupiah(TOTAL_ESTIMASI) in text, f"Estimasi tunggakan seharusnya {rupiah(TOTAL_ESTIMASI)}"
    assert f"dari {len(VEHICLES)} kendaraan" in text
    assert re.search(rf"\b{len(OVERDUE)}\b", text)
    assert "3 perusahaan menunggak" in text
    ui.no_error()


def test_grafik_tergambar(ui):
    ui.go("/dashboard")
    _charts_rendered(ui, ["chart-branches", "chart-trend", "chart-outstanding"])


def test_tautan_kartu_ringkasan(ui):
    for href in ["/master/companies", "/master/vehicles", "/transaction/billings", "/transaction/payments"]:
        ui.go("/dashboard")
        ui.click_nav(f".small-box-footer[href$='{href}']")
        assert ui.path == href
        ui.no_error()


def test_drill_down_cabang_lalu_perusahaan(ui, state):
    ui.go("/dashboard")
    ui.click_nav(ui.first_visible("a[href*='/dashboard/cabang/']"))
    assert "/dashboard/cabang/" in ui.path
    ui.wait_text("CABANG")
    state["dashboard_branch_url"] = ui.d.current_url
    ui.click_nav(ui.first_visible("a[href*='/dashboard/perusahaan/']"))
    assert "/dashboard/perusahaan/" in ui.path
    ui.wait_text("PO UJI SELENIUM")
    ui.no_error()


def test_filter_tanggal_dan_tahun_tren(ui):
    ui.go("/dashboard")
    ui.fill("#start_date", f"{TODAY.year}-01-01")
    ui.fill("#end_date", TODAY.isoformat())
    ui.click_nav("form[action$='/dashboard'] button[type=submit]")
    assert "start_date=" in ui.d.current_url
    ui.no_error()
    ui.click_nav("a.btn[href$='/dashboard']")
    assert "start_date" not in ui.d.current_url
    sel = ui.el("select[name=trend_year]")
    options = [o.get_attribute("value") for o in sel.find_elements("css selector", "option")]
    ui.select(sel, value=options[-1])
    ui.wait().until(lambda d: "trend_year=" in d.current_url)
    ui.wait_ready()
    ui.no_error()


def test_dashboard_tampilan_hp_tidak_meluber(ui):
    ui.d.set_window_size(390, 844)
    try:
        ui.go("/dashboard")
        overflow = ui.d.execute_script("return document.documentElement.scrollWidth - window.innerWidth")
        assert overflow <= 1, f"Halaman melebar {overflow}px di layar HP"
        assert ui.all(".dash-company-list"), "Daftar perusahaan versi HP tidak ada"
    finally:
        ui.d.set_window_size(1440, 1000)


def test_dashboard_peran_lain(ui, state):
    for key in ["pimpinan", "finance", "petugas"]:
        login_as(ui, key, state)
        ui.go("/dashboard")
        ui.no_error()
        assert ui.fetch("/dashboard")["status"] == 200, key
