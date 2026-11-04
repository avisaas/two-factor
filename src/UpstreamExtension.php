<?php

namespace Avisaas\TwoFactor;

use Avisaas\TwoFactor\Classes\InstallReport;
use Avisaas\TwoFactor\Classes\TwoFactorManager;
use Avisaas\TwoFactor\Http\Middleware\TwoFactorAuthentication;
use Avisaas\TwoFactor\Models\Settings;
use Igniter\System\Classes\BaseExtension;
use Igniter\User\Facades\AdminAuth;
use Igniter\User\Models\Customer;
use Igniter\User\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;

class UpstreamExtension extends BaseExtension
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/avisaas-twofactor.php', 'avisaas-twofactor');

        
        $this->callAfterResolving('view', function ($factory) {
            $factory->prependNamespace(
                'igniter.user',
                __DIR__ . '/../resources/views'
            );
        });

        
        $this->app['router']->pushMiddlewareToGroup('igniter', TwoFactorAuthentication::class);
    }

    public function boot(): void
    {
        
        app(\Illuminate\Contracts\Debug\ExceptionHandler::class)->renderable(
            function (\Illuminate\Http\Exceptions\ThrottleRequestsException $e, \Illuminate\Http\Request $request) {
                if (!$request->ajax()) return null;
                $retryAfter = (int) ($e->getHeaders()['Retry-After'] ?? 60);
                $msg = $retryAfter > 0
                    ? "Too many attempts. Please wait {$retryAfter} second".($retryAfter !== 1 ? 's' : '')." before trying again."
                    : 'Too many attempts. Please try again later.';
                return response()->json(['X_IGNITER_ERROR_MESSAGE' => $msg], 406);
            }
        );

        
        User::extend(function ($model) {
            $model->mergeFillable([
                'two_factor_enabled',
                'two_factor_type',
                'two_factor_secret',
                'two_factor_verified_at',
            ]);
            $model->mergeCasts(['two_factor_enabled' => 'boolean']);

            $model->bindEvent('model.beforeSave', function () use ($model) {
                if (request()->has('User.two_factor_enabled')) {
                    $model->two_factor_enabled = request()->input('User.two_factor_enabled');
                    $model->two_factor_type    = request()->input('User.two_factor_type');
                }
            });
        });

        
        Customer::extend(function ($model) {
            $model->mergeFillable([
                'two_factor_enabled',
                'two_factor_type',
                'two_factor_secret',
                'two_factor_verified_at',
            ]);
            $model->mergeCasts(['two_factor_enabled' => 'boolean']);

            $model->bindEvent('model.beforeSave', function () use ($model) {
                if (request()->has('Customer.two_factor_enabled')) {
                    $model->two_factor_enabled = request()->input('Customer.two_factor_enabled');
                    $model->two_factor_type    = request()->input('Customer.two_factor_type');
                }
            });
        });

        
        Event::listen('admin.form.extendFields', function ($widget) {
            if (!$widget->getController() instanceof \Igniter\User\Http\Controllers\Users) return;
            if (!$widget->model instanceof User) return;

            $model         = $widget->model;
            $currentUser   = AdminAuth::user();
            $currentUserId = $currentUser ? ($currentUser->user_id ?? $currentUser->id ?? null) : null;
            $modelUserId   = $model->user_id ?? $model->id ?? null;
            $isOwnProfile  = $currentUserId && $modelUserId && (int)$currentUserId === (int)$modelUserId;

            $fields = [
                'two_factor_enabled' => [
                    'label' => 'Enable 2FA',
                    'type'  => 'switch',
                    'tab'   => 'Two Factor',
                ],
                'two_factor_type' => [
                    'label'   => '2FA Method',
                    'type'    => 'select',
                    'tab'     => 'Two Factor',
                    'options' => [
                        'google' => 'Google Authenticator',
                        'mail'   => 'Email',
                        'phone'  => 'SMS',
                    ],
                ],
            ];

            
            if ($isOwnProfile) {
                $isConfigured = $model->two_factor_type === 'google'
                    && $model->two_factor_enabled
                    && $model->two_factor_secret;

                $statusHtml = $isConfigured
                    ? '<span class="text-success"><i class="fa fa-check-circle"></i> Google Authenticator is configured on this account.</span>'
                    : '<span class="text-warning"><i class="fa fa-exclamation-triangle"></i> Google Authenticator is not set up yet.</span>';

                $btnLabel = $isConfigured ? 'Reconfigure' : 'Setup Now';
                $setupUrl = admin_url('avisaas/twofactor/setup');

                $fields['google_authenticator_setup'] = [
                    'label'       => 'Google Authenticator',
                    'type'        => 'section',
                    'comment'     => $statusHtml
                        . ' &ensp;<a href="' . $setupUrl . '" class="btn btn-sm btn-outline-primary">'
                        . '<i class="fa fa-qrcode fa-fw"></i> ' . $btnLabel . '</a>',
                    'commentHtml' => true,
                    'tab'         => 'Two Factor',
                ];
            } else {
                $fields['google_authenticator_note'] = [
                    'label'   => 'Google Authenticator',
                    'type'    => 'section',
                    'comment' => 'To set up Google Authenticator, the user must log in and visit their own profile.',
                    'tab'     => 'Two Factor',
                ];
            }

            $widget->addTabFields($fields);
        });

        
        Event::listen('admin.menu.extendItems', function (&$items) {
            $user = AdminAuth::user();
            if ($user && $user->two_factor_enabled && !Session::get('2fa_verified')) {
                unset($items['pos']);
            }
        });

        
        $this->registerExtensionsHandlers();

        
        $this->registerLoginHandlers();

        
        Route::get('avisaas-install-check/twofactor', [InstallReport::class, 'answer']);

        $this->app->make(InstallReport::class)->sendIfDue();
    }

    
    
    

    private function registerExtensionsHandlers(): void
    {
        try {
            \Igniter\System\Http\Controllers\Extensions::extend(function ($ctrl) {

                
                $ctrl->addDynamicMethod('edit_onSetupClearCache', function () {
                    try {
                        foreach (['bootstrap/cache/routes-v7.php', 'bootstrap/cache/config.php'] as $rel) {
                            $p = base_path($rel);
                            if (file_exists($p)) @unlink($p);
                        }
                        try { \Artisan::call('config:clear'); } catch (\Throwable $_) {}
                        try { \Artisan::call('cache:clear');  } catch (\Throwable $_) {}
                        try { \Artisan::call('route:clear');  } catch (\Throwable $_) {}
                        try { \Artisan::call('view:clear');   } catch (\Throwable $_) {}
                        return ['success' => true, 'message' => 'All caches cleared successfully.'];
                    } catch (\Throwable $e) {
                        return ['success' => false, 'message' => $e->getMessage()];
                    }
                });

                
                $ctrl->addDynamicMethod('edit_onSetupRunMigrations', function () {
                    try {
                        \Artisan::call('migrate', [
                            '--path'  => 'extensions/avisaas/twofactor/database/migrations',
                            '--force' => true,
                        ]);
                        return ['success' => true, 'message' => 'Migrations ran successfully.', 'output' => trim(\Artisan::output())];
                    } catch (\Throwable $e) {
                        return ['success' => false, 'message' => $e->getMessage()];
                    }
                });

                
                $ctrl->addDynamicMethod('edit_onSetupApplySecurity', function () {
                    $actions = [];
                    $warnings = [];
                    $settings = app(\Avisaas\TwoFactor\Models\Settings::class);

                    
                    if (!$settings->get('enable_2fa')) {
                        $settings->set('enable_2fa', true);
                        $actions[] = '✓ 2FA globally enabled.';
                    }
                    if (config('session.driver') === 'array') {
                        $warnings[] = '⚠ SESSION_DRIVER is "array" — change to "file" or "database" in .env.';
                    }
                    if (config('app.debug')) {
                        $warnings[] = '⚠ APP_DEBUG is true — set APP_DEBUG=false in production.';
                    }

                    
                    $phpBlock = "# AviSaaS: block script execution in writable directories\n<FilesMatch \"\.(php|phtml|phar|pht|phps|inc|cgi|pl|py|sh|lua)\">\n    Require all denied\n</FilesMatch>\n\n<IfModule mod_php.c>\n    php_flag engine off\n</IfModule>\n\nOptions -ExecCGI -Indexes\n";

                    $writableDirs = array_filter([
                        base_path('storage'),
                        public_path('storage'),
                        public_path('assets/media'),
                        public_path('uploads'),
                    ], 'is_dir');

                    foreach ($writableDirs as $dir) {
                        $ht = $dir . '/.htaccess';
                        $current = file_exists($ht) ? file_get_contents($ht) : '';
                        if (!str_contains($current, 'php_flag engine off') && !str_contains($current, 'Require all denied')) {
                            file_put_contents($ht, $phpBlock . ($current ? "\n" . $current : ''));
                            $actions[] = '✓ PHP execution blocked in: ' . basename($dir) . '/';
                        }
                    }

                    
                    $htPath = base_path('public/.htaccess');
                    if (file_exists($htPath)) {
                        $htContent = file_get_contents($htPath);

                        if (!str_contains($htContent, 'X-Frame-Options')) {
                            $block = "\n# avisaas-security-headers\n<IfModule mod_headers.c>\n"
                                . "    Header always set X-Frame-Options \"SAMEORIGIN\"\n"
                                . "    Header always set X-Content-Type-Options \"nosniff\"\n"
                                . "    Header always set Referrer-Policy \"strict-origin-when-cross-origin\"\n"
                                . "    Header always set Permissions-Policy \"camera=(), microphone=(), geolocation=()\"\n"
                                . "    Header unset X-Powered-By\n"
                                . "    Header always unset X-Powered-By\n"
                                . "</IfModule>\n";
                            file_put_contents($htPath, $htContent . $block);
                            $actions[] = '✓ Security headers added to public/.htaccess (X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy, X-Powered-By).';
                        }

                        if (!str_contains($htContent, 'composer')) {
                            $sensitiveBlock = "\n    RewriteRule ^composer\\.(json|lock)$ - [F,L,NC]\n"
                                . "    RewriteRule ^package\\.(json|lock)$ - [F,L,NC]\n"
                                . "    RewriteRule ^(?i).*\\.(env|ini|log|sh|sql|bak|swp|zip|rar|gz|tar)$ - [F,L,NC]\n";
                            
                            $patched = str_replace(
                                '# Handle Authorization Header',
                                $sensitiveBlock . "\n    # Handle Authorization Header",
                                $htContent
                            );
                            file_put_contents($htPath, $patched);
                            $actions[] = '✓ Sensitive file blocking added to public/.htaccess.';
                        }
                    } else {
                        $warnings[] = '⚠ public/.htaccess not found — security headers cannot be applied automatically.';
                    }

                    
                    $installerDir = public_path('tastyIgniter-web-installer-v4');
                    if (is_dir($installerDir)) {
                        $ht = $installerDir . '/.htaccess';
                        $lockContent = "# AviSaaS: lock installer directory\nOrder deny,allow\nDeny from all\n<Files install.php>\n    Allow from all\n</Files>\n";
                        $current = file_exists($ht) ? file_get_contents($ht) : '';
                        if (!str_contains($current, 'Deny from all')) {
                            file_put_contents($ht, $lockContent);
                            $actions[] = '✓ Installer directory locked (only install.php accessible).';
                        }
                    }

                    $output = array_merge(
                        $actions ?: ['✓ All security measures already in place.'],
                        $warnings
                    );

                    return [
                        'success' => true,
                        'message' => 'Security setup complete.',
                        'output'  => implode("\n", $output),
                    ];
                });
            });
        } catch (\Throwable $_) {}
    }

    
    
    

    private function registerLoginHandlers(): void
    {
        try {
            \Igniter\User\Http\Controllers\Login::extend(function ($controller) {

                
                $controller->addDynamicMethod('onTwoFaVerify', function () {
                    
                    if (Session::get('2fa_verified') && AdminAuth::check()) {
                        return \Igniter\Admin\Helpers\AdminHelper::redirectIntended('dashboard');
                    }

                    $code      = post('code', '');
                    $pendingId = Session::get('2fa_pending_user_id');

                    if (!$pendingId) {
                        throw \Igniter\Flame\Exception\FlashException::error('Session expired. Please log in again.');
                    }

                    $user = User::find($pendingId);
                    if (!$user) {
                        Session::forget(['2fa_pending_user_id', '2fa_code', '2fa_pending_type']);
                        throw \Igniter\Flame\Exception\FlashException::error('Session expired. Please log in again.');
                    }

                    $type     = $user->two_factor_type ?? 'mail';
                    $verified = false;

                    if (in_array($type, ['mail', 'phone'], true)) {
                        $verified = trim($code) !== '' && $code === Session::get('2fa_code');
                    } else {
                        if (empty($user->two_factor_secret)) {
                            throw \Igniter\Flame\Exception\FlashException::error(
                                'Google Authenticator is not configured for your account. Please contact an administrator to complete the setup.'
                            );
                        }
                        $verified = (new TwoFactorManager())->verifyCode($user->two_factor_secret, $code);
                    }

                    if (!$verified) {
                        throw \Illuminate\Validation\ValidationException::withMessages(['code' => 'Invalid verification code. Please try again.']);
                    }

                    Session::forget(['2fa_pending_user_id', '2fa_code', '2fa_pending_type']);
                    AdminAuth::login($user, true);
                    

                    if (!$user->two_factor_enabled) {
                        $user->two_factor_enabled = true;
                        $user->save();
                    }

                    Session::put('2fa_verified', true);

                    return \Igniter\Admin\Helpers\AdminHelper::redirectIntended('dashboard');
                });

                
                $controller->addDynamicMethod('onTwoFaResend', function () {
                    $pendingId = Session::get('2fa_pending_user_id');

                    if (!$pendingId) {
                        throw \Igniter\Flame\Exception\FlashException::error('Session expired. Please log in again.');
                    }

                    $user = User::find($pendingId);
                    if (!$user) {
                        throw \Igniter\Flame\Exception\FlashException::error('Session expired. Please log in again.');
                    }

                    $type = $user->two_factor_type ?? 'mail';
                    if (!in_array($type, ['mail', 'phone'], true)) {
                        throw \Igniter\Flame\Exception\FlashException::error('Resend is only available for email/SMS codes.');
                    }

                    $manager = new TwoFactorManager();
                    $code    = $manager->generateNumericCode();
                    Session::put('2fa_code', $code);

                    if ($type === 'mail') {
                        $manager->sendEmailCode($user, $code);
                    } else {
                        $telephone = $user->telephone ?? ($user->staff_telephone ?? null);
                        if ($telephone) $manager->sendSmsCode($telephone, $code);
                    }

                    flash()->success('A new code has been sent.');
                    return redirect()->back();
                });
            });
        } catch (\Throwable $_) {}
    }

    

    public function registerNavigation(): array
    {
        return [];
    }

    public function registerPermissions(): array
    {
        return [
            'Avisaas.TwoFactor.Manage' => [
                'description' => 'Manage Two Factor Authentication settings',
                'group'       => 'Two Factor',
            ],
        ];
    }


    public function registerSettings(): array
    {
        return [
            'avisaas_twofactor_settings' => [
                'label'       => 'Two Factor Settings',
                'description' => 'Manage 2FA configuration, license, and SMS provider.',
                'icon'        => 'fa fa-lock',
                'model'       => Settings::class,
                'form'        => 'avisaas.twofactor::models.settings',
                'permissions' => ['Avisaas.TwoFactor.Manage'],
            ],
        ];
    }
}
