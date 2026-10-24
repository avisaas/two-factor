@php
    $pending2fa     = session()->has('2fa_pending_user_id');
    $pendingType    = session('2fa_pending_type', 'mail');
    $twoFaEnabled   = \Avisaas\TwoFactor\Models\Settings::get('enable_2fa', false);
@endphp

<div class="container-fluid">
    <div class="login-container">
        <div class="card">
            <div class="card-body">

                @if($pending2fa && $twoFaEnabled)
                                {!! form_open([
                    'id'           => 'edit-form',
                    'role'         => 'form',
                    'method'       => 'POST',
                    'data-request' => 'onTwoFaVerify',
                    'data-request-flash' => 'true',
                ]) !!}
                    <h3 class="mb-2">Two-Step Verification</h3>
                    <p class="text-muted mb-4" style="font-size:.9rem">
                        @if($pendingType === 'google')
                            Enter the code from your authenticator app.
                        @else
                            A verification code was sent to your
                            {{ $pendingType === 'phone' ? 'phone' : 'email' }}.
                        @endif
                    </p>

                    <div class="form-group mb-0">
                        <label for="input-2fa-code" class="form-label">Verification Code</label>
                        <input
                            name="code"
                            type="text"
                            id="input-2fa-code"
                            class="form-control"
                            placeholder="Enter 6-digit code"
                            autocomplete="one-time-code"
                            inputmode="numeric"
                            pattern="[0-9]*"
                            maxlength="6"
                            autofocus
                        />
                        {!! form_error('code', '<span class="text-danger">', '</span>') !!}
                    </div>

                    <div class="form-group mt-3">
                        <button
                            type="submit"
                            class="btn btn-primary btn-block"
                            data-attach-loading=""
                        >
                            <i class="fa fa-shield fa-fw"></i>&nbsp;&nbsp;Verify &amp; Sign In
                        </button>
                    </div>

                    @if($pendingType !== 'google')
                    <div class="form-group">
                        <p class="text-center" style="font-size:.85rem">
                            <a id="tf-resend-btn" href="#" data-request="onTwoFaResend" data-attach-loading="">
                                Resend code
                            </a>
                            &nbsp;·&nbsp;
                            <a href="{{ admin_url('login') }}?cancel2fa=1" id="tf-cancel-btn">
                                Back to login
                            </a>
                        </p>
                    </div>
                    @else
                    <div class="form-group">
                        <p class="text-center" style="font-size:.85rem">
                            <a href="{{ admin_url('login') }}?cancel2fa=1">
                                Back to login
                            </a>
                        </p>
                    </div>
                    @endif

                {!! form_close() !!}

                <script>
                $(function () {
                    var pending = false;
                    $('#edit-form').on('ajaxSetup', function (e) {
                        if (pending) { e.preventDefault(); return false; }
                        pending = true;
                    }).on('ajaxFail', function () {
                        pending = false;
                    });
                });

                (function () {
                    var COOLDOWN = 60;
                    var KEY = 'tf_code_sent_at';

                    function secondsLeft() {
                        var t = parseInt(localStorage.getItem(KEY) || '0', 10);
                        return t ? Math.max(0, COOLDOWN - Math.floor((Date.now() - t) / 1000)) : 0;
                    }

                    function runCountdown(el) {
                        el.style.pointerEvents = 'none';
                        el.style.opacity = '0.5';
                        var timer = setInterval(function () {
                            var s = secondsLeft();
                            if (s <= 0) {
                                clearInterval(timer);
                                el.textContent = 'Resend code';
                                el.style.pointerEvents = '';
                                el.style.opacity = '';
                            } else {
                                el.textContent = 'Resend in ' + s + 's';
                            }
                        }, 1000);
                        var s = secondsLeft();
                        if (s > 0) el.textContent = 'Resend in ' + s + 's';
                    }

                    document.addEventListener('DOMContentLoaded', function () {
                        var el = document.getElementById('tf-resend-btn');
                        if (!el) return;

                        if (!localStorage.getItem(KEY)) {
                            localStorage.setItem(KEY, Date.now().toString());
                        }
                        if (secondsLeft() > 0) runCountdown(el);

                        el.addEventListener('click', function () {
                            localStorage.setItem(KEY, Date.now().toString());
                            setTimeout(function () { runCountdown(el); }, 200);
                        });

                        var cancel = document.getElementById('tf-cancel-btn');
                        if (cancel) cancel.addEventListener('click', function () {
                            localStorage.removeItem(KEY);
                        });
                    });
                })();
                </script>

                @else
                                {!! form_open([
                    'id'           => 'edit-form',
                    'role'         => 'form',
                    'method'       => 'POST',
                    'data-request' => 'onLogin',
                ]) !!}
                    <h3 class="mb-4">@lang('igniter.user::default.login.text_title')</h3>
                    <div class="form-group mb-0">
                        <label for="input-email" class="form-label">
                            @lang('igniter.user::default.login.label_email')
                        </label>
                        <input name="email" type="email" id="input-email" class="form-control"/>
                        {!! form_error('email', '<span class="text-danger">', '</span>') !!}
                    </div>
                    <div class="form-group">
                        <label for="input-password" class="form-label">
                            @lang('igniter.user::default.login.label_password')
                        </label>
                        <input name="password" type="password" id="input-password" class="form-control"/>
                        {!! form_error('password', '<span class="text-danger">', '</span>') !!}
                    </div>
                    <div class="form-group">
                        <button
                            type="submit"
                            class="btn btn-primary btn-block"
                            data-attach-loading=""
                        >
                            <i class="fa fa-sign-in fa-fw"></i>&nbsp;&nbsp;&nbsp;@lang('igniter.user::default.login.button_login')
                        </button>
                    </div>
                    <div class="form-group">
                        <p class="reset-password text-right">
                            <a href="{{ admin_url('login/reset') }}">
                                @lang('igniter.user::default.login.text_forgot_password')
                            </a>
                        </p>
                    </div>
                {!! form_close() !!}
                @endif

            </div>
        </div>
    </div>
</div>
