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


  /* v2.2.177: Bold Gradient & Frosted-Glass SaaS Cards (Light & Dark) */
  .dg-hero-focus {
    position: relative;
    overflow: hidden;
    border-radius: 1.75rem;
    background:
      radial-gradient(circle at 15% 15%, rgba(255, 255, 255, 0.22) 0%, transparent 40%),
      radial-gradient(circle at 85% 90%, rgba(253, 186, 116, 0.35) 0%, transparent 45%),
      linear-gradient(135deg, #818cf8 0%, #7c6cf6 48%, #a5b4fc 100%);
    border: 1px solid rgba(255, 255, 255, 0.35);
    box-shadow:
      0 26px 56px -22px rgba(79, 70, 229, 0.42),
      0 1px 0 0 rgba(255, 255, 255, 0.45) inset;
  }
  .dg-hero-focus::before {
    content: "";
    position: absolute;
    inset: 0;
    background-image:
      linear-gradient(to right, rgba(255, 255, 255, 0.08) 1px, transparent 1px),
      linear-gradient(to bottom, rgba(255, 255, 255, 0.08) 1px, transparent 1px);
    background-size: 38px 38px;
    mask-image: radial-gradient(ellipse at 70% 50%, rgba(0,0,0,0.6) 0%, transparent 80%);
    -webkit-mask-image: radial-gradient(ellipse at 70% 50%, rgba(0,0,0,0.6) 0%, transparent 80%);
    pointer-events: none;
    z-index: 0;
  }
  .dg-hero-focus > * { position: relative; z-index: 1; }
  .dg-hero-focus .dg-hero-h1 { color: #ffffff; text-shadow: 0 2px 14px rgba(30, 27, 75, 0.18); }
  .dg-hero-focus .dg-grad-text {
    background: linear-gradient(90deg, #fef08a 0%, #ffffff 55%, #e0f2fe 100%);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
  }
  .dg-hero-focus .dg-hero-sub { color: rgba(255, 255, 255, 0.90); }

  /* Frosted Glass Command Bar */
  .dg-cmd-shell {
    background: rgba(255, 255, 255, 0.24);
    backdrop-filter: blur(18px);
    -webkit-backdrop-filter: blur(18px);
    border: 1.5px solid rgba(255, 255, 255, 0.52);
    border-radius: 1.25rem;
    box-shadow:
      0 18px 40px -16px rgba(30, 27, 75, 0.30),
      0 1px 0 0 rgba(255, 255, 255, 0.55) inset;
  }
  .dg-cmd-input {
    background: rgba(255, 255, 255, 0.96) !important;
    color: #0f172a !important;
    border: 1px solid rgba(255, 255, 255, 0.8) !important;
    border-radius: 0.9rem !important;
    box-shadow: 0 4px 12px -4px rgba(15, 23, 42, 0.12);
  }
  .dg-mode-tab {
    background: rgba(255, 255, 255, 0.22);
    color: #ffffff;
    border: 1px solid rgba(255, 255, 255, 0.32);
    border-radius: 999rem;
    font-weight: 700;
  }
  .dg-mode-tab.is-active-yt { background: #dc2626 !important; color: #fff !important; border-color: rgba(255,255,255,0.5) !important; }
  .dg-mode-tab.is-active-ig { background: linear-gradient(135deg,#db2777,#f59e0b) !important; color: #fff !important; border-color: rgba(255,255,255,0.5) !important; }
  .dg-mode-tab.is-active-geo { background: #ffffff !important; color: #4f46e5 !important; border-color: #ffffff !important; }

  /* Keep the 5-petal Venn cluster crisp on a soft frosted backing */
  .dg-hero-collage {
    background: rgba(255, 255, 255, 0.92);
    border-radius: 1.5rem;
    border: 2px solid rgba(255, 255, 255, 0.9);
    box-shadow: 0 24px 48px -20px rgba(30, 27, 75, 0.35);
    padding: 0.5rem;
  }

  /* Dark Mode Hero */
  .dark .dg-hero-focus,
  [data-theme="dark"] .dg-hero-focus {
    background:
      radial-gradient(circle at 12% 14%, rgba(129, 140, 248, 0.42) 0%, transparent 46%),
      radial-gradient(circle at 88% 88%, rgba(236, 72, 153, 0.26) 0%, transparent 44%),
      linear-gradient(135deg, #1e1b4b 0%, #312e81 52%, #0f172a 100%);
    border-color: rgba(165, 180, 252, 0.28);
    box-shadow:
      0 26px 60px -24px rgba(0, 0, 0, 0.78),
      0 1px 0 0 rgba(255, 255, 255, 0.12) inset;
  }
  .dark .dg-cmd-shell,
  [data-theme="dark"] .dg-cmd-shell {
    background: rgba(15, 23, 42, 0.55);
    border-color: rgba(165, 180, 252, 0.30);
  }
  .dark .dg-cmd-input,
  [data-theme="dark"] .dg-cmd-input {
    background: rgba(15, 23, 42, 0.92) !important;
    color: #f8fafc !important;
    border-color: rgba(148, 163, 184, 0.28) !important;
  }
  .dark .dg-hero-collage,
  [data-theme="dark"] .dg-hero-collage {
    background: rgba(15, 23, 42, 0.78);
    border-color: rgba(148, 163, 184, 0.22);
    box-shadow: 0 24px 50px -20px rgba(0, 0, 0, 0.65);
  }

  /* Vibrant Affiliate Manager Card */
  .dg-aff-strip {
    border-radius: 1.5rem;
    background:
      radial-gradient(circle at 90% 10%, rgba(255, 255, 255, 0.26) 0%, transparent 42%),
      linear-gradient(135deg, #6366f1 0%, #8b5cf6 58%, #ec4899 100%);
    border: 1px solid rgba(255, 255, 255, 0.35);
    box-shadow: 0 20px 44px -20px rgba(99, 102, 241, 0.45);
  }
  .dg-aff-strip h2,
  .dg-aff-strip p,
  .dg-aff-strip span { color: #ffffff !important; }
  .dg-aff-strip a.dg-glow-btn {
    background: #ffffff !important;
    color: #4f46e5 !important;
    border-radius: 999rem !important;
    box-shadow: 0 10px 24px -8px rgba(15, 23, 42, 0.28) !important;
    font-weight: 800 !important;
  }
  .dark .dg-aff-strip,
  [data-theme="dark"] .dg-aff-strip {
    background:
      radial-gradient(circle at 90% 10%, rgba(167, 139, 250, 0.28) 0%, transparent 45%),
      linear-gradient(135deg, #312e81 0%, #4c1d95 58%, #831843 100%);
    border-color: rgba(167, 139, 250, 0.28);
  }

  /* Crisp Elevated Popular Channel Cards */
  .dg-chan-card {
    border-radius: 1.15rem;
    background: linear-gradient(180deg, #ffffff 0%, #f5f3ff 100%);
    border: 1px solid rgba(99, 102, 241, 0.18);
    box-shadow: 0 10px 24px -16px rgba(79, 70, 229, 0.28);
    transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
  }
  .dg-chan-card:hover {
    transform: translateY(-3px);
    border-color: #6366f1;
    box-shadow: 0 16px 32px -14px rgba(79, 70, 229, 0.38);
  }
  .dark .dg-chan-card,
  [data-theme="dark"] .dg-chan-card {
    background: linear-gradient(180deg, rgba(30, 41, 59, 0.88) 0%, rgba(30, 27, 75, 0.65) 100%);
    border-color: rgba(129, 140, 248, 0.24);
    box-shadow: 0 12px 26px -16px rgba(0, 0, 0, 0.60);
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
  <div class="dg-aff-strip">
    <div style="display:flex;flex-direction:column;gap:0.2rem;min-width:0;max-width:46ch;">
      <span style="font-size:0.68rem;font-weight:800;letter-spacing:0.08em;text-transform:uppercase;color:#6366f1;">New &bull; Creator Monetization</span>
      <h2 style="font-size:clamp(1.05rem,1.6vw,1.25rem);font-weight:800;margin:0;color:var(--dg-text);">DG Affiliate Manager</h2>
      <p style="font-size:clamp(0.78rem,1.05vw,0.86rem);margin:0;color:var(--dg-text-muted);line-height:1.45;">
        Auto-discover affiliate products for your YouTube videos and match them safely with backups.
      </p>
    </div>
    <a href="/affiliate-manager.php" class="dg-glow-btn" style="padding:0.65em 1.25em;border-radius:0.75rem;font-size:clamp(0.8rem,1.05vw,0.86rem);font-weight:700;text-decoration:none;white-space:nowrap;">
      Launch Affiliate Manager &rarr;
    </a>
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

  function paintCards(mode, items) {
    wrap.style.opacity = '1';
    wrap.innerHTML = items.slice(0, 5).map(function (c, i) {
      var safeH = escHtml(c.handle || '');
      var safeS = escHtml(c.subsFmt || '');
      var href = c.href || ('/?q=' + encodeURIComponent(c.handle || ''));
      var imgSrc = c.avatar || c.thumb || '';
      var fallbackTxt = escHtml((c.badge || c.handle || 'DG').replace(/^@+/, '').slice(0, 2).toUpperCase());

      var avatarHtml = imgSrc
        ? '<img class="dg-venn-avatar" src="' + escHtml(imgSrc) + '" alt="' + safeH + '" loading="lazy">'
        : '<div class="dg-venn-avatar dg-venn-avatar-fallback">' + fallbackTxt + '</div>';

      var metaText = (mode === 'geo')
        ? (safeS || ((c.score || 90) + ' Score'))
        : (mode === 'instagram' ? (c.er ? escHtml(c.er) : safeS) : safeS);

      return (
        '<a href="' + href + '" class="dg-venn-node dg-venn-' + i + '" title="Inspect ' + safeH + '">' +
          avatarHtml +
          '<div class="dg-venn-handle">' + safeH + '</div>' +
          '<div class="dg-venn-meta">' + metaText + '</div>' +
        '</a>'
      );
    }).join('');
  }

  var activeReq = 0;
  function loadHeroCollage(mode) {
    mode = (mode === 'yt') ? 'youtube' : (mode === 'ig' ? 'instagram' : (mode || 'geo'));
    activeReq++;
    var reqId = activeReq;

    if (centerBadge) {
      centerBadge.style.background =
        mode === 'geo' ? 'linear-gradient(135deg,#4f46e5,#6d28d9)' :
        mode === 'instagram' ? 'linear-gradient(135deg,#db2777,#f59e0b)' :
        'linear-gradient(135deg,#dc2626,#e11d48)';
      centerBadge.textContent = mode === 'geo' ? 'AI' : (mode === 'instagram' ? 'IG' : 'DG');
    }

    wrap.style.transition = 'opacity 0.15s ease';
    wrap.style.opacity = '0.55';

    fetch('/api.php?action=hero_creators&mode=' + encodeURIComponent(mode) + '&_t=' + Date.now())
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (reqId !== activeReq) return;
        if (d && d.ok && Array.isArray(d.creators) && d.creators.length) {
          paintCards(mode, d.creators);
        } else {
          wrap.style.opacity = '1';
        }
      })
      .catch(function () {
        if (reqId === activeReq) wrap.style.opacity = '1';
      });
  }

  window.dgLoadHeroCollage = loadHeroCollage;

  var tGeo = document.getElementById('cmd-tab-geo');
  var tYt  = document.getElementById('cmd-tab-yt');
  var tIg  = document.getElementById('cmd-tab-ig');
  if (tGeo) tGeo.addEventListener('click', function () { loadHeroCollage('geo'); });
  if (tYt)  tYt.addEventListener('click', function () { loadHeroCollage('youtube'); });
  if (tIg)  tIg.addEventListener('click', function () { loadHeroCollage('instagram'); });

  var initMode = (tGeo && tGeo.classList.contains('is-active-geo')) ? 'geo'
               : (tIg && tIg.classList.contains('is-active-ig')) ? 'instagram'
               : 'youtube';
  loadHeroCollage(initMode);
})();
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
