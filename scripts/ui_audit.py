#!/usr/bin/env python3
"""
Automated Playwright UI/UX & Screenshot Audit for dginfotech.ai
Usage:
  pip install playwright && playwright install chromium
  python3 scripts/ui_audit.py --base https://dginfotech.ai
"""
import argparse, pathlib
from playwright.sync_api import sync_playwright

PUBLIC_ROUTES = ["/", "/compare", "/revenue-estimator", "/outliers-seo", "/pricing", "/geo-audit"]

def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--base", default="https://dginfotech.ai")
    parser.add_argument("--out", default="ui_audit_shots")
    args = parser.parse_args()

    out_dir = pathlib.Path(args.out)
    out_dir.mkdir(parents=True, exist_ok=True)

    with sync_playwright() as p:
        browser = p.chromium.launch()
        for vp_name, vp in [("desktop", {"width": 1440, "height": 900}), ("mobile", {"width": 390, "height": 844})]:
            page = browser.new_page(viewport=vp)
            for route in PUBLIC_ROUTES:
                url = args.base.rstrip("/") + route
                console_errs = []
                page.on("pageerror", lambda e: console_errs.append(str(e)))
                resp = page.goto(url, wait_until="networkidle", timeout=30000)
                status = resp.status if resp else 0
                overflow = page.evaluate("document.documentElement.scrollWidth > window.innerWidth + 4")
                big_svgs = page.evaluate("""() => {
                  return [...document.querySelectorAll('table svg, .dg-icon-btn svg')].filter(s => {
                    const r = s.getBoundingClientRect();
                    return r.width > 48 || r.height > 48;
                  }).length;
                }""")
                safe_name = (route.strip("/") or "home").replace("/", "_")
                page.screenshot(path=str(out_dir / f"{vp_name}_{safe_name}.png"), full_page=False)
                flag = "OK" if (status == 200 and not overflow and big_svgs == 0 and not console_errs) else "CHECK"
                print(f"[{flag}] {vp_name:7s} {route:22s} HTTP={status} overflow={overflow} big_svgs={big_svgs} js_errs={len(console_errs)}")
        browser.close()

if __name__ == "__main__":
    main()
