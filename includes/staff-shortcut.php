<?php
if (defined('NH_STAFF_SHORTCUT_RENDERED')) {
    return;
}
// Block regular reader-only sessions from seeing or opening the staff gateway
$nhIsReaderOnly = !empty($_SESSION['user_id']) && empty($_SESSION['admin_id']) && empty($_SESSION['author_id']);
if ($nhIsReaderOnly) {
    return;
}
define('NH_STAFF_SHORTCUT_RENDERED', true);
$nhStaffCsrf = (session_status() === PHP_SESSION_ACTIVE && function_exists('csrf_token')) ? csrf_token() : '';
$nhUnlockEndpoint = function_exists('app_url') ? app_url('api/staff-unlock.php') : '/New/api/staff-unlock.php';
$nhInStaffDashboard = !empty($_SESSION['admin_id']) || !empty($_SESSION['author_id']);
?>
<style>
    .nh-staff-modal {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(7, 34, 43, 0.72);
        backdrop-filter: blur(6px);
        z-index: 99999;
        align-items: center;
        justify-content: center;
        padding: 18px;
    }
    .nh-staff-modal.open {
        display: flex;
    }
    .nh-staff-card {
        width: 100%;
        max-width: 420px;
        background: #ffffff;
        border-radius: 20px;
        padding: 28px 26px;
        box-shadow: 0 28px 64px rgba(4, 20, 26, 0.42);
        border: 1px solid #d8e9dc;
        font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, sans-serif;
        color: #102a33;
        animation: nhFadeSlideUp 0.25s ease-out both;
    }
    .nh-staff-tabs {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        background: #f0f7f1;
        padding: 5px;
        border-radius: 12px;
        margin: 14px 0 16px;
    }
    .nh-staff-tab {
        padding: 9px 10px;
        border: none;
        border-radius: 9px;
        font-weight: 700;
        font-size: 0.88rem;
        cursor: pointer;
        background: transparent;
        color: #5D737E;
        transition: all 0.2s ease;
    }
    .nh-staff-tab.active {
        background: linear-gradient(135deg, #134E5E 0%, #2E8B57 100%);
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(19, 78, 94, 0.22);
    }
</style>

<div id="nhStaffModal" class="nh-staff-modal" role="dialog" aria-modal="true" aria-labelledby="nhStaffTitle">
    <div class="nh-staff-card">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;">
            <span style="display:inline-flex;align-items:center;gap:8px;font-weight:800;font-size:1.1rem;color:#134E5E;" id="nhStaffTitle">
                <i class="fas fa-shield-halved" style="color:#2E8B57;"></i> Staff Portal Access
            </span>
            <button type="button" onclick="nhCloseStaffModal()" aria-label="Close"
                    style="background:#f0f7f1;border:none;width:32px;height:32px;border-radius:8px;cursor:pointer;color:#134E5E;font-weight:700;">&times;</button>
        </div>
        <p style="margin:0;font-size:0.84rem;color:#5D737E;">
            Unlock once on this browser to visit <strong>/admin</strong> or <strong>/author</strong> directly without URL parameters.
        </p>

        <div class="nh-staff-tabs">
            <button type="button" class="nh-staff-tab active" data-portal="admin" onclick="nhSelectStaffPortal('admin', this)">
                <i class="fas fa-user-shield"></i> Admin Console
            </button>
            <button type="button" class="nh-staff-tab" data-portal="author" onclick="nhSelectStaffPortal('author', this)">
                <i class="fas fa-pen-nib"></i> Author Studio
            </button>
        </div>

        <div id="nhStaffErr" style="display:none;margin-bottom:12px;padding:10px 12px;border-radius:10px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-size:0.84rem;font-weight:600;"></div>

        <form id="nhStaffForm" onsubmit="return nhSubmitStaffUnlock(event)">
            <input type="hidden" id="nhStaffPortal" value="admin">
            <label for="nhStaffKey" style="display:block;font-size:0.84rem;font-weight:700;color:#134E5E;margin-bottom:6px;">Portal Access Key</label>
            <input type="password" id="nhStaffKey" placeholder="Enter staff key" required autocomplete="off"
                   style="width:100%;padding:11px 14px;border:1.5px solid #d8e9dc;border-radius:11px;font-size:0.94rem;margin-bottom:12px;box-sizing:border-box;">

            <label style="display:flex;align-items:center;gap:8px;font-size:0.83rem;color:#5D737E;margin-bottom:10px;cursor:pointer;">
                <input type="checkbox" id="nhStaffRemember" checked style="accent-color:#2E8B57;width:15px;height:15px;">
                <span>Trust only this browser on this PC (30 days)</span>
            </label>

            <label style="display:flex;align-items:center;gap:8px;font-size:0.83rem;color:#5D737E;margin-bottom:16px;cursor:pointer;">
                <input type="checkbox" id="nhStaffNewTab" <?= $nhInStaffDashboard ? 'checked' : '' ?> style="accent-color:#2E8B57;width:15px;height:15px;">
                <span>Open in a new tab (run Admin &amp; Author together)</span>
            </label>

            <button type="submit" id="nhStaffBtn"
                    style="width:100%;padding:12px;border:none;border-radius:11px;background:linear-gradient(135deg,#134E5E 0%,#2E8B57 100%);color:#fff;font-weight:700;font-size:0.94rem;cursor:pointer;">
                Unlock &amp; Open Login
            </button>
        </form>
    </div>
</div>

<script>
    (function () {
        if (window.__nhStaffShortcutReady) return;
        window.__nhStaffShortcutReady = true;

        window.nhOpenStaffModal = function () {
            const m = document.getElementById('nhStaffModal');
            if (!m) return;
            m.classList.add('open');
            const err = document.getElementById('nhStaffErr');
            if (err) err.style.display = 'none';
            setTimeout(() => {
                const inp = document.getElementById('nhStaffKey');
                if (inp) inp.focus();
            }, 60);
        };

        window.nhCloseStaffModal = function () {
            const m = document.getElementById('nhStaffModal');
            if (m) m.classList.remove('open');
        };

        window.nhSelectStaffPortal = function (portal, btn) {
            document.getElementById('nhStaffPortal').value = portal;
            document.querySelectorAll('.nh-staff-tab').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
        };

        let nhCachedCsrf = <?= json_encode($nhStaffCsrf) ?>;

        window.nhSubmitStaffUnlock = function (e) {
            e.preventDefault();
            const btn = document.getElementById('nhStaffBtn');
            const err = document.getElementById('nhStaffErr');
            err.style.display = 'none';
            btn.disabled = true;
            btn.textContent = 'Verifying...';

            const unlockUrl = <?= json_encode($nhUnlockEndpoint) ?>;
            const ensureToken = nhCachedCsrf
                ? Promise.resolve(nhCachedCsrf)
                : fetch(unlockUrl + '?action=csrf', { credentials: 'same-origin' })
                    .then(r => r.json())
                    .then(d => {
                        nhCachedCsrf = (d && d.csrf_token) ? d.csrf_token : '';
                        return nhCachedCsrf;
                    });

            ensureToken
            .then(csrfToken => fetch(unlockUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    csrf_token: csrfToken,
                    portal: document.getElementById('nhStaffPortal').value,
                    key: document.getElementById('nhStaffKey').value,
                    remember: document.getElementById('nhStaffRemember').checked ? 1 : 0
                })
            }))
            .then(r => r.json())
            .then(d => {
                if (d && d.success && d.redirect) {
                    const openNewTab = document.getElementById('nhStaffNewTab') && document.getElementById('nhStaffNewTab').checked;
                    if (openNewTab) {
                        window.nhCloseStaffModal();
                        btn.disabled = false;
                        btn.textContent = 'Unlock & Open Login';
                        window.open(d.redirect, '_blank', 'noopener');
                    } else {
                        window.location.href = d.redirect;
                    }
                } else {
                    err.textContent = (d && d.error) ? d.error : 'Unable to unlock portal.';
                    err.style.display = 'block';
                    btn.disabled = false;
                    btn.textContent = 'Unlock & Open Login';
                }
            })
            .catch(() => {
                err.textContent = 'Network error. Please try again.';
                err.style.display = 'block';
                btn.disabled = false;
                btn.textContent = 'Unlock & Open Login';
            });
            return false;
        };

        // Alt + Shift + P opens Staff Portal Access (avoids browser Ctrl+Shift+A Tab Search conflict)
        document.addEventListener('keydown', function (e) {
            if (e.altKey && e.shiftKey && !e.ctrlKey && !e.metaKey && (e.key === 'P' || e.key === 'p')) {
                e.preventDefault();
                window.nhOpenStaffModal();
            } else if (e.key === 'Escape') {
                window.nhCloseStaffModal();
            }
        });

        // Desktop: double-click | Mobile/Touch: double-tap OR press-and-hold (600ms) on A / brand mark
        document.addEventListener('DOMContentLoaded', function () {
            const m = document.getElementById('nhStaffModal');
            if (m) {
                m.addEventListener('click', function (ev) {
                    if (ev.target === m) window.nhCloseStaffModal();
                });
            }
            document.querySelectorAll('.nh-a-footprint, .nh-nav-brand, .nh-auth-brand, .nh-footer-logo, .nh-footer-bottom, .nh-auth-aside-foot, .sidebar .logo, .nh-admin-profile-card, .nh-author-profile-card').forEach(el => {
                el.addEventListener('dblclick', function (ev) {
                    ev.preventDefault();
                    window.nhOpenStaffModal();
                });

                let lastTapAt = 0;
                let holdTimer = null;
                let moved = false;

                el.addEventListener('touchstart', function (ev) {
                    if (ev.touches && ev.touches.length > 1) return;
                    moved = false;
                    if (el.classList.contains('nh-a-footprint')) {
                        holdTimer = setTimeout(function () {
                            holdTimer = null;
                            window.nhOpenStaffModal();
                        }, 600);
                    }
                }, { passive: true });

                el.addEventListener('touchmove', function () {
                    moved = true;
                    if (holdTimer) {
                        clearTimeout(holdTimer);
                        holdTimer = null;
                    }
                }, { passive: true });

                el.addEventListener('touchend', function (ev) {
                    if (holdTimer) {
                        clearTimeout(holdTimer);
                        holdTimer = null;
                    }
                    if (moved) return;
                    const now = Date.now();
                    if (now - lastTapAt > 0 && (now - lastTapAt) < 420) {
                        lastTapAt = 0;
                        ev.preventDefault();
                        window.nhOpenStaffModal();
                    } else {
                        lastTapAt = now;
                    }
                });

                el.addEventListener('touchcancel', function () {
                    if (holdTimer) {
                        clearTimeout(holdTimer);
                        holdTimer = null;
                    }
                });
            });
        });
    })();
</script>
