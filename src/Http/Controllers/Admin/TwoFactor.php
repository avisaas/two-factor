<?php

namespace Avisaas\TwoFactor\Http\Controllers\Admin;

use Igniter\Admin\Classes\AdminController;
use Igniter\User\Facades\AdminAuth;
use Igniter\User\Models\User;
use Avisaas\TwoFactor\Classes\TwoFactorManager;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Crypt;

class TwoFactor extends AdminController
{
    protected $manager;

    public function __construct()
    {
        parent::__construct();
        $this->manager = new TwoFactorManager();
    }

     
    public function index()
    {
        $user = AdminAuth::user();

        if (!$user && Session::has('2fa_pending_user_id')) {
            return redirect()->to(admin_url('login'));
        }

        if (($user->two_factor_type === 'mail' || $user->two_factor_type === 'phone') && !Session::has('2fa_code')) {
            $code = $this->manager->generateNumericCode();
            Session::put('2fa_code', $code);

            if ($user->two_factor_type === 'mail') {
                $this->manager->sendEmailCode($user, $code);
            } else {
                $telephone = $user->telephone ?? ($user->staff_telephone ?? null);
                if ($telephone) {
                    $this->manager->sendSmsCode($telephone, $code);
                }
            }
        }

        $this->vars['user'] = $user;
        return $this->makeView('avisaas.twofactor::twofactor.challenge');
    }

     
    public function setup()
    {
        $user = AdminAuth::user();

        if (!$user) {
            return redirect()->to(admin_url('login'));
        }

        
        if (!class_exists(\PragmaRX\Google2FA\Google2FA::class)
            && !class_exists(\PragmaRX\Google2FAQRCode\Google2FA::class)
            && !file_exists(base_path('vendor/pragmarx/google2fa/src/Google2FA.php'))) {
            $this->vars['packageMissing'] = true;
            $this->vars['user']           = $user;
            return $this->makeView('avisaas.twofactor::twofactor.setup');
        }

        
        if (request()->query('regenerate') === '1' && $user->two_factor_secret) {
            $user->two_factor_secret  = null;
            $user->two_factor_enabled = false;
            $user->save();
        }

        
        if ($user->two_factor_secret) {
            $secret = Crypt::decryptString($user->two_factor_secret);
        } else {
            $secret = $this->manager->generateSecretKey();
            $user->two_factor_secret = Crypt::encryptString($secret);
            $user->two_factor_type   = 'google';
            $user->save();
        }

        $this->vars['packageMissing'] = false;
        $this->vars['qrCodeImage']    = $this->manager->getQrCodeInline(
            config('app.name'),
            $user->email,
            $secret
        );
        $this->vars['secret'] = $secret;
        $this->vars['user']   = $user;

        return $this->makeView('avisaas.twofactor::twofactor.setup');
    }

     
    public function setup_onInstallPackage(): array
    {
        set_time_limit(180);

        
        $phpBin = PHP_BINARY;
        if (empty($phpBin) || !is_executable($phpBin)) {
            foreach (['/usr/local/php82/bin/php', '/usr/bin/php', '/usr/local/bin/php'] as $p) {
                if (is_executable($p)) { $phpBin = $p; break; }
            }
        }
        if (empty($phpBin)) {
            return $this->installError('PHP binary not found. Cannot run composer.');
        }

        
        
        $candidates = [
            '/usr/local/php82/bin/composer',
            dirname($phpBin) . '/composer',
            dirname($phpBin) . '/composer.phar',
            '/usr/local/bin/composer',
            '/usr/bin/composer',
            base_path('composer.phar'),
            base_path('composer'),
        ];

        $composerPath = null;
        foreach ($candidates as $c) {
            if (!empty($c) && file_exists($c)) {
                $composerPath = $c;
                break;
            }
        }

        if (!$composerPath) {
            exec('which composer 2>/dev/null', $out);
            $found = trim($out[0] ?? '');
            $composerPath = $found !== '' ? $found : null;
        }

        if (!$composerPath) {
            return $this->installError('composer not found. Please install the package manually via SSH.');
        }

        
        $composerCmd = str_ends_with($composerPath, '.phar')
            ? escapeshellarg($phpBin) . ' ' . escapeshellarg($composerPath)
            : escapeshellarg($composerPath);

        
        
        
        
        $cmd = 'HOME=/tmp COMPOSER_HOME=/tmp'
             . ' cd ' . escapeshellarg(base_path())
             . ' && HOME=/tmp COMPOSER_HOME=/tmp ' . $composerCmd
             . ' require pragmarx/google2fa-laravel --no-interaction --no-scripts --ignore-platform-req=php 2>&1';

        exec($cmd, $lines, $returnCode);
        $output = implode("\n", $lines);

        
        
        $installed = file_exists(base_path('vendor/pragmarx/google2fa/src/Google2FA.php'))
                  || class_exists(\PragmaRX\Google2FA\Google2FA::class)
                  || class_exists(\PragmaRX\Google2FAQRCode\Google2FA::class);

        $badgeHtml = $installed
            ? '<span class="badge bg-success fs-6"><i class="fa fa-check-circle me-1"></i>Installed</span>'
            : '<span class="badge bg-danger fs-6"><i class="fa fa-times-circle me-1"></i>Not installed</span>';

        
        
        return [
            'success'            => $installed,
            'installed'          => $installed,
            '#tf-pkg-badge'      => $badgeHtml,
            '#tf-install-output' => $this->installOutputHtml($installed, $output),
        ];
    }

    private function installError(string $message): array
    {
        return [
            'success'            => false,
            'installed'          => false,
            '#tf-install-output' => $this->installOutputHtml(false, $message),
        ];
    }

    private function installOutputHtml(bool $success, string $output): string
    {
        $class = $success ? 'text-success' : 'text-warning';
        $icon  = $success ? 'fa-check-circle' : 'fa-exclamation-triangle';
        $label = $success ? 'Package installed! Reloading setup page…' : 'Installation output:';

        return '<div class="mt-2">'
             . '<p class="mb-1 ' . $class . '"><i class="fa ' . $icon . ' me-1"></i>' . $label . '</p>'
             . '<pre class="bg-dark text-white p-2 rounded mb-0" style="font-size:.78rem;max-height:180px;overflow-y:auto">'
             . htmlspecialchars($output)
             . '</pre></div>';
    }

     
    public function verify()
    {
        $code   = post('code');
        $source = post('_source', '');
        $user   = AdminAuth::user();

        
        if (!$user && Session::has('2fa_pending_user_id')) {
            return $this->verifyPendingUser($code);
        }

        if (!$user) {
            return redirect()->to(admin_url('login'));
        }

        $verified = $this->checkCode($user, $code);

        if (!$verified) {
            flash()->error('Invalid verification code. Please try again.');
            return redirect()->back();
        }

        $this->completeVerification($user);

        if ($source === 'setup') {
            flash()->success('Google Authenticator set up successfully! Your account is now protected.');
        }

        return redirect()->intended(admin_url('dashboard'));
    }

     
    protected function verifyPendingUser(string $code): \Illuminate\Http\RedirectResponse
    {
        $pendingId = Session::get('2fa_pending_user_id');
        $user      = User::find($pendingId);

        if (!$user) {
            Session::forget(['2fa_pending_user_id', '2fa_code', '2fa_pending_type']);
            flash()->error('Session expired. Please log in again.');
            return redirect()->to(admin_url('login'));
        }

        $verified = $this->checkCode($user, $code);

        if (!$verified) {
            flash()->error('Invalid verification code. Please try again.');
            return redirect()->to(admin_url('login'));
        }

        Session::forget(['2fa_pending_user_id', '2fa_code', '2fa_pending_type']);
        AdminAuth::login($user, true);
        
        $this->completeVerification($user);

        return redirect()->intended(admin_url('dashboard'));
    }

    

    protected function checkCode(User $user, string $code): bool
    {
        $type = $user->two_factor_type ?? 'mail';

        if (in_array($type, ['mail', 'phone'], true)) {
            return trim($code) !== '' && $code === Session::get('2fa_code');
        }

        
        if (empty($user->two_factor_secret)) {
            return false;
        }

        return $this->manager->verifyCode($user->two_factor_secret, $code);
    }

    protected function completeVerification(User $user): void
    {
        $user->two_factor_enabled = true;
        $user->save();

        Session::forget('2fa_code');
        Session::put('2fa_verified', true);
    }
}
