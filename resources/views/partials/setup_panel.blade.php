@php
    $settings   = \Avisaas\TwoFactor\Models\Settings::instance();
    $sec        = $settings->getSecurityStatus();

    $migOk      = $sec['migrations_run']      ?? false;
    $tfaEnabled = $sec['2fa_enabled']          ?? false;
    $appKeyOk   = $sec['app_key_set']          ?? false;
    $debugOff   = $sec['debug_off']            ?? false;
    $providerOk = $sec['provider_configured']  ?? false;
    $httpsOk    = $sec['https']                ?? false;
    $cacheOk    = $sec['cache_ok']             ?? false;

    $sensitiveOk    = $sec['sensitive_files_blocked'] ?? false;
    $composerOk     = $sec['composer_blocked']         ?? false;
    $doubleExtOk    = $sec['double_ext_blocked']       ?? false;
    $trailingSlash  = $sec['trailing_slash_301']        ?? false;
    $xframeOk       = $sec['xframe']                   ?? false;
    $cspOk          = $sec['csp']                      ?? false;
    $nosniffOk      = $sec['nosniff']                  ?? false;
    $referrerOk     = $sec['referrer_policy']           ?? false;
    $permissionsOk  = $sec['permissions_policy']        ?? false;
    $xPoweredByOk   = $sec['xpoweredby_removed']        ?? false;
    $storageOk      = $sec['storage_php_blocked']       ?? false;
    $installerOk    = $sec['installer_locked']          ?? false;

    $allGreen = !in_array(false, $sec, true);
@endphp

<style>
.tf-setup { font-family: inherit; }
[data-bs-theme="dark"] .tf-setup { --tf-surface:var(--at-surface,var(--bs-body-bg)); --tf-line:var(--bs-border-color); --tf-soft:var(--bs-tertiary-bg); --tf-muted:var(--bs-secondary-color);
    --tf-ok-bg:var(--bs-success-bg-subtle); --tf-ok:var(--bs-success-text-emphasis); --tf-warn-bg:var(--bs-warning-bg-subtle); --tf-warn:var(--bs-warning-text-emphasis); --tf-err-bg:var(--bs-danger-bg-subtle); --tf-err:var(--bs-danger-text-emphasis); }
.tf-setup .tf-card { background:var(--tf-surface,#fff); border:1px solid var(--tf-line,#e2e8f0); border-radius:8px; margin-bottom:1rem; overflow:hidden; }
.tf-setup .tf-card-head { padding:.75rem 1rem; border-bottom:1px solid var(--tf-line,#e2e8f0); font-weight:600; display:flex; align-items:center; gap:.6rem; background:var(--tf-soft,#f8fafc); }
.tf-setup .tf-card-body { padding:1rem; }
.tf-setup .tf-grid { display:grid; grid-template-columns:1fr 1fr; gap:.25rem 1.5rem; }
@media(max-width:600px){ .tf-setup .tf-grid { grid-template-columns:1fr; } }
.tf-setup .tf-row { display:flex; align-items:center; gap:.75rem; padding:.32rem 0; border-bottom:1px solid var(--tf-soft,#f8fafc); font-size:.87rem; }
.tf-setup .tf-row:last-child { border:none; }
.tf-setup .tf-label { flex:1; }
.tf-setup .ok   { background:var(--tf-ok-bg,#dcfce7); color:var(--tf-ok,#166534); padding:.13rem .5rem; border-radius:99px; font-size:.74rem; font-weight:600; white-space:nowrap; }
.tf-setup .warn { background:var(--tf-warn-bg,#fef3c7); color:var(--tf-warn,#92400e); padding:.13rem .5rem; border-radius:99px; font-size:.74rem; font-weight:600; white-space:nowrap; }
.tf-setup .err  { background:var(--tf-err-bg,#fee2e2); color:var(--tf-err,#991b1b); padding:.13rem .5rem; border-radius:99px; font-size:.74rem; font-weight:600; white-space:nowrap; }
.tf-setup .tf-step-desc { color:var(--tf-muted,#64748b); font-size:.85rem; margin:0 0 .7rem; }
.tf-setup .tf-out { background:#0f172a; color:#94a3b8; border-radius:6px; padding:.75rem; font-family:monospace; font-size:.78rem; white-space:pre-wrap; max-height:200px; overflow-y:auto; margin-top:.6rem; display:none; }
.tf-setup .tf-out.show { display:block; }
.tf-setup .tf-msg { padding:.6rem .9rem; border-radius:6px; margin-top:.6rem; font-size:.86rem; display:none; }
.tf-setup .tf-msg.show { display:block; }
.tf-setup .tf-msg.s { background:var(--tf-ok-bg,#dcfce7); color:var(--tf-ok,#166534); border-left:3px solid #22c55e; }
.tf-setup .tf-msg.e { background:var(--tf-err-bg,#fee2e2); color:var(--tf-err,#991b1b); border-left:3px solid #ef4444; }
.tf-setup .tf-badge-all-ok  { background:var(--tf-ok-bg,#dcfce7); color:var(--tf-ok,#166534); padding:.4rem 1rem; border-radius:6px; font-weight:600; display:inline-flex; align-items:center; gap:.5rem; }
.tf-setup .tf-badge-issues  { background:var(--tf-warn-bg,#fef3c7); color:var(--tf-warn,#92400e); padding:.4rem 1rem; border-radius:6px; font-weight:600; display:inline-flex; align-items:center; gap:.5rem; }
.tf-setup .tf-section-label { font-size:.75rem; font-weight:700; text-transform:uppercase; color:#94a3b8; letter-spacing:.05em; margin:.7rem 0 .3rem; }
</style>

<div class="tf-setup">

        <div class="tf-card">
        <div class="tf-card-head">
            <i class="fa fa-shield-halved" style="color:#3b82f6"></i>
            Security Overview
        </div>
        <div class="tf-card-body">
            @if($allGreen)
                <div class="tf-badge-all-ok mb-3">
                    <i class="fa fa-circle-check"></i> All security checks passed
                </div>
            @else
                <div class="tf-badge-issues mb-3">
                    <i class="fa fa-triangle-exclamation"></i> Some items need attention — see below
                </div>
            @endif

                        <p class="tf-section-label">2FA &amp; Application</p>
            <div class="tf-grid">
                <div class="tf-row">
                    <span class="tf-label">Database migrations applied</span>
                    @if($migOk) <span class="ok"><i class="fa fa-check"></i> Yes</span>
                    @else       <span class="err"><i class="fa fa-xmark"></i> Run Step 1</span> @endif
                </div>
                <div class="tf-row">
                    <span class="tf-label">2FA globally enabled</span>
                    @if($tfaEnabled) <span class="ok"><i class="fa fa-check"></i> Yes</span>
                    @else            <span class="warn"><i class="fa fa-triangle-exclamation"></i> Disabled</span> @endif
                </div>
                <div class="tf-row">
                    <span class="tf-label">Mail / SMS provider configured</span>
                    @if($providerOk) <span class="ok"><i class="fa fa-check"></i> Yes</span>
                    @else            <span class="warn"><i class="fa fa-triangle-exclamation"></i> Configure in SMS tab</span> @endif
                </div>
                <div class="tf-row">
                    <span class="tf-label">APP_KEY set</span>
                    @if($appKeyOk) <span class="ok"><i class="fa fa-check"></i> Yes</span>
                    @else          <span class="err"><i class="fa fa-xmark"></i> php artisan key:generate</span> @endif
                </div>
                <div class="tf-row">
                    <span class="tf-label">Debug mode disabled (APP_DEBUG)</span>
                    @if($debugOff) <span class="ok"><i class="fa fa-check"></i> Off</span>
                    @else          <span class="warn"><i class="fa fa-triangle-exclamation"></i> On — disable in production</span> @endif
                </div>
                <div class="tf-row">
                    <span class="tf-label">HTTPS in APP_URL</span>
                    @if($httpsOk) <span class="ok"><i class="fa fa-check"></i> Yes</span>
                    @else         <span class="warn"><i class="fa fa-triangle-exclamation"></i> Using HTTP</span> @endif
                </div>
                <div class="tf-row">
                    <span class="tf-label">Cache driver (not array/null)</span>
                    @if($cacheOk) <span class="ok"><i class="fa fa-check"></i> {{ config('cache.default') }}</span>
                    @else         <span class="warn"><i class="fa fa-triangle-exclamation"></i> {{ config('cache.default') }} — won't persist</span> @endif
                </div>
            </div>

                        <p class="tf-section-label" style="margin-top:1rem">HTTP &amp; Server Hardening</p>
            <div class="tf-grid">
                <div class="tf-row">
                    <span class="tf-label">Sensitive files blocked (.env, .sql, .log…)</span>
                    @if($sensitiveOk) <span class="ok"><i class="fa fa-check"></i> Yes</span>
                    @else             <span class="err"><i class="fa fa-xmark"></i> Run Step 2</span> @endif
                </div>
                <div class="tf-row">
                    <span class="tf-label">Composer files blocked</span>
                    @if($composerOk) <span class="ok"><i class="fa fa-check"></i> Yes</span>
                    @else            <span class="err"><i class="fa fa-xmark"></i> Run Step 2</span> @endif
                </div>
                <div class="tf-row">
                    <span class="tf-label">Double-extension uploads blocked (shell.php.jpg)</span>
                    @if($doubleExtOk) <span class="ok"><i class="fa fa-check"></i> Yes</span>
                    @else             <span class="err"><i class="fa fa-xmark"></i> Run Step 2</span> @endif
                </div>
                <div class="tf-row">
                    <span class="tf-label">Storage: PHP execution blocked</span>
                    @if($storageOk) <span class="ok"><i class="fa fa-check"></i> Yes</span>
                    @else           <span class="err"><i class="fa fa-xmark"></i> Run Step 2</span> @endif
                </div>
                <div class="tf-row">
                    <span class="tf-label">X-Frame-Options: SAMEORIGIN</span>
                    @if($xframeOk) <span class="ok"><i class="fa fa-check"></i> Yes</span>
                    @else          <span class="err"><i class="fa fa-xmark"></i> Run Step 2</span> @endif
                </div>
                <div class="tf-row">
                    <span class="tf-label">Content-Security-Policy header</span>
                    @if($cspOk) <span class="ok"><i class="fa fa-check"></i> Yes</span>
                    @else       <span class="warn"><i class="fa fa-triangle-exclamation"></i> Add manually (complex)</span> @endif
                </div>
                <div class="tf-row">
                    <span class="tf-label">X-Content-Type-Options: nosniff</span>
                    @if($nosniffOk) <span class="ok"><i class="fa fa-check"></i> Yes</span>
                    @else           <span class="err"><i class="fa fa-xmark"></i> Run Step 2</span> @endif
                </div>
                <div class="tf-row">
                    <span class="tf-label">Referrer-Policy: strict-origin-when-cross-origin</span>
                    @if($referrerOk) <span class="ok"><i class="fa fa-check"></i> Yes</span>
                    @else            <span class="err"><i class="fa fa-xmark"></i> Run Step 2</span> @endif
                </div>
                <div class="tf-row">
                    <span class="tf-label">Permissions-Policy (camera/mic/geo disabled)</span>
                    @if($permissionsOk) <span class="ok"><i class="fa fa-check"></i> Yes</span>
                    @else               <span class="err"><i class="fa fa-xmark"></i> Run Step 2</span> @endif
                </div>
                <div class="tf-row">
                    <span class="tf-label">X-Powered-By header removed</span>
                    @if($xPoweredByOk) <span class="ok"><i class="fa fa-check"></i> Yes</span>
                    @else              <span class="err"><i class="fa fa-xmark"></i> Run Step 2</span> @endif
                </div>
                <div class="tf-row">
                    <span class="tf-label">Trailing slash → 301 redirect</span>
                    @if($trailingSlash) <span class="ok"><i class="fa fa-check"></i> Yes</span>
                    @else               <span class="warn"><i class="fa fa-triangle-exclamation"></i> Not configured</span> @endif
                </div>
                <div class="tf-row">
                    <span class="tf-label">Installer directory locked</span>
                    @if($installerOk) <span class="ok"><i class="fa fa-check"></i> Yes</span>
                    @else             <span class="err"><i class="fa fa-xmark"></i> Run Step 2</span> @endif
                </div>
            </div>
        </div>
    </div>

        <div class="tf-card">
        <div class="tf-card-head">
            <span style="background:#3b82f6;color:#fff;width:22px;height:22px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;flex-shrink:0">0</span>
            Clear Caches
        </div>
        <div class="tf-card-body">
            <p class="tf-step-desc">Run first after any update or FTP upload. Clears route, config, view, and application caches.</p>
            <button type="button" class="btn btn-info btn-sm"
                data-request="onSetupClearCache"
                data-progress-indicator="Clearing..."
                data-request-success="tfSetupSuccess('cc', data); setTimeout(()=>location.reload(),1200)"
                data-request-error="tfSetupError('cc', data)">
                <i class="fa fa-broom"></i> Clear All Caches
            </button>
            <div id="tf-out-cc" class="tf-out"></div>
            <div id="tf-msg-cc" class="tf-msg"></div>
        </div>
    </div>

        <div class="tf-card">
        <div class="tf-card-head">
            <span style="background:#3b82f6;color:#fff;width:22px;height:22px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;flex-shrink:0">1</span>
            Run Database Migrations
            @if($migOk) &nbsp;<span class="ok" style="font-size:.75rem">Already applied</span> @endif
        </div>
        <div class="tf-card-body">
            <p class="tf-step-desc">
                Adds <code>two_factor_enabled</code>, <code>two_factor_type</code>, <code>two_factor_secret</code>, and
                <code>two_factor_verified_at</code> columns to <code>admin_users</code> and <code>customers</code>.
                Safe to run multiple times.
            </p>
            <button type="button" class="btn btn-success btn-sm"
                data-request="onSetupRunMigrations"
                data-progress-indicator="Running migrations..."
                data-request-success="tfSetupSuccess('mg', data); setTimeout(()=>location.reload(),1500)"
                data-request-error="tfSetupError('mg', data)">
                <i class="fa fa-database"></i> Run Migrations
            </button>
            <div id="tf-out-mg" class="tf-out"></div>
            <div id="tf-msg-mg" class="tf-msg"></div>
        </div>
    </div>

        <div class="tf-card">
        <div class="tf-card-head">
            <span style="background:#3b82f6;color:#fff;width:22px;height:22px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;flex-shrink:0">2</span>
            Apply Security Measures
        </div>
        <div class="tf-card-body">
            <p class="tf-step-desc">
                Automatically applies the security measures shown in the overview above.
                Adds security headers to <code>public/.htaccess</code>, blocks PHP execution in writable
                directories, and locks the installer if present. Safe to run multiple times.
            </p>
            <button type="button" class="btn btn-warning btn-sm"
                data-request="onSetupApplySecurity"
                data-progress-indicator="Applying security measures..."
                data-request-success="tfSetupSuccess('sec', data); setTimeout(()=>location.reload(),1800)"
                data-request-error="tfSetupError('sec', data)">
                <i class="fa fa-lock"></i> Apply Security Measures
            </button>
            <div id="tf-out-sec" class="tf-out"></div>
            <div id="tf-msg-sec" class="tf-msg"></div>
        </div>
    </div>

</div>

<script>
function tfSetupSuccess(key, data) {
    var out = document.getElementById('tf-out-' + key);
    var msg = document.getElementById('tf-msg-' + key);
    if (data && data.output) { out.textContent = data.output; out.classList.add('show'); }
    msg.textContent = (data && data.message) ? data.message : 'Done.';
    msg.className = 'tf-msg show s';
}
function tfSetupError(key, data) {
    var msg = document.getElementById('tf-msg-' + key);
    msg.textContent = (data && data.responseJSON && data.responseJSON.message)
        ? data.responseJSON.message : 'An error occurred.';
    msg.className = 'tf-msg show e';
}
</script>
