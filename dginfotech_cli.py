#!/usr/bin/env python3
"""
dginfotech.ai - Terminal Web Intelligence & YouTube Revenue Analyzer CLI
-------------------------------------------------------------------------
A self-contained, zero-dependency Python terminal application that:
1. Ranks the world's top websites by traffic, Domain Authority, and AI growth.
2. Evaluates any custom URL/website in real time (HTTP status, latency, SSL, title)
   to score the "best website" performance metrics.
3. Calculates YouTube channel monthly/yearly AdSense & sponsorship revenue.

Usage:
    python3 dginfotech_cli.py
"""

import ssl
import time
import urllib.request
import urllib.error
import re
from typing import List, Dict

# ANSI Terminal Colors for a sleek dark-mode terminal experience
CYAN = "\033[96m"
INDIGO = "\033[94m"
GREEN = "\033[92m"
YELLOW = "\033[93m"
RED = "\033[91m"
BOLD = "\033[1m"
DIM = "\033[2m"
RESET = "\033[0m"

TOP_WEBSITES: List[Dict] = [
    {"rank": 1, "domain": "google.com", "category": "Search Engines", "visits": "84.2B", "da": 100, "trend": "+2.1%"},
    {"rank": 2, "domain": "youtube.com", "category": "Video & Social", "visits": "34.8B", "da": 100, "trend": "+6.4%"},
    {"rank": 3, "domain": "facebook.com", "category": "Social Media", "visits": "15.9B", "da": 96, "trend": "-1.2%"},
    {"rank": 4, "domain": "instagram.com", "category": "Social Media", "visits": "7.4B", "da": 94, "trend": "+4.8%"},
    {"rank": 5, "domain": "chatgpt.com", "category": "AI & Chatbots", "visits": "5.8B", "da": 93, "trend": "+68.4%"},
    {"rank": 6, "domain": "x.com", "category": "Social Media", "visits": "4.9B", "da": 94, "trend": "+1.5%"},
    {"rank": 7, "domain": "wikipedia.org", "category": "Reference", "visits": "4.5B", "da": 98, "trend": "-3.1%"},
    {"rank": 8, "domain": "reddit.com", "category": "Community", "visits": "3.7B", "da": 95, "trend": "+29.6%"},
    {"rank": 9, "domain": "amazon.com", "category": "E-commerce", "visits": "3.4B", "da": 96, "trend": "+3.9%"},
    {"rank": 10, "domain": "gemini.google.com", "category": "AI & Chatbots", "visits": "1.9B", "da": 94, "trend": "+112.0%"},
]

NICHE_RPM = {
    "1": ("Tech & AI", 14.50, 2.0),
    "2": ("Finance & Investing", 22.80, 2.6),
    "3": ("Education & Coding", 11.20, 1.7),
    "4": ("Entertainment & Vlogs", 5.40, 1.3),
    "5": ("Gaming & Esports", 4.10, 1.1),
}

TIER_MULT = {
    "1": ("Tier 1 (US/UK/CA/AU)", 1.00),
    "2": ("Tier 2 (BR/UAE/SG/JP)", 0.55),
    "3": ("Tier 3 (IN/PH/ID/Global)", 0.24),
}


def print_banner() -> None:
    """Prints the dginfotech.ai ASCII header."""
    print(f"\n{CYAN}{BOLD}======================================================================{RESET}")
    print(f"{CYAN}{BOLD}   dginfotech.ai  |  Global Web Intelligence & Revenue CLI (v4.2){RESET}")
    print(f"{CYAN}{BOLD}======================================================================{RESET}")


def show_top_websites() -> None:
    """Displays a formatted table of the top global websites."""
    print(f"\n{BOLD}{INDIGO}--- TOP 10 WEBSITES IN THE WORLD (Q4 2026 TELEMETRY) ---{RESET}\n")
    header = f"{'RANK':<6} {'DOMAIN':<22} {'CATEGORY':<18} {'MONTHLY VISITS':<16} {'DA':<6} {'YOY TREND'}"
    print(f"{BOLD}{header}{RESET}")
    print("-" * 82)
    for site in TOP_WEBSITES:
        trend_color = GREEN if not site["trend"].startswith("-") else RED
        print(
            f"#{site['rank']:<5} {CYAN}{site['domain']:<22}{RESET} "
            f"{site['category']:<18} {BOLD}{site['visits']:<16}{RESET} "
            f"{site['da']:<6} {trend_color}{site['trend']}{RESET}"
        )
    print()


def audit_best_website() -> None:
    """
    Audits a user-provided domain or compares candidate domains by measuring
    live response latency, HTTPS support, and metadata quality.
    """
    print(f"\n{BOLD}{INDIGO}--- LIVE WEBSITE QUALITY & SPEED AUDITOR ---{RESET}")
    raw_input = input("Enter domain(s) separated by commas (e.g., dginfotech.ai, github.com): ").strip()
    if not raw_input:
        print(f"{YELLOW}No domain entered. Returning to menu.{RESET}")
        return

    domains = [d.strip() for d in raw_input.split(",") if d.strip()]
    results = []

    context = ssl.create_default_context()
    headers = {"User-Agent": "Mozilla/5.0 (compatible; dginfotech.ai-Auditor/4.2)"}

    for domain in domains:
        url = domain if domain.startswith(("http://", "https://")) else f"https://{domain}"
        start_time = time.perf_counter()
        try:
            req = urllib.request.Request(url, headers=headers)
            with urllib.request.urlopen(req, timeout=8, context=context) as resp:
                latency_ms = (time.perf_counter() - start_time) * 1000
                status = resp.getcode()
                html = resp.read(32768).decode("utf-8", errors="ignore")
                title_match = re.search(r"<title[^>]*>(.*?)</title>", html, re.IGNORECASE | re.DOTALL)
                title = title_match.group(1).strip() if title_match else "No <title> tag detected"
                title = re.sub(r"\s+", " ", title)[:55]

                # Calculate dginfotech.ai Quality Score (0-100)
                speed_score = max(0, min(50, int(50 - (latency_ms / 40))))
                https_score = 30 if url.startswith("https://") else 10
                seo_score = 20 if title != "No <title> tag detected" else 5
                total_score = speed_score + https_score + seo_score

                results.append({
                    "domain": domain,
                    "status": f"HTTP {status}",
                    "latency": round(latency_ms, 1),
                    "score": total_score,
                    "title": title,
                })
        except urllib.error.URLError as err:
            results.append({
                "domain": domain,
                "status": f"UNREACHABLE ({err.reason})",
                "latency": 9999.0,
                "score": 0,
                "title": "N/A",
            })
        except Exception as exc:
            results.append({
                "domain": domain,
                "status": f"ERROR ({exc})",
                "latency": 9999.0,
                "score": 0,
                "title": "N/A",
            })

    # Sort by highest quality score
    results.sort(key=lambda x: x["score"], reverse=True)

    print(f"\n{BOLD}{'SCORE':<8} {'DOMAIN':<24} {'STATUS':<16} {'LATENCY':<12} {'PAGE TITLE'}{RESET}")
    print("-" * 92)
    for idx, res in enumerate(results):
        score_color = GREEN if res["score"] >= 75 else (YELLOW if res["score"] >= 45 else RED)
        crown = " [BEST]" if idx == 0 and res["score"] > 0 else ""
        print(
            f"{score_color}{BOLD}{res['score']}/100{RESET}  "
            f"{CYAN}{res['domain']:<24}{RESET} {res['status']:<16} "
            f"{res['latency']} ms{'':<5} {DIM}{res['title']}{RESET}{GREEN}{crown}{RESET}"
        )
    print()


def youtube_revenue_calculator() -> None:
    """Interactive terminal YouTube revenue and sponsorship calculator."""
    print(f"\n{BOLD}{INDIGO}--- YOUTUBE REVENUE & SPONSORSHIP ESTIMATOR ---{RESET}")
    channel = input("Enter YouTube Channel Name (e.g., MKBHD): ").strip() or "CreatorChannel"

    try:
        views_str = input("Enter Monthly Views (e.g., 5000000 for 5M): ").strip().replace(",", "")
        monthly_views = float(views_str)
        if monthly_views < 0:
            raise ValueError
    except ValueError:
        print(f"{RED}Invalid view count. Please enter a positive number.{RESET}")
        return

    print("\nSelect Content Niche:")
    for key, (name, rpm, _) in NICHE_RPM.items():
        print(f"  [{key}] {name} (${rpm:.2f} Base RPM)")
    niche_choice = input("Choice [1-5] (default 1): ").strip() or "1"
    niche_name, base_rpm, sponsor_mult = NICHE_RPM.get(niche_choice, NICHE_RPM["1"])

    print("\nSelect Audience Geo Tier:")
    for key, (tier_name, mult) in TIER_MULT.items():
        print(f"  [{key}] {tier_name} ({mult}x multiplier)")
    tier_choice = input("Choice [1-3] (default 1): ").strip() or "1"
    tier_name, tier_mult = TIER_MULT.get(tier_choice, TIER_MULT["1"])

    effective_rpm = base_rpm * tier_mult
    effective_cpm = effective_rpm / 0.55
    monthly_adsense = (monthly_views / 1000.0) * effective_rpm
    yearly_adsense = monthly_adsense * 12.0
    sponsor_per_video = max(250.0, ((monthly_views * 0.18) / 1000.0) * (11.0 * sponsor_mult * tier_mult))

    print(f"\n{CYAN}{BOLD}>>> REVENUE REPORT FOR @{channel.lstrip('@')} <<<{RESET}")
    print(f"  Niche / Audience      : {niche_name} | {tier_name}")
    print(f"  Monthly Views         : {monthly_views:,.0f}")
    print(f"  Effective Creator RPM : {GREEN}${effective_rpm:,.2f}{RESET} (Gross CPM: ${effective_cpm:,.2f})")
    print(f"  Est. Monthly AdSense  : {GREEN}{BOLD}${monthly_adsense:,.2f}{RESET}")
    print(f"  Est. Yearly AdSense   : {GREEN}{BOLD}${yearly_adsense:,.2f}{RESET}")
    print(f"  Est. Brand Deal/Video : {YELLOW}${sponsor_per_video:,.2f}{RESET}\n")


def main() -> None:
    """Main interactive CLI loop."""
    print_banner()
    while True:
        print(f"{BOLD}Select a dginfotech.ai Module:{RESET}")
        print("  [1] YouTube Revenue & Sponsorship Calculator")
        print("  [2] Top Websites in the World (Global Rankings)")
        print("  [3] Find Best Website (Live Speed & SEO Audit)")
        print("  [4] Exit")
        choice = input(f"\n{CYAN}dginfotech.ai > {RESET}").strip()

        if choice == "1":
            youtube_revenue_calculator()
        elif choice == "2":
            show_top_websites()
        elif choice == "3":
            audit_best_website()
        elif choice == "4":
            print(f"\n{CYAN}Thank you for using dginfotech.ai CLI. Goodbye!{RESET}\n")
            break
        else:
            print(f"{YELLOW}Invalid option. Please choose 1, 2, 3, or 4.{RESET}\n")


if __name__ == "__main__":
    main()
