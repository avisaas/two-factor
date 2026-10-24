@php
    $pkgInstalled = empty($packageMissing);
@endphp

<div class="row justify-content-center mt-4 mb-5">
    <div class="col-md-9 col-lg-7">

                @if(session('success'))
            <div class="alert alert-success mb-3">{{ session('success') }}</div>
        @endif

                <div class="card shadow-sm mb-4">
            <div class="card-header d-flex align-items-center py-3">
                <i class="fa fa-list-check fa-lg me-2 text-secondary"></i>
                <h5 class="mb-0">Requirements</h5>
            </div>
            <div class="card-body p-0">
                <table class="table table-borderless mb-0">
                    <tbody>
                        <tr class="align-middle">
                            <td class="py-3 px-4">
                                <strong>pragmarx/google2fa-laravel</strong>
                                <small class="text-muted d-block">TOTP / Google Authenticator engine</small>
                            </td>
                            <td class="py-3 px-4 text-end">
                                <div id="tf-pkg-badge">
                                    @if($pkgInstalled)
                                        <span class="badge bg-success fs-6">
                                            <i class="fa fa-check-circle me-1"></i>Installed
                                        </span>
                                    @else
                                        <span class="badge bg-danger fs-6">
                                            <i class="fa fa-times-circle me-1"></i>Not installed
                                        </span>
                                    @endif
                                </div>

                                @if(!$pkgInstalled)
                                <div class="mt-2" id="tf-install-btn">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-primary"
                                        data-request="onInstallPackage"
                                        data-attach-loading=""
                                    >
                                        <i class="fa fa-download fa-fw"></i> Install package
                                    </button>
                                </div>
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>

                                <div id="tf-install-output" class="px-4 pb-3"></div>
            </div>
        </div>

                @if($pkgInstalled)
        <div class="card shadow-sm" id="tf-setup-card">
            <div class="card-header d-flex align-items-center py-3">
                <i class="fa fa-shield-alt fa-lg text-primary me-2"></i>
                <h4 class="mb-0">Set Up Google Authenticator</h4>
            </div>

            <div class="card-body px-4 py-4">

                                <div class="d-flex mb-4">
                    <div class="me-3 flex-shrink-0">
                        <span class="badge bg-primary rounded-circle"
                              style="width:28px;height:28px;line-height:20px;font-size:.9rem">1</span>
                    </div>
                    <div>
                        <h5 class="mb-1">Install an authenticator app</h5>
                        <p class="text-muted mb-0" style="font-size:.9rem">
                            Download one of these free apps on your phone:
                            <strong>Google Authenticator</strong>,
                            <strong>Authy</strong>, or
                            <strong>1Password</strong>.
                        </p>
                    </div>
                </div>

                <hr class="my-3">

                                <div class="d-flex mb-4">
                    <div class="me-3 flex-shrink-0">
                        <span class="badge bg-primary rounded-circle"
                              style="width:28px;height:28px;line-height:20px;font-size:.9rem">2</span>
                    </div>
                    <div class="w-100">
                        <h5 class="mb-2">Scan this QR code</h5>
                        <p class="text-muted mb-3" style="font-size:.9rem">
                            Open your authenticator app, tap <strong>+</strong> or <strong>Add account</strong>,
                            then scan the QR code below.
                        </p>

                        <div class="text-center">
                            <div class="d-inline-block p-3 bg-white border rounded" style="line-height:0">
                                <img
                                    src="{{ $qrCodeImage }}"
                                    alt="QR Code for {{ config('app.name') }}"
                                    width="220"
                                    height="220"
                                >
                            </div>

                            <div class="mt-3">
                                <p class="text-muted mb-1" style="font-size:.82rem">
                                    Can't scan? Enter this key manually:
                                </p>
                                <div class="d-inline-block bg-light border rounded px-3 py-2">
                                    <code style="font-size:1.05rem;letter-spacing:.18em;word-spacing:.4em">
                                        {{ strtoupper(implode(' ', str_split($secret, 4))) }}
                                    </code>
                                </div>
                                <p class="text-muted mt-1 mb-0" style="font-size:.78rem">
                                    Account: <strong>{{ $user->email }}</strong>
                                    &nbsp;·&nbsp; Type: <strong>Time-based (TOTP)</strong>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <hr class="my-3">

                                <div class="d-flex">
                    <div class="me-3 flex-shrink-0">
                        <span class="badge bg-primary rounded-circle"
                              style="width:28px;height:28px;line-height:20px;font-size:.9rem">3</span>
                    </div>
                    <div class="w-100">
                        <h5 class="mb-1">Verify the code</h5>
                        <p class="text-muted mb-3" style="font-size:.9rem">
                            Enter the 6-digit code shown in your authenticator app to confirm setup.
                        </p>

                        <form method="POST" action="{{ admin_url('avisaas/twofactor/verify') }}">
                            @csrf
                            <input type="hidden" name="_source" value="setup">
                            <div class="d-flex align-items-center gap-3 flex-wrap">
                                <input
                                    type="text"
                                    name="code"
                                    class="form-control form-control-lg text-center fw-bold"
                                    placeholder="000 000"
                                    maxlength="6"
                                    inputmode="numeric"
                                    pattern="[0-9]*"
                                    autocomplete="one-time-code"
                                    autofocus
                                    required
                                    style="max-width:160px;letter-spacing:.3em;font-size:1.4rem"
                                >
                                <button type="submit" class="btn btn-primary btn-lg px-4">
                                    <i class="fa fa-check-circle fa-fw"></i>&nbsp; Verify &amp; Enable
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
            @if($user->two_factor_enabled && $user->two_factor_secret)
            <div class="card-footer text-center py-2">
                <small class="text-muted">
                    Lost your phone or need a new QR code?&ensp;
                    <a
                        href="{{ admin_url('avisaas/twofactor/setup?regenerate=1') }}"
                        onclick="return confirm('This will invalidate your existing authenticator entry. You will need to re-scan a new QR code. Continue?')"
                        class="text-danger"
                    >
                        <i class="fa fa-sync-alt fa-fw"></i> Reset &amp; generate new code
                    </a>
                </small>
            </div>
            @endif

        </div>        @endif

        <p class="text-center text-muted mt-3" style="font-size:.85rem">
            <a href="{{ admin_url('dashboard') }}">
                <i class="fa fa-arrow-left fa-fw"></i> Back to dashboard
            </a>
        </p>

    </div>
</div>

<script>
$(document).on('ajaxDone', '[data-request="onInstallPackage"]', function (e, ctx, data) {
    if (data && data.installed) {
        setTimeout(function () {
            window.location.href = '{{ admin_url('avisaas/twofactor/setup') }}';
        }, 1800);
    }
});
</script>
