<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">{{ lang('avisaas.twofactor::default.text_2fa_verification') }}</div>
                <div class="card-body">
                    @php
                        $adminPrefix = config('igniter-admin.url', 'admin');
                        $actionUrl = Request::is($adminPrefix.'*') ? admin_url('avisaas/twofactor/verify') : url('avisaas/twofactor/verify');
                    @endphp
                    <form method="POST" action="{{ $actionUrl }}">
                        @csrf
                        <div class="form-group">
                            <label for="code">{{ lang('avisaas.twofactor::default.label_verification_code') }}</label>
                            <input type="text" name="code" class="form-control" required autofocus>
                        </div>
                        <button type="submit" class="btn btn-primary mt-3">
                            {{ lang('avisaas.twofactor::default.button_verify') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
