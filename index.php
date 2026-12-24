<?php
// index.php — Focused, Tight, Fluid SaaS Homepage (Zero Clutter, Clear Single CTA)
require_once __DIR__ . '/header.php';
$initialQuery = trim((string)($_GET['q'] ?? ''));
?>

<style>
  /* Tight, Fluid Layout — adapts cleanly to every screen without huge empty gaps */
  .dg-home-wrap {
    width: min(100%, 78rem);
    margin-inline: auto;
    padding-block: clamp(0.75rem, 2vw, 1.5rem) clamp(1.25rem, 3vw, 2.25rem);
    padding-inline: clamp(0.75rem, 2.5vw, 1.5rem);
    display: flex;
    flex-direction: column;
    gap: clamp(1rem, 2vw, 1.5rem);
  }
  .dg-hero-focus {
    text-align: center;
    padding-block: clamp(1.25rem, 3.5vw, 2.75rem) clamp(1rem, 2.5vw, 2rem);
    padding-inline: clamp(1rem, 3vw, 2rem);
    border-radius: clamp(1rem, 2vw, 1.5rem);
    background: var(--dg-surface);
    border: 1px solid var(--dg-border);
    box-shadow: 0 0.75rem 2rem -1.25rem rgba(15, 23, 42, 0.16);
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: clamp(0.65rem, 1.4vw, 0.95rem);
  }
  .dg-hero-h1 {
    font-size: clamp(1.75rem, 3.8vw, 2.9rem);
    line-height: 1.12;
    letter-spacing: -0.03em;
    font-weight: 900;
    margin: 0;
    color: var(--dg-text);
    max-width: 22ch;
  }
  .dg-hero-sub {
    font-size: clamp(0.88rem, 1.3vw, 1rem);
    line-height: 1.5;
    color: var(--dg-text-muted);
    margin: 0;
    max-width: 52ch;
  }
  .dg-cmd-shell {
    width: min(100%, 44rem);
    margin-top: clamp(0.25rem, 1vw, 0.5rem);
    background: var(--dg-surface-2);
    border: 1px solid var(--dg-border);
    border-radius: 1rem;
    padding: clamp(0.45rem, 1vw, 0.6rem);
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
  }
  .dg-cmd-tabs {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 0.35rem;
  }
  .dg-cmd-form {
    display: flex;
    flex-wrap: wrap;
    gap: 0.45rem;
    margin: 0;
  }
  .dg-cmd-input {
    flex: 1 1 14rem;
    min-width: 0;
    padding: 0.72em 0.95em;
    font-size: clamp(0.85rem, 1.15vw, 0.95rem);
    border-radius: 0.75rem;
  }
  .dg-cmd-btn {
    flex: 0 1 auto;
    padding: 0.72em 1.35em;
    border-radius: 0.75rem;
    font-size: clamp(0.85rem, 1.15vw, 0.92rem);
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.35rem;
  }
  .dg-aff-strip {
    border-radius: 1.15rem;
    background: linear-gradient(135deg, rgba(79,70,229,0.08) 0%, rgba(16,185,129,0.05) 100%), var(--dg-surface);
    border: 1px solid rgba(99,102,241,0.22);
    padding: clamp(1rem, 2vw, 1.35rem) clamp(1.1rem, 2.4vw, 1.6rem);
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: clamp(0.75rem, 1.8vw, 1.25rem);
  }
  .dg-chan-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 12.5rem), 1fr));
    gap: clamp(0.6rem, 1.2vw, 0.85rem);
  }
  .dg-chan-card {
    text-align: left;
    background: var(--dg-surface);
    border: 1px solid var(--dg-border);
    border-radius: 0.9rem;
    padding: clamp(0.75rem, 1.4vw, 0.95rem);
    cursor: pointer;
    transition: transform 0.15s ease, border-color 0.15s ease;
    display: flex;
    align-items: center;
    gap: 0.7rem;
    min-width: 0;
  }
  .dg-chan-card:hover {
    transform: translateY(-0.1rem);
    border-color: rgba(99,102,241,0.5);
  }
  .dg-chan-avatar {
    width: 2.1rem;
    height: 2.1rem;
    border-radius: 0.6rem;
    background: linear-gradient(135deg, #4f46e5, #7c3aed);
    color: #fff;
    font-size: 0.72rem;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }

  /* v2.2.165: 2-Column Hero + Dynamic Geo-Matched Creator Collage */
  .dg-hero-split {
    display: grid;
    grid-template-columns: minmax(0, 1.05fr) minmax(0, 0.95fr);
    align-items: center;
    gap: clamp(1.25rem, 3vw, 2.5rem);
    text-align: left;
  }
  .dg-hero-split .dg-hero-left {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: clamp(0.65rem, 1.4vw, 0.95rem);
  }
  .dg-hero-split .dg-cmd-tabs { justify-content: flex-start; }
  .dg-hero-collage {
    position: relative;
    min-height: clamp(19rem, 30vw, 25rem);
    width: 100%;
    border-radius: 1.25rem;
    background-image:
      linear-gradient(to right, rgba(148, 163, 184, 0.14) 1px, transparent 1px),
      linear-gradient(to bottom, rgba(148, 163, 184, 0.14) 1px, transparent 1px);
    background-size: 3rem 3rem;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .dg-hc-center-badge {
    position: absolute;
    z-index: 30;
    width: clamp(3.4rem, 4.6vw, 4.4rem);
    height: clamp(3.4rem, 4.6vw, 4.4rem);
    border-radius: 999rem;
    background: linear-gradient(135deg, #4f46e5, #7c3aed);
    color: #fff;
    font-weight: 900;
    font-size: clamp(1.05rem, 1.4vw, 1.35rem);
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 12px 28px -6px rgba(79, 70, 229, 0.55);
    border: 3px solid var(--dg-surface, #fff);
  }
  .dg-hc-cards {
    position: relative;
    width: 100%;
    height: 100%;
    min-height: clamp(19rem, 30vw, 25rem);
  }
  .dg-hc-card {
    position: absolute;
    width: clamp(7rem, 31%, 10.75rem);
    text-decoration: none;
    transition: transform 0.2s ease;
  }
  .dg-hc-card:hover { transform: translateY(-0.25rem) scale(1.04); z-index: 40; }
  .dg-hc-thumb {
    width: 100%;
    aspect-ratio: 4 / 3;
    object-fit: cover;
    border-radius: 0.85rem;
    display: block;
    box-shadow: 0 12px 24px -10px rgba(15, 23, 42, 0.35);
    border: 2px solid var(--dg-surface, #fff);
  }
  .dg-hc-pill {
    position: relative;
    margin: -1.1rem 0 0 -0.45rem;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.3rem 0.6rem 0.3rem 0.35rem;
    border-radius: 0.65rem;
    background: var(--dg-surface, #ffffff);
    border: 1px solid var(--dg-border, #e2e8f0);
    box-shadow: 0 8px 18px -6px rgba(15, 23, 42, 0.2);
    max-width: 11.5rem;
  }
  .dg-hc-avatar {
    width: 1.6rem;
    height: 1.6rem;
    border-radius: 999rem;
    object-fit: cover;
    flex-shrink: 0;
  }
  .dg-hc-handle {
    font-size: 0.7rem;
    font-weight: 800;
    color: var(--dg-text, #0f172a);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .dg-hc-subs {
    font-size: 0.62rem;
    color: var(--dg-text-muted, #64748b);
    white-space: nowrap;
  }
  .dg-hc-pos-0 { top: 7%;    left: 10%;  z-index: 12; }
  .dg-hc-pos-1 { top: 3%;    right: 5%;  z-index: 11; }
  .dg-hc-pos-2 { bottom: 16%; left: 2%;  z-index: 13; }
  .dg-hc-pos-3 { bottom: 3%; left: 33%;  z-index: 14; }
  .dg-hc-pos-4 { bottom: 14%; right: 3%; z-index: 12; }
  @media (max-width: 900px) {
    .dg-hero-split { grid-template-columns: 1fr; text-align: center; }
    .dg-hero-split .dg-hero-left { align-items: center; }
    .dg-hero-split .dg-cmd-tabs { justify-content: center; }
  }


  /* v2.2.167: Executive SaaS Mode-Aware Hero Collage */
  .dg-hc-mini-geo {
    width: 100%;
    padding: 0.7rem 0.75rem;
    border-radius: 0.9rem;
    background: var(--dg-surface, #ffffff);
    border: 1px solid var(--dg-border, #e2e8f0);
    box-shadow: 0 12px 26px -12px rgba(15, 23, 42, 0.22);
    display: flex;
    flex-direction: column;
    gap: 0.45rem;
  }
  .dg-hc-score-ring {
    width: 2.3rem;
    height: 2.3rem;
    border-radius: 999rem;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.78rem;
    font-weight: 900;
    color: #059669;
    background: rgba(16, 185, 129, 0.12);
    border: 2px solid #10b981;
    flex-shrink: 0;
  }
  .dg-hc-tag-row {
    display: flex;
    flex-wrap: wrap;
    gap: 0.25rem;
  }
  .dg-hc-tag {
    font-size: 0.6rem;
    font-weight: 700;
    padding: 0.15rem 0.42rem;
    border-radius: 999rem;
    background: rgba(79, 70, 229, 0.09);
    color: #4f46e5;
  }
  .dg-hc-mini-ig {
    width: 100%;
    padding: 0.75rem;
    border-radius: 0.95rem;
    background: var(--dg-surface, #ffffff);
    border: 1px solid var(--dg-border, #e2e8f0);
    box-shadow: 0 14px 28px -12px rgba(219, 39, 119, 0.22);
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
  }
  .dg-hc-ig-ring {
    width: 2.4rem;
    height: 2.4rem;
    border-radius: 999rem;
    padding: 2px;
    background: linear-gradient(135deg, #f59e0b, #db2777, #7c3aed);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }
  .dg-hc-ig-inner {
    width: 100%;
    height: 100%;
    border-radius: 999rem;
    background: var(--dg-surface, #fff);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.7rem;
    font-weight: 900;
    color: #db2777;
    overflow: hidden;
  }
  .dg-hc-er-pill {
    display: inline-flex;
    align-items: center;
    padding: 0.16rem 0.45rem;
    border-radius: 999rem;
    background: rgba(219, 39, 119, 0.1);
    color: #db2777;
    font-size: 0.62rem;
    font-weight: 800;
    width: fit-content;
  }


  /* v2.2.175: 5-Petal Overlapping Venn Cluster for YouTube / Instagram / GEO Audit */
  .dg-hero-collage {
    position: relative;
    min-height: clamp(21rem, 32vw, 26.5rem);
    width: 100%;
    border-radius: 1.5rem;
    background: radial-gradient(circle at 50% 50%, rgba(99, 102, 241, 0.08) 0%, transparent 70%);
    overflow: visible;
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .dg-hc-cards {
    position: relative;
    width: min(100%, 25.5rem);
    aspect-ratio: 1 / 1;
    height: auto;
    min-height: 0;
  }
  .dg-hc-center-badge {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    z-index: 35;
    width: clamp(3.5rem, 5vw, 4.5rem);
    height: clamp(3.5rem, 5vw, 4.5rem);
    border-radius: 999rem;
    background: linear-gradient(135deg, #dc2626, #e11d48);
    color: #fff;
    font-weight: 900;
    font-size: clamp(1rem, 1.3vw, 1.25rem);
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 10px 28px -6px rgba(15, 23, 42, 0.45);
    border: 4px solid var(--dg-surface, #fff);
  }
  .dg-venn-node {
    position: absolute;
    width: 44%;
    aspect-ratio: 1 / 1;
    border-radius: 999rem;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 0.65rem;
    text-decoration: none;
    color: #0f172a;
    border: 3px solid rgba(255, 255, 255, 0.92);
    box-shadow: 0 12px 26px -14px rgba(15, 23, 42, 0.28);
    transition: transform 0.22s ease, z-index 0.05s, box-shadow 0.22s ease;
    mix-blend-mode: multiply;
  }
  .dark .dg-venn-node,
  [data-theme="dark"] .dg-venn-node {
    mix-blend-mode: normal;
    color: #f8fafc;
    border-color: rgba(15, 23, 42, 0.75);
  }
  .dg-venn-node:hover {
    transform: translate(-50%, -50%) scale(1.09) !important;
    z-index: 45;
    mix-blend-mode: normal;
    box-shadow: 0 18px 34px -10px rgba(15, 23, 42, 0.35);
  }
  /* 5 symmetrical petal positions around (50%, 50%) */
  .dg-venn-0 { top: 24%; left: 50%; transform: translate(-50%, -50%); background: rgba(132, 204, 22, 0.42);  z-index: 12; }
  .dg-venn-1 { top: 41%; left: 75%; transform: translate(-50%, -50%); background: rgba(244, 63, 94, 0.38);  z-index: 13; }
  .dg-venn-2 { top: 72%; left: 65%; transform: translate(-50%, -50%); background: rgba(250, 204, 21, 0.46); z-index: 14; }
  .dg-venn-3 { top: 72%; left: 35%; transform: translate(-50%, -50%); background: rgba(99, 102, 241, 0.34); z-index: 11; }
  .dg-venn-4 { top: 41%; left: 25%; transform: translate(-50%, -50%); background: rgba(56, 189, 248, 0.42); z-index: 10; }

  .dg-venn-avatar {
    width: clamp(2.1rem, 3.6vw, 2.85rem);
    height: clamp(2.1rem, 3.6vw, 2.85rem);
    border-radius: 999rem;
    object-fit: cover;
    border: 2px solid #fff;
    box-shadow: 0 4px 10px rgba(15, 23, 42, 0.16);
    margin-bottom: 0.3rem;
    flex-shrink: 0;
  }
  .dg-venn-avatar-fallback {
    display: flex;
    align-items: center;
    justify-content: center;
    background: #0f172a;
    color: #fff;
    font-size: 0.72rem;
    font-weight: 800;
  }
  .dg-venn-handle {
    font-size: clamp(0.62rem, 0.85vw, 0.76rem);
    font-weight: 800;
    line-height: 1.15;
    max-width: 92%;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .dg-venn-meta {
    font-size: clamp(0.55rem, 0.72vw, 0.65rem);
    font-weight: 600;
    opacity: 0.88;
    line-height: 1.15;
    margin-top: 0.1rem;
    max-width: 92%;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }


  /* v2.2.178: Precision SaaS Theme (Clean Obsidian / Crisp Slate — Light & Dark) */
  .dg-hero-focus {
    position: relative;
    overflow: hidden;
    border-radius: 1.5rem;
    background:
      radial-gradient(600px circle at 82% 50%, rgba(99, 102, 241, 0.08) 0%, transparent 70%),
      radial-gradient(500px circle at 12% 0%, rgba(14, 165, 233, 0.06) 0%, transparent 65%),
      #ffffff;
    border: 1px solid #e2e8f0;
    box-shadow:
      0 1px 2px rgba(15, 23, 42, 0.04),
      0 18px 40px -24px rgba(15, 23, 42, 0.14);
  }
  .dg-hero-focus::before {
    content: "";
    position: absolute;
    inset: 0;
    background-image: radial-gradient(rgba(15, 23, 42, 0.09) 1px, transparent 1px);
    background-size: 24px 24px;
    mask-image: radial-gradient(ellipse at 75% 50%, rgba(0,0,0,0.5) 0%, transparent 75%);
    -webkit-mask-image: radial-gradient(ellipse at 75% 50%, rgba(0,0,0,0.5) 0%, transparent 75%);
    pointer-events: none;
    z-index: 0;
  }
  .dg-hero-focus > * { position: relative; z-index: 1; }
  .dg-hero-focus .dg-hero-h1 { color: #0f172a; text-shadow: none; letter-spacing: -0.035em; }
  .dg-hero-focus .dg-grad-text {
    background: linear-gradient(90deg, #4f46e5 0%, #2563eb 55%, #0ea5e9 100%);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
  }
  .dg-hero-focus .dg-hero-sub { color: #475569; }

  /* Command Shell — Clean Recessed Bar */
  .dg-cmd-shell {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 1rem;
    box-shadow:
      0 1px 2px rgba(15, 23, 42, 0.04) inset,
      0 10px 24px -18px rgba(15, 23, 42, 0.18);
  }
  .dg-cmd-input {
    background: #ffffff !important;
    color: #0f172a !important;
    border: 1px solid #cbd5e1 !important;
    border-radius: 0.75rem !important;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
  }
  .dg-cmd-input:focus {
    outline: none !important;
    border-color: #4f46e5 !important;
    box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.14) !important;
  }
  .dg-mode-tab {
    background: transparent;
    color: #475569;
    border: 1px solid transparent;
    border-radius: 999rem;
    font-weight: 700;
    transition: all 0.15s ease;
  }
  .dg-mode-tab:hover { background: #e2e8f0; color: #0f172a; }
  .dg-mode-tab.is-active-yt  { background: #dc2626 !important; color: #ffffff !important; box-shadow: 0 4px 12px -4px rgba(220, 38, 38, 0.5); }
  .dg-mode-tab.is-active-ig  { background: linear-gradient(135deg,#db2777,#f59e0b) !important; color: #ffffff !important; box-shadow: 0 4px 12px -4px rgba(219, 39, 119, 0.45); }
  .dg-mode-tab.is-active-geo { background: #4f46e5 !important; color: #ffffff !important; box-shadow: 0 4px 12px -4px rgba(79, 70, 229, 0.5); }

  /* Float the 5-petal Venn cluster directly on the hero canvas (no boxy card) */
  .dg-hero-collage {
    background: transparent;
    border: none;
    box-shadow: none;
    padding: 0;
  }

  /* Dark Mode — Carbon Obsidian + Subtle Top Indigo Light */
  .dark .dg-hero-focus,
  [data-theme="dark"] .dg-hero-focus {
    background:
      radial-gradient(650px circle at 80% 48%, rgba(99, 102, 241, 0.16) 0%, transparent 68%),
      radial-gradient(500px circle at 10% 0%, rgba(14, 165, 233, 0.10) 0%, transparent 60%),
      linear-gradient(180deg, #0f172a 0%, #0b0f19 100%);
    border-color: rgba(255, 255, 255, 0.08);
    box-shadow:
      0 24px 55px -28px rgba(0, 0, 0, 0.85),
      0 1px 0 0 rgba(255, 255, 255, 0.06) inset;
  }
  .dark .dg-hero-focus::before,
  [data-theme="dark"] .dg-hero-focus::before {
    background-image: radial-gradient(rgba(255, 255, 255, 0.10) 1px, transparent 1px);
  }
  .dark .dg-hero-focus .dg-hero-h1,
  [data-theme="dark"] .dg-hero-focus .dg-hero-h1 { color: #f8fafc; }
  .dark .dg-hero-focus .dg-grad-text,
  [data-theme="dark"] .dg-hero-focus .dg-grad-text {
    background: linear-gradient(90deg, #818cf8 0%, #38bdf8 100%);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
  }
  .dark .dg-hero-focus .dg-hero-sub,
  [data-theme="dark"] .dg-hero-focus .dg-hero-sub { color: #94a3b8; }

  .dark .dg-cmd-shell,
  [data-theme="dark"] .dg-cmd-shell {
    background: rgba(2, 6, 23, 0.55);
    border-color: rgba(255, 255, 255, 0.09);
  }
  .dark .dg-cmd-input,
  [data-theme="dark"] .dg-cmd-input {
    background: #0f172a !important;
    color: #f8fafc !important;
    border-color: rgba(148, 163, 184, 0.22) !important;
  }
  .dark .dg-mode-tab,
  [data-theme="dark"] .dg-mode-tab { color: #94a3b8; }
  .dark .dg-mode-tab:hover,
  [data-theme="dark"] .dg-mode-tab:hover { background: rgba(255, 255, 255, 0.08); color: #f8fafc; }
  .dark .dg-hero-collage,
  [data-theme="dark"] .dg-hero-collage {
    background: transparent;
    border: none;
    box-shadow: none;
  }

  /* v2.2.179: Clean, Cohesive Affiliate Strip & Channel Cards (Light & Dark) */
  .dg-aff-strip {
    border-radius: 1.15rem;
    background: linear-gradient(135deg, #f8fafc 0%, #eef2ff 100%);
    border: 1px solid #c7d2fe;
    box-shadow: 0 4px 14px -8px rgba(79, 70, 229, 0.16);
    padding: clamp(1.1rem, 2.2vw, 1.5rem) clamp(1.2rem, 2.6vw, 1.75rem);
  }
  .dg-aff-strip h2 {
    color: #0f172a !important;
    opacity: 1 !important;
    visibility: visible !important;
  }
  .dg-aff-strip p { color: #475569 !important; }
  .dg-aff-strip span { color: #4f46e5 !important; }
  .dg-aff-strip a.dg-glow-btn {
    background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%) !important;
    color: #ffffff !important;
    border-radius: 0.75rem !important;
    font-weight: 700 !important;
    box-shadow: 0 6px 16px -6px rgba(79, 70, 229, 0.45) !important;
  }
  .dark .dg-aff-strip,
  [data-theme="dark"] .dg-aff-strip {
    background: linear-gradient(135deg, #111827 0%, #1e1b4b 100%);
    border-color: rgba(129, 140, 248, 0.28);
    box-shadow: 0 10px 28px -16px rgba(0, 0, 0, 0.6);
  }
  .dark .dg-aff-strip h2,
  [data-theme="dark"] .dg-aff-strip h2 { color: #f8fafc !important; }
  .dark .dg-aff-strip p,
  [data-theme="dark"] .dg-aff-strip p { color: #cbd5e1 !important; }
  .dark .dg-aff-strip span,
  [data-theme="dark"] .dg-aff-strip span { color: #a5b4fc !important; }

  /* Popular Channel Cards — Clean, Crisp Elevation */
  .dg-chan-card {
    border-radius: 0.95rem;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    transition: transform 0.16s ease, border-color 0.16s ease, box-shadow 0.16s ease, background 0.16s ease;
  }
  .dg-chan-card:hover {
    transform: translateY(-2px);
    background: #f8fafc;
    border-color: #818cf8;
    box-shadow: 0 10px 22px -14px rgba(79, 70, 229, 0.30);
  }
  .dark .dg-chan-card,
  [data-theme="dark"] .dg-chan-card {
    background: #111827;
    border-color: rgba(255, 255, 255, 0.09);
    box-shadow: none;
  }
  .dark .dg-chan-card:hover,
  [data-theme="dark"] .dg-chan-card:hover {
    background: #1e293b;
    border-color: rgba(129, 140, 248, 0.55);
    box-shadow: 0 10px 24px -14px rgba(99, 102, 241, 0.35);
  }


  /* v2.2.180: Split DG Affiliate Manager + Animated 3-Step Concept Graphic */
  .dg-aff-split {
    display: grid;
    grid-template-columns: minmax(0, 0.95fr) minmax(0, 1.05fr);
    align-items: center;
    gap: clamp(1.25rem, 3vw, 2.25rem);
    border-radius: 1.25rem;
    padding: clamp(1.25rem, 2.5vw, 1.85rem) clamp(1.25rem, 2.8vw, 2rem);
    background: linear-gradient(135deg, #f8fafc 0%, #eef2ff 100%);
    border: 1px solid #c7d2fe;
    box-shadow: 0 6px 22px -12px rgba(79, 70, 229, 0.18);
  }
  .dark .dg-aff-split,
  [data-theme="dark"] .dg-aff-split {
    background: linear-gradient(135deg, #111827 0%, #1e1b4b 100%);
    border-color: rgba(129, 140, 248, 0.28);
    box-shadow: 0 12px 30px -16px rgba(0, 0, 0, 0.65);
  }
  .dg-aff-left {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 0.65rem;
    min-width: 0;
  }
  .dg-aff-badge {
    font-size: 0.68rem;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: #4f46e5;
    background: rgba(79, 70, 229, 0.10);
    padding: 0.28rem 0.65rem;
    border-radius: 999rem;
  }
  .dark .dg-aff-badge,
  [data-theme="dark"] .dg-aff-badge {
    color: #a5b4fc;
    background: rgba(129, 140, 248, 0.16);
  }
  .dg-aff-title {
    font-size: clamp(1.3rem, 2.2vw, 1.75rem);
    font-weight: 900;
    letter-spacing: -0.025em;
    margin: 0;
    color: #0f172a;
    line-height: 1.15;
  }
  .dark .dg-aff-title,
  [data-theme="dark"] .dg-aff-title { color: #f8fafc; }
  .dg-aff-desc {
    font-size: clamp(0.84rem, 1.1vw, 0.94rem);
    margin: 0;
    color: #475569;
    line-height: 1.5;
    max-width: 44ch;
  }
  .dark .dg-aff-desc,
  [data-theme="dark"] .dg-aff-desc { color: #cbd5e1; }
  .dg-aff-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
    margin-block: 0.15rem 0.35rem;
  }
  .dg-aff-pill {
    font-size: 0.7rem;
    font-weight: 700;
    color: #334155;
    background: rgba(255, 255, 255, 0.85);
    border: 1px solid #cbd5e1;
    padding: 0.24rem 0.6rem;
    border-radius: 999rem;
  }
  .dark .dg-aff-pill,
  [data-theme="dark"] .dg-aff-pill {
    color: #e2e8f0;
    background: rgba(15, 23, 42, 0.65);
    border-color: rgba(148, 163, 184, 0.25);
  }
  .dg-aff-cta {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.68em 1.35em;
    border-radius: 0.75rem;
    font-size: 0.86rem;
    font-weight: 700;
    text-decoration: none;
    background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
    color: #ffffff !important;
    box-shadow: 0 8px 18px -6px rgba(79, 70, 229, 0.48);
    transition: transform 0.15s ease, box-shadow 0.15s ease;
  }
  .dg-aff-cta:hover {
    transform: translateY(-1px);
    box-shadow: 0 12px 24px -6px rgba(79, 70, 229, 0.55);
  }

  /* Animated Right-Side Flow Graphic */
  .dg-aff-flow {
    display: flex;
    flex-direction: column;
    gap: 0.35rem;
    position: relative;
    padding: 0.9rem;
    border-radius: 1rem;
    background: rgba(255, 255, 255, 0.88);
    border: 1px solid rgba(99, 102, 241, 0.20);
    box-shadow: 0 14px 32px -18px rgba(15, 23, 42, 0.18);
  }
  .dark .dg-aff-flow,
  [data-theme="dark"] .dg-aff-flow {
    background: rgba(15, 23, 42, 0.80);
    border-color: rgba(129, 140, 248, 0.22);
    box-shadow: 0 16px 34px -18px rgba(0, 0, 0, 0.65);
  }
  .dg-af-step {
    display: flex;
    align-items: center;
    gap: 0.7rem;
    padding: 0.62rem 0.78rem;
    border-radius: 0.8rem;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    position: relative;
    overflow: hidden;
    animation: dgStepHighlight 6s infinite;
  }
  .dg-af-step-1 { animation-delay: 0s; }
  .dg-af-step-2 { animation-delay: 2s; }
  .dg-af-step-3 { animation-delay: 4s; }
  .dark .dg-af-step,
  [data-theme="dark"] .dg-af-step {
    background: #1e293b;
    border-color: rgba(148, 163, 184, 0.18);
  }
  @keyframes dgStepHighlight {
    0%, 28%, 100% { border-color: #e2e8f0; box-shadow: none; transform: scale(1); }
    8%, 22% { border-color: #6366f1; box-shadow: 0 6px 18px -8px rgba(79, 70, 229, 0.35); transform: scale(1.015); }
  }
  .dg-af-icon {
    width: 2.2rem;
    height: 2.2rem;
    border-radius: 0.65rem;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    color: #fff;
    font-weight: 900;
    font-size: 0.78rem;
  }
  .dg-af-icon-yt   { background: linear-gradient(135deg, #dc2626, #e11d48); }
  .dg-af-icon-link { background: linear-gradient(135deg, #4f46e5, #7c3aed); }
  .dg-af-icon-copy { background: linear-gradient(135deg, #059669, #10b981); }

  .dg-af-body { flex: 1 1 auto; min-width: 0; }
  .dg-af-heading {
    font-size: 0.78rem;
    font-weight: 800;
    color: #0f172a;
    display: flex;
    align-items: center;
    gap: 0.4rem;
  }
  .dark .dg-af-heading,
  [data-theme="dark"] .dg-af-heading { color: #f8fafc; }
  .dg-af-sub {
    font-size: 0.68rem;
    color: #64748b;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .dark .dg-af-sub,
  [data-theme="dark"] .dg-af-sub { color: #94a3b8; }

  .dg-af-tag {
    font-size: 0.62rem;
    font-weight: 800;
    padding: 0.16rem 0.48rem;
    border-radius: 999rem;
    flex-shrink: 0;
    white-space: nowrap;
  }
  .dg-af-tag-ai   { background: rgba(79, 70, 229, 0.12); color: #4f46e5; }
  .dg-af-tag-safe { background: rgba(16, 185, 129, 0.14); color: #059669; }
  .dg-af-tag-live { background: rgba(245, 158, 11, 0.16); color: #b45309; }
  .dark .dg-af-tag-ai,
  [data-theme="dark"] .dg-af-tag-ai { color: #a5b4fc; background: rgba(129, 140, 248, 0.2); }
  .dark .dg-af-tag-safe,
  [data-theme="dark"] .dg-af-tag-safe { color: #6ee7b7; background: rgba(16, 185, 129, 0.2); }
  .dark .dg-af-tag-live,
  [data-theme="dark"] .dg-af-tag-live { color: #fcd34d; background: rgba(245, 158, 11, 0.2); }

  /* Animated Vertical Connector Line + Flowing Pulse Dot */
  .dg-af-connector {
    width: 2px;
    height: 14px;
    margin-left: 1.85rem;
    background: linear-gradient(180deg, rgba(99, 102, 241, 0.25), rgba(99, 102, 241, 0.75));
    position: relative;
    overflow: hidden;
    border-radius: 999rem;
  }
  .dg-af-connector::after {
    content: "";
    position: absolute;
    left: 0;
    top: -100%;
    width: 100%;
    height: 100%;
    background: #6366f1;
    animation: dgFlowDown 1.6s linear infinite;
  }
  @keyframes dgFlowDown {
    0% { top: -100%; }
    100% { top: 100%; }
  }
  .dg-af-pulse-dot {
    width: 7px;
    height: 7px;
    border-radius: 999rem;
    background: #10b981;
    display: inline-block;
    animation: dgPulse 1.5s ease-in-out infinite;
  }
  @keyframes dgPulse {
    0%, 100% { transform: scale(0.9); opacity: 0.7; }
    50% { transform: scale(1.3); opacity: 1; }
  }

  @media (max-width: 860px) {
    .dg-aff-split { grid-template-columns: 1fr; }
    .dg-aff-left { align-items: center; text-align: center; }
    .dg-aff-pills { justify-content: center; }
  }


  /* v2.2.183: Falling Dollar Currency Notes Inside Affiliate Manager Card */
  .dg-aff-split {
    position: relative;
    overflow: hidden;
  }
  .dg-aff-split > *:not(.dg-dollar-rain) {
    position: relative;
    z-index: 2;
  }
  .dg-dollar-rain {
    position: absolute;
    inset: 0;
    overflow: hidden;
    pointer-events: none;
    z-index: 1;
  }
  .dg-bill {
    position: absolute;
    top: -64px;
    width: 68px;
    height: 32px;
    border-radius: 4px;
    background:
      radial-gradient(circle at 50% 50%, rgba(22, 163, 74, 0.28) 0%, rgba(22, 163, 74, 0.14) 55%, rgba(21, 128, 61, 0.22) 100%),
      linear-gradient(135deg, #dcfce7 0%, #bbf7d0 50%, #86efac 100%);
    border: 1.5px solid #16a34a;
    box-shadow:
      0 0 0 2px rgba(255, 255, 255, 0.55) inset,
      0 4px 10px -4px rgba(21, 128, 61, 0.35);
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 5px;
    font-family: ui-serif, Georgia, serif;
    font-weight: 900;
    color: #14532d;
    opacity: 0.42;
    user-select: none;
    animation: dgBillFall linear infinite;
    will-change: transform, opacity;
  }
  .dg-bill::before {
    content: "";
    position: absolute;
    left: 50%;
    top: 50%;
    width: 18px;
    height: 18px;
    border-radius: 999rem;
    transform: translate(-50%, -50%);
    border: 1px solid rgba(20, 83, 45, 0.45);
    background: rgba(255, 255, 255, 0.38);
  }
  .dg-bill-c {
    position: relative;
    z-index: 1;
    font-size: 0.72rem;
    line-height: 1;
    font-weight: 900;
  }
  .dg-bill-s {
    position: relative;
    z-index: 1;
    font-size: 0.52rem;
    opacity: 0.85;
    line-height: 1;
  }
  .dark .dg-bill,
  [data-theme="dark"] .dg-bill {
    background: linear-gradient(135deg, #14532d 0%, #166534 55%, #15803d 100%);
    border-color: #4ade80;
    color: #dcfce7;
    box-shadow:
      0 0 0 2px rgba(74, 222, 128, 0.25) inset,
      0 6px 14px -4px rgba(0, 0, 0, 0.45);
    opacity: 0.36;
  }
  .dark .dg-bill::before,
  [data-theme="dark"] .dg-bill::before {
    border-color: rgba(187, 247, 208, 0.45);
    background: rgba(255, 255, 255, 0.12);
  }
  @keyframes dgBillFall {
    0% {
      transform: translateY(-40px) translateX(0px) rotate(-18deg) scale(0.9);
      opacity: 0;
    }
    12% { opacity: 0.42; }
    50% {
      transform: translateY(150px) translateX(14px) rotate(12deg) scale(1);
      opacity: 0.40;
    }
    88% { opacity: 0.36; }
    100% {
      transform: translateY(350px) translateX(-10px) rotate(28deg) scale(0.95);
      opacity: 0;
    }
  }

</style>

<section class="dg-home-wrap">
  <!-- SINGLE, FOCUSED HERO -->
  <div class="dg-hero-focus dg-hero-split dg-fade-up">
    <div class="dg-hero-left">
    <h1 class="dg-hero-h1">
      Audit Any Website or Channel <span class="dg-grad-text">in 60 Seconds.</span>
    </h1>
    <p class="dg-hero-sub">
      Choose a tool below, paste your domain or channel handle, and get an instant live audit.
    </p>

    <div class="dg-cmd-shell">
      <div class="dg-cmd-tabs" role="tablist" aria-label="Select Audit Mode">
        <button type="button" id="cmd-tab-yt"  class="dg-mode-tab is-active-yt" role="tab" aria-selected="true">&#9654; YouTube</button>
        <button type="button" id="cmd-tab-ig"  class="dg-mode-tab" role="tab" aria-selected="false">&#9678; Instagram</button>
        <button type="button" id="cmd-tab-geo" class="dg-mode-tab" role="tab" aria-selected="false">&#127760; GEO Audit</button>
      </div>

      <form id="yt-search-form" method="GET" class="dg-cmd-form">
        <input
          type="text"
          id="yt-query-input"
          name="q"
          value="<?= htmlspecialchars($initialQuery, ENT_QUOTES, 'UTF-8') ?>"
          placeholder="e.g. @dgbhaktideep, @MrBeast, or YouTube channel URL"
          class="dg-cmd-input"
          required
        >
        <button type="submit" id="yt-analyze-btn" class="dg-glow-btn dg-cmd-btn">
          <span id="yt-analyze-btn-text">Deep Analyze</span>
          <span aria-hidden="true">&rarr;</span>
        </button>
      </form>
    </div>

    <div id="api-status-banner" style="font-size:0.78rem;color:var(--dg-text-subtle);"></div>
    </div>
    <div id="dg-hero-collage" class="dg-hero-collage" aria-label="Featured creators in your region">
      <div class="dg-hc-center-badge" aria-hidden="true">DG</div>
      <div class="dg-hc-cards" id="dg-hc-cards"></div>
    </div>
  </div>

  <!-- Live YouTube Results Container -->
  <div id="yt-results-container" class="hidden space-y-6"></div>

  <!-- COMPACT AFFILIATE MANAGER STRIP -->
  <div class="dg-aff-split">
    <div class="dg-dollar-rain" aria-hidden="true">
      <div class="dg-bill" style="left:2%;  transform:scale(0.92); animation-duration:6.8s; animation-delay:0s;"><span class="dg-bill-s">100</span><span class="dg-bill-c">$</span><span class="dg-bill-s">100</span></div>
      <div class="dg-bill" style="left:11%; transform:scale(0.76); animation-duration:5.6s; animation-delay:2.1s;"><span class="dg-bill-s">50</span><span class="dg-bill-c">$</span><span class="dg-bill-s">50</span></div>
      <div class="dg-bill" style="left:21%; transform:scale(1.0);  animation-duration:7.4s; animation-delay:0.8s;"><span class="dg-bill-s">100</span><span class="dg-bill-c">$</span><span class="dg-bill-s">100</span></div>
      <div class="dg-bill" style="left:32%; transform:scale(0.82); animation-duration:6.1s; animation-delay:3.0s;"><span class="dg-bill-s">20</span><span class="dg-bill-c">$</span><span class="dg-bill-s">20</span></div>
      <div class="dg-bill" style="left:42%; transform:scale(0.95); animation-duration:5.9s; animation-delay:0.4s;"><span class="dg-bill-s">100</span><span class="dg-bill-c">$</span><span class="dg-bill-s">100</span></div>
      <div class="dg-bill" style="left:53%; transform:scale(0.80); animation-duration:7.1s; animation-delay:1.6s;"><span class="dg-bill-s">50</span><span class="dg-bill-c">$</span><span class="dg-bill-s">50</span></div>
      <div class="dg-bill" style="left:64%; transform:scale(0.98); animation-duration:6.3s; animation-delay:2.5s;"><span class="dg-bill-s">100</span><span class="dg-bill-c">$</span><span class="dg-bill-s">100</span></div>
      <div class="dg-bill" style="left:75%; transform:scale(0.78); animation-duration:6.9s; animation-delay:1.0s;"><span class="dg-bill-s">100</span><span class="dg-bill-c">$</span><span class="dg-bill-s">100</span></div>
      <div class="dg-bill" style="left:86%; transform:scale(0.90); animation-duration:5.7s; animation-delay:2.8s;"><span class="dg-bill-s">50</span><span class="dg-bill-c">$</span><span class="dg-bill-s">50</span></div>
    </div>
    <!-- Left Column: Copy & CTA -->
    <div class="dg-aff-left">
      <span class="dg-aff-badge">New &bull; Amazon + YouTube Monetization</span>
      <h2 class="dg-aff-title">Earn Extra Money from Amazon with Your YouTube Channel</h2>
      <p class="dg-aff-desc">
        DG Affiliate Manager automatically finds matching Amazon products for your videos, attaches your tracking tag with safe backups, and deploys in one click.
      </p>
      <div class="dg-aff-pills">
        <span class="dg-aff-pill">&#10024; AI Product Match</span>
        <span class="dg-aff-pill">&#128279; Backup Fallback</span>
        <span class="dg-aff-pill">&#128203; 1-Click Copy</span>
      </div>
      <a href="/affiliate-manager.php" class="dg-aff-cta">
        Launch Affiliate Manager <span aria-hidden="true">&rarr;</span>
      </a>
    </div>

    <!-- Right Column: Animated 3-Step Workflow Graphic -->
    <div class="dg-aff-flow" aria-label="How DG Affiliate Manager works">
      <div class="dg-af-step dg-af-step-1">
        <div class="dg-af-icon dg-af-icon-yt">&#9654;</div>
        <div class="dg-af-body">
          <div class="dg-af-heading">1. Scan YouTube Video <span class="dg-af-pulse-dot"></span></div>
          <div class="dg-af-sub">AI detects video topic &amp; finds matching gear/products</div>
        </div>
        <span class="dg-af-tag dg-af-tag-ai">AI Scan</span>
      </div>

      <div class="dg-af-connector" aria-hidden="true"></div>

      <div class="dg-af-step dg-af-step-2">
        <div class="dg-af-icon dg-af-icon-link">&#128279;</div>
        <div class="dg-af-body">
          <div class="dg-af-heading">2. Auto-Tag &amp; Backup Link</div>
          <div class="dg-af-sub">amazon.in/.../?tag=yourtag-21 + safe fallback</div>
        </div>
        <span class="dg-af-tag dg-af-tag-safe">Backup &#10003;</span>
      </div>

      <div class="dg-af-connector" aria-hidden="true"></div>

      <div class="dg-af-step dg-af-step-3">
        <div class="dg-af-icon dg-af-icon-copy">&#128203;</div>
        <div class="dg-af-body">
          <div class="dg-af-heading">3. 1-Click Deploy to Studio</div>
          <div class="dg-af-sub">Copy formatted block &amp; jump straight to YT Studio edit</div>
        </div>
        <span class="dg-af-tag dg-af-tag-live">Ready</span>
      </div>
    </div>
  </div>

  <!-- COMPACT POPULAR CHANNELS -->
  <div>
    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:0.5rem;margin-bottom:0.65rem;">
      <h2 style="font-size:clamp(1rem,1.5vw,1.2rem);font-weight:800;margin:0;color:var(--dg-text);">
        Quick-Inspect Popular Channels
      </h2>
      <a href="/top-channels" style="font-size:0.78rem;font-weight:700;color:#6366f1;text-decoration:none;">
        View All Rankings &rarr;
      </a>
    </div>

    <div class="dg-chan-grid">
      <?php
      $featuredCreators = [
          ['handle' => '@dgbhaktideep', 'init' => 'BD', 'name' => 'Bhakti Deep', 'sub' => '@dgbhaktideep'],
          ['handle' => '@TSeries', 'init' => 'TS', 'name' => 'T-Series', 'sub' => '@TSeries'],
          ['handle' => '@dhruvrathee', 'init' => 'DR', 'name' => 'Dhruv Rathee', 'sub' => '@dhruvrathee'],
          ['handle' => '@MrBeast', 'init' => 'MB', 'name' => 'MrBeast', 'sub' => '@MrBeast'],
          ['handle' => '@OshoOriginalSpeech', 'init' => 'OS', 'name' => 'OshoOriginalSpeech', 'sub' => '@OshoOriginalSpeech'],
      ];
      foreach ($featuredCreators as $fc): ?>
        <button type="button" data-quick-query="<?= htmlspecialchars($fc['handle'], ENT_QUOTES, 'UTF-8') ?>" class="dg-chan-card">
          <div class="dg-chan-avatar"><?= htmlspecialchars($fc['init'], ENT_QUOTES, 'UTF-8') ?></div>
          <div style="min-width:0;">
            <div style="font-size:0.86rem;font-weight:800;color:var(--dg-text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($fc['name'], ENT_QUOTES, 'UTF-8') ?></div>
            <div style="font-size:0.72rem;color:var(--dg-text-subtle);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($fc['sub'], ENT_QUOTES, 'UTF-8') ?></div>
          </div>
        </button>
      <?php endforeach; ?>
    </div>
  </div>

  <?php
  $faqItems = [
      [
          'q' => 'What is a White-Label AI Search (GEO) Audit?',
          'a' => 'A GEO (Generative Engine Optimization) audit checks how well a website is structured to be cited by ChatGPT, Perplexity, and Google AI Overviews. White-label mode replaces dginfotech.ai branding with your agency logo, name, and email before exporting the PDF.',
      ],
      [
          'q' => 'Can I still audit YouTube channels and Instagram profiles for free?',
          'a' => 'Yes. All YouTube channel audits, viral outlier detection, RPM estimators, Instagram profile audits, and shareable media kits remain free to use.',
      ],
      [
          'q' => 'Why does dginfotech.ai use median views instead of average views for outlier detection?',
          'a' => 'One viral hit can distort a channel’s simple average. Using the median of recent uploads establishes a realistic baseline so videos scoring 2x to 10x+ stand out accurately as true algorithmic outliers.',
      ],
  ];
  require_once __DIR__ . '/faq-section.php';
  ?>
</section>

<script>
  (function () {
    var mode = 'geo';
    var tGeo = document.getElementById('cmd-tab-geo');
    var tYt  = document.getElementById('cmd-tab-yt');
    var tIg  = document.getElementById('cmd-tab-ig');
    var form = document.getElementById('yt-search-form');
    var input = document.getElementById('yt-query-input');
    var btn = document.getElementById('yt-analyze-btn');
    var btnText = document.getElementById('yt-analyze-btn-text');

    function setMode(next) {
      mode = next;
      [tGeo, tYt, tIg].forEach(function (el) {
        if (!el) return;
        el.classList.remove('is-active-geo', 'is-active-yt', 'is-active-ig');
        el.setAttribute('aria-selected', 'false');
      });

      if (mode === 'geo') {
        tGeo.classList.add('is-active-geo');
        tGeo.setAttribute('aria-selected', 'true');
        form.setAttribute('action', '/geo-audit');
        input.setAttribute('name', 'url');
        input.placeholder = 'Paste any website domain (e.g. clientdomain.com)';
        btnText.textContent = 'Run Free GEO Audit';
        btn.style.background = 'linear-gradient(135deg,#4f46e5,#6d28d9)';
      } else if (mode === 'yt') {
        tYt.classList.add('is-active-yt');
        tYt.setAttribute('aria-selected', 'true');
        form.removeAttribute('action');
        input.setAttribute('name', 'q');
        input.placeholder = 'e.g. @dgbhaktideep, @MrBeast, or YouTube channel URL';
        btnText.textContent = 'Deep Analyze';
        btn.style.background = 'linear-gradient(135deg,#dc2626,#e11d48)';
      } else {
        tIg.classList.add('is-active-ig');
        tIg.setAttribute('aria-selected', 'true');
        form.removeAttribute('action');
        input.setAttribute('name', 'ig');
        input.placeholder = 'e.g. @natgeo, @mrbeast, or Instagram handle';
        btnText.textContent = 'Analyze Profile';
        btn.style.background = 'linear-gradient(135deg,#db2777,#f59e0b)';
      }
    }

    if (tGeo) tGeo.addEventListener('click', function () { setMode('geo'); });
    if (tYt)  tYt.addEventListener('click', function () { setMode('yt'); });
    if (tIg)  tIg.addEventListener('click', function () { setMode('ig'); });

    setMode('yt');
    document.querySelectorAll('[data-quick-query]').forEach(function (el) {
      el.addEventListener('click', function () { setMode('yt'); });
    });

    if (form) {
      form.addEventListener('submit', function (e) {
        if (mode === 'geo') {
          e.preventDefault();
          e.stopImmediatePropagation();
          var urlVal = (input.value || '').trim();
          if (urlVal) window.location.href = '/geo-audit?url=' + encodeURIComponent(urlVal);
        } else if (mode === 'ig') {
          e.preventDefault();
          e.stopImmediatePropagation();
          var handle = (input.value || '').trim().replace(/^@+/, '').replace(/\s+/g, '');
          if (handle) window.location.href = '/instagram/@' + encodeURIComponent(handle);
        }
      }, true);
    }
  })();
</script>





<script>
(function () {
  var wrap = document.getElementById('dg-hc-cards');
  var centerBadge = document.querySelector('.dg-hc-center-badge');
  if (!wrap) return;

  function escHtml(s) {
    return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function loadHeroCollage(mode) {
    mode = mode || 'geo';
    if (centerBadge) {
      centerBadge.style.background =
        mode === 'geo' ? 'linear-gradient(135deg,#4f46e5,#6d28d9)' :
        mode === 'instagram' ? 'linear-gradient(135deg,#db2777,#f59e0b)' :
        'linear-gradient(135deg,#dc2626,#e11d48)';
      centerBadge.textContent = mode === 'geo' ? 'AI' : (mode === 'instagram' ? 'IG' : 'DG');
    }

    fetch('/api.php?action=hero_creators&mode=' + encodeURIComponent(mode))
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d || !d.ok || !Array.isArray(d.creators) || !d.creators.length) return;
        wrap.innerHTML = d.creators.slice(0, 5).map(function (c, i) {
          var safeH = escHtml(c.handle || '');
          var safeT = escHtml(c.title || c.handle || '');
          var safeS = escHtml(c.subsFmt || '');
          var href = c.href || ('/?q=' + encodeURIComponent(c.handle || ''));

          if (mode === 'geo') {
            var tags = (c.tags || ['SSL ✓', 'AI Ready']).map(function (t) {
              return '<span class="dg-hc-tag">' + escHtml(t) + '</span>';
            }).join('');
            return (
              '<a href="' + href + '" class="dg-hc-card dg-hc-pos-' + i + '" title="GEO Audit ' + safeH + '">' +
                '<div class="dg-hc-mini-geo">' +
                  '<div style="display:flex;align-items:center;justify-content:space-between;gap:0.4rem;">' +
                    '<div style="display:flex;align-items:center;gap:0.4rem;min-width:0;">' +
                      '<img src="' + escHtml(c.avatar) + '" alt="" style="width:1.35rem;height:1.35rem;border-radius:0.35rem;flex-shrink:0;" loading="lazy">' +
                      '<span class="dg-hc-handle">' + safeH + '</span>' +
                    '</div>' +
                    '<div class="dg-hc-score-ring">' + (c.score || 85) + '</div>' +
                  '</div>' +
                  '<div class="dg-hc-tag-row">' + tags + '</div>' +
                '</div>' +
              '</a>'
            );
          }

          if (mode === 'instagram') {
            var av = c.avatar
              ? '<img src="' + escHtml(c.avatar) + '" alt="' + safeH + '" style="width:100%;height:100%;object-fit:cover;" loading="lazy">'
              : escHtml((c.handle || 'IG').replace('@', '').slice(0, 2).toUpperCase());
            return (
              '<a href="' + href + '" class="dg-hc-card dg-hc-pos-' + i + '" title="Analyze ' + safeH + '">' +
                '<div class="dg-hc-mini-ig">' +
                  '<div style="display:flex;align-items:center;gap:0.5rem;min-width:0;">' +
                    '<div class="dg-hc-ig-ring"><div class="dg-hc-ig-inner">' + av + '</div></div>' +
                    '<div style="min-width:0;">' +
                      '<div class="dg-hc-handle">' + safeH + '</div>' +
                      '<div class="dg-hc-subs">' + safeS + '</div>' +
                    '</div>' +
                  '</div>' +
                  '<div style="display:flex;align-items:center;justify-content:space-between;gap:0.35rem;">' +
                    '<span class="dg-hc-er-pill">' + escHtml(c.er || '3.2% ER') + '</span>' +
                    '<span style="font-size:0.62rem;font-weight:700;color:var(--dg-text-muted);">Audit &rarr;</span>' +
                  '</div>' +
                '</div>' +
              '</a>'
            );
          }

          // YouTube rich thumbnail cards (with clean monogram fallback)
          var hasThumb = !!c.thumb;
          var thumbHtml = hasThumb
            ? '<img class="dg-hc-thumb" src="' + escHtml(c.thumb) + '" alt="' + safeH + '" loading="lazy">'
            : '<div class="dg-hc-thumb" style="display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#1e1b4b,#dc2626);color:#fff;font-weight:900;font-size:1.25rem;letter-spacing:0.04em;">' + escHtml(c.badge || 'YT') + '</div>';
          var avatarHtml = c.avatar
            ? '<img class="dg-hc-avatar" src="' + escHtml(c.avatar) + '" alt="' + safeH + '" loading="lazy">'
            : '<div class="dg-hc-avatar" style="display:flex;align-items:center;justify-content:center;background:#dc2626;color:#fff;font-size:0.62rem;font-weight:800;">' + escHtml(c.badge || 'YT') + '</div>';
          return (
            '<a href="' + href + '" class="dg-hc-card dg-hc-pos-' + i + '" title="Audit ' + safeT + '">' +
              thumbHtml +
              '<div class="dg-hc-pill">' +
                avatarHtml +
                '<div style="min-width:0;">' +
                  '<div class="dg-hc-handle">' + safeH + '</div>' +
                  '<div class="dg-hc-subs">' + safeS + '</div>' +
                '</div>' +
              '</div>' +
            '</a>'
          );
        }).join('');
      })
      .catch(function () {});
  }

  window.dgLoadHeroCollage = loadHeroCollage;
  var initialMode = (document.getElementById('cmd-tab-yt') && document.getElementById('cmd-tab-yt').classList.contains('is-active-yt')) ? 'youtube'
                  : (document.getElementById('cmd-tab-ig') && document.getElementById('cmd-tab-ig').classList.contains('is-active-ig')) ? 'instagram'
                  : 'geo';
  loadHeroCollage(initialMode);

  var tGeo = document.getElementById('cmd-tab-geo');
  var tYt  = document.getElementById('cmd-tab-yt');
  var tIg  = document.getElementById('cmd-tab-ig');
  if (tGeo) tGeo.addEventListener('click', function () { loadHeroCollage('geo'); });
  if (tYt)  tYt.addEventListener('click', function () { loadHeroCollage('youtube'); });
  if (tIg)  tIg.addEventListener('click', function () { loadHeroCollage('instagram'); });
})();
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
