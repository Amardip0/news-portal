<?php
/**
 * Unified NewsHub Forest Green Design System & Motion Layer
 * Loaded across Admin Console, Author Studio, Reader Dashboard, Database Tools & Public Views.
 */
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,800;1,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style id="nh-unified-theme">
    :root {
        --nh-deep: #07222b;
        --nh-dark: #0a2f3a;
        --nh-forest: #134E5E;
        --nh-mid: #1b6575;
        --nh-leaf: #2E8B57;
        --nh-sage: #71B280;
        --nh-mint: #9CCB86;
        --nh-bg: #F0F7F1;
        --nh-surface: #ffffff;
        --nh-border: #d8e9dc;
        --nh-text: #102a33;
        --nh-muted: #5D737E;
        --nh-gradient: linear-gradient(135deg, #134E5E 0%, #2E8B57 55%, #71B280 100%);
        --nh-gradient-soft: linear-gradient(135deg, #71B280 0%, #9CCB86 100%);
        --nh-shadow-sm: 0 6px 18px rgba(19, 78, 94, 0.08);
        --nh-shadow-md: 0 14px 36px rgba(19, 78, 94, 0.13);
        --nh-radius: 16px;
    }

    @keyframes nhFadeSlideUp {
        from {
            opacity: 0;
            transform: translateY(16px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes nhFadeInSoft {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    @keyframes nhPulseBadge {
        0%, 100% { box-shadow: 0 0 0 0 rgba(113, 178, 128, 0.35); }
        50% { box-shadow: 0 0 0 8px rgba(113, 178, 128, 0); }
    }

    @keyframes nhFloatGentle {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-4px); }
    }

    html {
        scroll-behavior: smooth;
    }

    body {
        background-color: var(--nh-bg);
        color: var(--nh-text);
        font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
        overflow-wrap: break-word;
    }

    img, video, svg {
        max-width: 100%;
    }

    :where(h1, h2, h3) {
        text-wrap: balance;
    }

    p, li {
        text-wrap: pretty;
    }

    h1, .nh-brand-serif {
        font-family: 'Playfair Display', Georgia, serif;
        letter-spacing: -0.015em;
    }

    /* Signature Editorial "A" Footprint Emblem */
    .nh-a-footprint {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        border-radius: 8px;
        font-family: 'Playfair Display', Georgia, serif;
        font-style: italic;
        font-weight: 800;
        font-size: 1rem;
        line-height: 1;
        background: linear-gradient(135deg, rgba(156, 203, 134, 0.25), rgba(113, 178, 128, 0.14));
        border: 1px solid rgba(156, 203, 134, 0.55);
        color: #ffffff;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.16);
        cursor: pointer;
        user-select: none;
        -webkit-user-select: none;
        touch-action: manipulation;
        -webkit-tap-highlight-color: transparent;
        transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        vertical-align: middle;
        flex-shrink: 0;
    }
    .nh-a-footprint:hover {
        transform: translateY(-1px) scale(1.06);
        border-color: #fbbf24;
        box-shadow: 0 5px 14px rgba(245, 158, 11, 0.25);
    }

    /* Unified Scrollbar */
    ::-webkit-scrollbar {
        width: 8px;
        height: 8px;
    }
    ::-webkit-scrollbar-track {
        background: var(--nh-bg);
    }
    ::-webkit-scrollbar-thumb {
        background: linear-gradient(180deg, #134E5E 0%, #71B280 100%);
        border-radius: 999px;
    }
    ::-webkit-scrollbar-thumb:hover {
        background: #0a2f3a;
    }

    /* Page Entry & Staggered Card Motion */
    .main-content,
    .nh-admin-main,
    .nh-author-main,
    .nh-user-main,
    main {
        animation: nhFadeInSoft 0.35s ease-out both;
    }

    .nh-stagger-in {
        animation: nhFadeSlideUp 0.48s cubic-bezier(0.22, 1, 0.36, 1) both;
    }

    /* Uniform Card Elevation & Border Consistency */
    .stat-card,
    .analytics-card,
    .dashboard-card,
    .article-card,
    .card,
    .table-container,
    .nh-surface-card,
    .form-card {
        border-color: var(--nh-border);
        transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.25s ease, border-color 0.25s ease;
    }

    .stat-card:hover,
    .article-card:hover,
    .analytics-card:hover,
    .nh-surface-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--nh-shadow-md);
        border-color: rgba(113, 178, 128, 0.6);
    }

    /* Uniform Table Polish */
    .nh-table thead th,
    table thead th {
        letter-spacing: 0.03em;
    }

    table tbody tr {
        transition: background-color 0.18s ease;
    }

    /* Unified Forest Green Hero Header Utility (reusable across dashboards) */
    .nh-page-hero {
        background: linear-gradient(135deg, #07222b 0%, #134E5E 55%, #2E8B57 100%);
        color: #ffffff;
        border-radius: 18px;
        padding: 24px 28px;
        margin-bottom: 24px;
        box-shadow: 0 14px 34px rgba(19, 78, 94, 0.2);
        border: 1px solid rgba(156, 203, 134, 0.24);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
        flex-wrap: wrap;
        position: relative;
        overflow: hidden;
    }

    .nh-page-hero::after {
        content: "";
        position: absolute;
        width: 220px;
        height: 220px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(156, 203, 134, 0.22), transparent 70%);
        right: -50px;
        top: -60px;
        pointer-events: none;
    }

    .nh-page-hero h1,
    .nh-page-hero h2 {
        margin: 0 0 4px;
        font-size: 1.55rem;
        font-weight: 800;
        color: #ffffff;
        letter-spacing: -0.015em;
    }

    .nh-page-hero p {
        margin: 0;
        color: rgba(255, 255, 255, 0.84);
        font-size: 0.92rem;
    }

    .nh-hero-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 5px 12px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.14);
        border: 1px solid rgba(156, 203, 134, 0.35);
        color: #d7f3dd;
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        margin-bottom: 8px;
    }

    .nh-hero-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        position: relative;
        z-index: 1;
    }

    .nh-hero-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 18px;
        border-radius: 11px;
        font-weight: 700;
        font-size: 0.88rem;
        text-decoration: none;
        border: 1px solid rgba(255, 255, 255, 0.25);
        background: rgba(255, 255, 255, 0.14);
        color: #ffffff;
        transition: transform 0.2s ease, background 0.2s ease, box-shadow 0.2s ease;
    }

    .nh-hero-btn:hover {
        transform: translateY(-2px);
        background: rgba(255, 255, 255, 0.24);
        color: #ffffff;
    }

    .nh-hero-btn-solid {
        background: linear-gradient(135deg, #71B280 0%, #9CCB86 100%);
        color: #07222b;
        border-color: transparent;
        box-shadow: 0 8px 18px rgba(0, 0, 0, 0.16);
    }

    .nh-hero-btn-solid:hover {
        background: linear-gradient(135deg, #9CCB86 0%, #71B280 100%);
        color: #07222b;
    }

    @media (prefers-reduced-motion: reduce) {
        *, *::before, *::after {
            animation-duration: 0.01ms !important;
            animation-iteration-count: 1 !important;
            transition-duration: 0.01ms !important;
        }
    }
</style>
<script>
    (function () {
        if (window.__nhMotionInit) return;
        window.__nhMotionInit = true;
        document.addEventListener('DOMContentLoaded', function () {
            if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            const targets = document.querySelectorAll(
                '.main-content > *, .nh-admin-main > *, .nh-author-main > *, .nh-user-main > *, .stat-card, .article-card, .nh-surface-card'
            );
            let idx = 0;
            targets.forEach(function (el) {
                if (el.classList.contains('nh-stagger-in')) return;
                el.style.animationDelay = Math.min(idx * 42, 360) + 'ms';
                el.classList.add('nh-stagger-in');
                idx++;
            });
        });
    })();
</script>
