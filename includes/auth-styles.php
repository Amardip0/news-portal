<?php
if (!function_exists('nh_render_seo_meta') && is_file(__DIR__ . '/seo-meta.php')) {
    include_once __DIR__ . '/seo-meta.php';
}
if (function_exists('nh_render_seo_meta')) {
    echo nh_render_seo_meta($nhAuthSeo ?? [
        'title'       => 'NewsHub India — Reader Portal',
        'description' => 'Sign in or create a free NewsHub India account for unlimited verified journalism, bookmarks, and topic alerts.',
    ]);
}
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,800;1,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    :root {
        --nh-deep: #07222b;
        --nh-forest: #134E5E;
        --nh-mid: #1b6575;
        --nh-leaf: #2E8B57;
        --nh-sage: #71B280;
        --nh-mint: #9CCB86;
        --nh-bg: #F0F7F1;
        --nh-text: #102a33;
        --nh-muted: #5b727c;
        --nh-border: #d8e9dc;
        --nh-danger: #dc2626;
        --nh-success: #16a34a;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    html {
        font-size: 16px;
    }

    body.nh-auth-body {
        min-height: 100vh;
        font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
        background:
            radial-gradient(circle at 15% 20%, rgba(113, 178, 128, 0.22) 0%, transparent 45%),
            radial-gradient(circle at 85% 80%, rgba(46, 139, 87, 0.25) 0%, transparent 48%),
            linear-gradient(135deg, #07222b 0%, #0d3a47 50%, #134E5E 100%);
        color: var(--nh-text);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 28px 16px;
    }

    @keyframes nhAuthShellIn {
        from {
            opacity: 0;
            transform: translateY(18px) scale(0.985);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    @keyframes nhFieldRise {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes nhLogoFloat {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-4px); }
    }

    @keyframes nhOrbPulse {
        0%, 100% { transform: scale(1); opacity: 0.78; }
        50% { transform: scale(1.12); opacity: 1; }
    }

    .nh-auth-shell {
        width: 100%;
        max-width: 960px;
        background: #ffffff;
        border-radius: 24px;
        overflow: hidden;
        box-shadow: 0 28px 70px rgba(4, 20, 26, 0.44);
        border: 1px solid rgba(156, 203, 134, 0.28);
        display: grid;
        grid-template-columns: 42% 58%;
        animation: nhAuthShellIn 0.52s cubic-bezier(0.22, 1, 0.36, 1) both;
    }

    .nh-auth-aside {
        background: linear-gradient(160deg, #082832 0%, #134E5E 58%, #2E8B57 100%);
        color: #ffffff;
        padding: 44px 36px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        position: relative;
        overflow: hidden;
    }

    .nh-auth-aside::after {
        content: "";
        position: absolute;
        width: 260px;
        height: 260px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(156, 203, 134, 0.24), transparent 70%);
        bottom: -80px;
        right: -70px;
        pointer-events: none;
        animation: nhOrbPulse 6s ease-in-out infinite;
    }

    .nh-auth-brand {
        display: inline-flex;
        align-items: center;
        gap: 12px;
        text-decoration: none;
        color: #ffffff;
    }

    .nh-auth-logo {
        width: 46px;
        height: 46px;
        border-radius: 14px;
        background: linear-gradient(135deg, #71B280, #9CCB86);
        color: #07222b;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.22);
        animation: nhLogoFloat 4.2s ease-in-out infinite;
    }

    .nh-auth-brand-name {
        font-size: 1.3rem;
        font-weight: 800;
        letter-spacing: -0.02em;
    }

    .nh-auth-brand-sub {
        display: block;
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.12em;
        color: #a9dbb5;
        font-weight: 600;
    }

    .nh-auth-aside-copy {
        margin: 34px 0;
        position: relative;
        z-index: 1;
    }

    .nh-auth-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 6px 12px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(156, 203, 134, 0.35);
        font-size: 0.78rem;
        font-weight: 600;
        color: #d7f3dd;
        margin-bottom: 16px;
    }

    .nh-auth-aside-copy h1 {
        font-size: 1.85rem;
        line-height: 1.22;
        font-weight: 800;
        margin-bottom: 12px;
        color: #ffffff;
    }

    .nh-auth-aside-copy p {
        font-size: 0.94rem;
        line-height: 1.6;
        color: rgba(255, 255, 255, 0.84);
    }

    .nh-auth-points {
        list-style: none;
        display: flex;
        flex-direction: column;
        gap: 11px;
        margin-top: 22px;
    }

    .nh-auth-points li {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 0.88rem;
        color: rgba(255, 255, 255, 0.92);
    }

    .nh-auth-points i {
        width: 24px;
        height: 24px;
        border-radius: 8px;
        background: rgba(156, 203, 134, 0.22);
        color: #9CCB86;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.78rem;
        flex-shrink: 0;
    }

    .nh-auth-aside-foot {
        font-size: 0.8rem;
        color: rgba(255, 255, 255, 0.68);
        border-top: 1px solid rgba(255, 255, 255, 0.14);
        padding-top: 16px;
        position: relative;
        z-index: 1;
    }

    .nh-auth-panel {
        padding: 42px 44px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        background: #ffffff;
    }

    .nh-auth-heading {
        margin-bottom: 24px;
    }

    .nh-auth-heading h2 {
        font-size: 1.55rem;
        font-weight: 800;
        color: var(--nh-forest);
        margin-bottom: 6px;
        letter-spacing: -0.015em;
    }

    .nh-auth-heading p {
        font-size: 0.92rem;
        color: var(--nh-muted);
    }

    .nh-auth-heading a {
        color: var(--nh-leaf);
        font-weight: 700;
        text-decoration: none;
    }

    .nh-auth-heading a:hover {
        text-decoration: underline;
    }

    .nh-alert {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 12px 14px;
        border-radius: 12px;
        font-size: 0.9rem;
        font-weight: 500;
        margin-bottom: 20px;
    }

    .nh-alert-danger {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #991b1b;
    }

    .nh-alert-success {
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        color: #166534;
    }

    .nh-alert-info {
        background: #f0f9ff;
        border: 1px solid #bae6fd;
        color: #075985;
    }

    .nh-alert-warning {
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #92400e;
    }

    .nh-field {
        margin-bottom: 18px;
        animation: nhFieldRise 0.42s cubic-bezier(0.22, 1, 0.36, 1) both;
    }

    .nh-otp-input {
        width: 100%;
        padding: 14px 16px;
        border: 1.5px solid var(--nh-border);
        border-radius: 14px;
        font-size: 1.65rem;
        font-weight: 800;
        letter-spacing: 0.45em;
        text-align: center;
        color: var(--nh-forest);
        background: #fbfdfb;
        transition: border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
    }

    .nh-otp-input:focus {
        outline: none;
        background: #ffffff;
        border-color: var(--nh-sage);
        box-shadow: 0 0 0 4px rgba(113, 178, 128, 0.2);
    }

    .nh-step-bar {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 20px;
    }

    .nh-step-dot {
        flex: 1;
        height: 5px;
        border-radius: 999px;
        background: #e2ede5;
        transition: background-color 0.25s ease;
    }

    .nh-step-dot.active {
        background: linear-gradient(90deg, #134E5E, #2E8B57);
    }

    .nh-caps-hint {
        display: none;
        align-items: center;
        gap: 6px;
        margin-top: 6px;
        font-size: 0.78rem;
        color: #b45309;
        font-weight: 600;
    }

    .nh-caps-hint.show {
        display: inline-flex;
    }

    .nh-field label {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 0.86rem;
        font-weight: 600;
        color: var(--nh-forest);
        margin-bottom: 7px;
    }

    .nh-field label a {
        font-size: 0.82rem;
        color: var(--nh-leaf);
        text-decoration: none;
        font-weight: 600;
    }

    .nh-field label a:hover {
        text-decoration: underline;
    }

    .nh-input-wrap {
        position: relative;
        display: flex;
        align-items: center;
    }

    .nh-input-icon {
        position: absolute;
        left: 14px;
        color: var(--nh-sage);
        font-size: 0.95rem;
        pointer-events: none;
    }

    .nh-input {
        width: 100%;
        padding: 12px 44px 12px 42px;
        border: 1.5px solid var(--nh-border);
        border-radius: 12px;
        font-size: 0.94rem;
        color: var(--nh-text);
        background: #fbfdfb;
        transition: border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
    }

    .nh-input:focus {
        outline: none;
        background: #ffffff;
        border-color: var(--nh-sage);
        box-shadow: 0 0 0 4px rgba(113, 178, 128, 0.18);
    }

    .nh-input.is-invalid {
        border-color: var(--nh-danger);
    }

    .nh-input.is-valid {
        border-color: var(--nh-success);
    }

    .nh-eye-btn {
        position: absolute;
        right: 12px;
        background: none;
        border: none;
        color: var(--nh-muted);
        cursor: pointer;
        padding: 6px;
        font-size: 0.95rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .nh-eye-btn:hover {
        color: var(--nh-forest);
    }

    .nh-row-between {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 20px;
        font-size: 0.86rem;
        color: var(--nh-muted);
    }

    .nh-check-label {
        display: inline-flex;
        align-items: flex-start;
        gap: 9px;
        font-size: 0.86rem;
        color: var(--nh-muted);
        cursor: pointer;
        line-height: 1.45;
    }

    .nh-check-label input[type="checkbox"] {
        width: 16px;
        height: 16px;
        margin-top: 2px;
        accent-color: var(--nh-leaf);
        cursor: pointer;
        flex-shrink: 0;
    }

    .nh-check-label a {
        color: var(--nh-leaf);
        font-weight: 600;
        text-decoration: none;
    }

    .nh-check-label a:hover {
        text-decoration: underline;
    }

    .nh-btn-primary {
        width: 100%;
        padding: 13px 18px;
        border: none;
        border-radius: 12px;
        background: linear-gradient(135deg, #134E5E 0%, #2E8B57 100%);
        color: #ffffff;
        font-size: 0.96rem;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        box-shadow: 0 10px 24px rgba(19, 78, 94, 0.22);
        transition: transform 0.18s ease, box-shadow 0.18s ease, opacity 0.18s ease;
    }

    .nh-btn-primary:hover {
        transform: translateY(-1px);
        box-shadow: 0 14px 28px rgba(19, 78, 94, 0.28);
    }

    .nh-btn-primary:disabled {
        opacity: 0.72;
        cursor: not-allowed;
        transform: none;
    }

    .nh-btn-secondary {
        width: 100%;
        padding: 11px 16px;
        border: 1.5px solid var(--nh-border);
        border-radius: 12px;
        background: #f5fbf6;
        color: var(--nh-forest);
        font-size: 0.9rem;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: background-color 0.2s ease, border-color 0.2s ease;
    }

    .nh-btn-secondary:hover {
        background: #e8f5eb;
        border-color: var(--nh-sage);
    }

    .nh-divider {
        display: flex;
        align-items: center;
        gap: 12px;
        margin: 20px 0 16px;
        color: #8aa0aa;
        font-size: 0.76rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .nh-divider::before,
    .nh-divider::after {
        content: "";
        flex: 1;
        height: 1px;
        background: var(--nh-border);
    }

    .nh-auth-links {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 14px;
        margin-top: 20px;
        padding-top: 16px;
        border-top: 1px solid #eef5f0;
        font-size: 0.85rem;
    }

    .nh-auth-links a {
        color: var(--nh-muted);
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-weight: 600;
    }

    .nh-auth-links a:hover {
        color: var(--nh-forest);
    }

    .nh-strength-bar {
        height: 6px;
        background: #e8f1eb;
        border-radius: 999px;
        overflow: hidden;
        margin-top: 8px;
    }

    .nh-strength-fill {
        height: 100%;
        width: 0%;
        border-radius: 999px;
        transition: width 0.25s ease, background-color 0.25s ease;
    }

    .nh-strength-meta {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 5px;
        font-size: 0.78rem;
        color: var(--nh-muted);
    }

    .nh-req-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 6px 12px;
        margin-top: 8px;
        padding: 10px 12px;
        border-radius: 10px;
        background: #f7fbf8;
        border: 1px solid #e4f0e7;
        font-size: 0.78rem;
    }

    .nh-req-item {
        display: flex;
        align-items: center;
        gap: 6px;
        color: var(--nh-muted);
    }

    .nh-req-item.met {
        color: var(--nh-success);
        font-weight: 600;
    }

    @media (max-width: 860px) {
        .nh-auth-shell {
            grid-template-columns: 1fr;
            max-width: 480px;
        }

        .nh-auth-aside {
            padding: 28px 24px;
        }

        .nh-auth-aside-copy {
            margin: 18px 0 8px;
        }

        .nh-auth-points {
            display: none;
        }

        .nh-auth-aside-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-top: 10px;
            padding-top: 12px;
        }

        .nh-auth-panel {
            padding: 28px 22px;
        }

        .nh-input {
            font-size: 16px;
            min-height: 46px;
        }

        .nh-btn-primary,
        .nh-btn-secondary {
            min-height: 46px;
        }

        .nh-eye-btn {
            min-width: 44px;
            min-height: 44px;
            right: 4px;
        }
    }

    @media (max-width: 480px) {
        body.nh-auth-body {
            padding: 16px 12px;
        }

        .nh-auth-aside {
            padding: 22px 18px;
        }

        .nh-auth-panel {
            padding: 24px 18px;
        }

        .nh-auth-aside-copy h1 {
            font-size: 1.45rem;
        }

        .nh-req-grid {
            grid-template-columns: 1fr;
        }
    }

    /* Portal Role Pill Inside Right Form Heading */
    .nh-portal-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 12px;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        margin-bottom: 10px;
    }

    /* 1. ADMIN LOGIN: Midnight Navy + Amber Gold */
    body.nh-auth-admin {
        background:
            radial-gradient(circle at 15% 20%, rgba(245, 158, 11, 0.2) 0%, transparent 45%),
            radial-gradient(circle at 85% 80%, rgba(251, 191, 36, 0.14) 0%, transparent 48%),
            linear-gradient(135deg, #050b14 0%, #0b1623 55%, #12253a 100%);
    }
    body.nh-auth-admin::before {
        content: "";
        position: fixed;
        top: 0; left: 0; right: 0;
        height: 4px;
        background: linear-gradient(90deg, #d97706 0%, #f59e0b 50%, #fbbf24 100%);
        z-index: 2100;
    }
    body.nh-auth-admin .nh-auth-shell {
        border-color: rgba(251, 191, 36, 0.36);
        box-shadow: 0 30px 72px rgba(0, 0, 0, 0.56);
    }
    body.nh-auth-admin .nh-auth-aside {
        background: linear-gradient(160deg, #07101b 0%, #0f1f33 60%, #172e47 100%);
    }
    body.nh-auth-admin .nh-auth-logo {
        background: linear-gradient(135deg, #f59e0b, #fbbf24);
        color: #0b1623;
    }
    body.nh-auth-admin .nh-auth-brand-sub {
        color: #fbbf24;
    }
    body.nh-auth-admin .nh-auth-pill {
        background: rgba(245, 158, 11, 0.18);
        border-color: rgba(251, 191, 36, 0.5);
        color: #fde68a;
    }
    body.nh-auth-admin .nh-auth-points i {
        background: rgba(245, 158, 11, 0.22);
        color: #fbbf24;
    }
    body.nh-auth-admin .nh-portal-badge {
        background: #fef3c7;
        border: 1px solid #f59e0b;
        color: #92400e;
    }
    body.nh-auth-admin .nh-input-icon {
        color: #d97706;
    }
    body.nh-auth-admin .nh-input:focus {
        border-color: #f59e0b;
        box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.2);
    }
    body.nh-auth-admin .nh-btn-primary {
        background: linear-gradient(135deg, #0b1623 0%, #1b3452 100%);
        border: 1px solid rgba(251, 191, 36, 0.45);
        color: #fbbf24;
        box-shadow: 0 10px 24px rgba(11, 22, 35, 0.28);
    }

    /* 2. AUTHOR LOGIN: Botanical Forest Green + Vibrant Emerald */
    body.nh-auth-author {
        background:
            radial-gradient(circle at 18% 18%, rgba(52, 211, 153, 0.24) 0%, transparent 45%),
            radial-gradient(circle at 82% 82%, rgba(16, 185, 129, 0.22) 0%, transparent 48%),
            linear-gradient(135deg, #032217 0%, #063727 52%, #0c5239 100%);
    }
    body.nh-auth-author::before {
        content: "";
        position: fixed;
        top: 0; left: 0; right: 0;
        height: 4px;
        background: linear-gradient(90deg, #059669 0%, #10b981 50%, #34d399 100%);
        z-index: 2100;
    }
    body.nh-auth-author .nh-auth-shell {
        border-color: rgba(52, 211, 153, 0.35);
    }
    body.nh-auth-author .nh-auth-aside {
        background: linear-gradient(160deg, #052e16 0%, #0a4a33 58%, #146c43 100%);
    }
    body.nh-auth-author .nh-auth-logo {
        background: linear-gradient(135deg, #10b981, #34d399);
        color: #052e16;
    }
    body.nh-auth-author .nh-auth-brand-sub {
        color: #6ee7b7;
    }
    body.nh-auth-author .nh-auth-pill {
        background: rgba(16, 185, 129, 0.22);
        border-color: rgba(52, 211, 153, 0.5);
        color: #a7f3d0;
    }
    body.nh-auth-author .nh-auth-points i {
        background: rgba(16, 185, 129, 0.25);
        color: #34d399;
    }
    body.nh-auth-author .nh-portal-badge {
        background: #d1fae5;
        border: 1px solid #34d399;
        color: #065f46;
    }
    body.nh-auth-author .nh-input-icon {
        color: #059669;
    }
    body.nh-auth-author .nh-btn-primary {
        background: linear-gradient(135deg, #059669 0%, #10b981 100%);
        box-shadow: 0 10px 24px rgba(5, 150, 105, 0.28);
    }

    /* 3. READER LOGIN / REGISTER: Daylight Sky-White + Ocean Blue */
    body.nh-auth-reader {
        background:
            radial-gradient(circle at 12% 18%, rgba(56, 189, 248, 0.25) 0%, transparent 45%),
            radial-gradient(circle at 88% 82%, rgba(14, 165, 233, 0.2) 0%, transparent 48%),
            linear-gradient(135deg, #e0f2fe 0%, #f0f9ff 52%, #ecfeff 100%);
    }
    body.nh-auth-reader::before {
        content: "";
        position: fixed;
        top: 0; left: 0; right: 0;
        height: 4px;
        background: linear-gradient(90deg, #0284c7 0%, #0ea5e9 55%, #38bdf8 100%);
        z-index: 2100;
    }
    body.nh-auth-reader .nh-auth-shell {
        border-color: #bae6fd;
        box-shadow: 0 24px 60px rgba(2, 132, 199, 0.16);
    }
    body.nh-auth-reader .nh-auth-aside {
        background: linear-gradient(155deg, #075985 0%, #0284c7 55%, #0d9488 100%);
    }
    body.nh-auth-reader .nh-auth-logo {
        background: linear-gradient(135deg, #ffffff, #e0f2fe);
        color: #0369a1;
    }
    body.nh-auth-reader .nh-auth-brand-sub {
        color: #bae6fd;
    }
    body.nh-auth-reader .nh-auth-pill {
        background: rgba(255, 255, 255, 0.18);
        border-color: rgba(186, 230, 253, 0.55);
        color: #ffffff;
    }
    body.nh-auth-reader .nh-auth-points i {
        background: rgba(255, 255, 255, 0.18);
        color: #bae6fd;
    }
    body.nh-auth-reader .nh-portal-badge {
        background: #e0f2fe;
        border: 1px solid #7dd3fc;
        color: #0369a1;
    }
    body.nh-auth-reader .nh-auth-heading h2 {
        color: #075985;
    }
    body.nh-auth-reader .nh-auth-heading a {
        color: #0284c7;
    }
    body.nh-auth-reader .nh-input-icon {
        color: #0284c7;
    }
    body.nh-auth-reader .nh-input:focus {
        border-color: #0ea5e9;
        box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.18);
    }
    body.nh-auth-reader .nh-btn-primary {
        background: linear-gradient(135deg, #0284c7 0%, #0ea5e9 100%);
        box-shadow: 0 10px 24px rgba(2, 132, 199, 0.25);
    }

    .nh-auth-aside-copy h1,
    .nh-auth-brand-name {
        font-family: 'Playfair Display', Georgia, serif;
    }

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
        background: rgba(255, 255, 255, 0.16);
        border: 1px solid rgba(255, 255, 255, 0.38);
        color: #ffffff;
        cursor: pointer;
        user-select: none;
        -webkit-user-select: none;
        touch-action: manipulation;
        -webkit-tap-highlight-color: transparent;
        margin-left: 6px;
        vertical-align: middle;
        flex-shrink: 0;
        transition: transform 0.2s ease, background-color 0.2s ease;
    }
    .nh-a-footprint:hover {
        transform: scale(1.08);
        background: rgba(255, 255, 255, 0.28);
    }
</style>
