<?php

namespace Avisaas\TwoFactor\Http\Controllers;

use Igniter\Main\Classes\MainController;
use Avisaas\TwoFactor\Classes\TwoFactorManager;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Crypt;

class TwoFactor extends MainController
{
    protected $manager;

    public function __construct()
    {
        parent::__construct();
        $this->manager = new TwoFactorManager();
    }

    public function index()
    {
        $user = Auth::guard('web')->user();
        if (!$user) return redirect('login');

        if (($user->two_factor_type === 'mail' || $user->two_factor_type === 'phone') && !Session::has('2fa_code')) {
            $code = $this->manager->generateNumericCode();
            Session::put('2fa_code', $code);

            if ($user->two_factor_type === 'mail') {
                $this->manager->sendEmailCode($user, $code);
            } else {
                $this->manager->sendSmsCode($user->telephone, $code);
            }
        }

        $this->vars['user'] = $user;
        return $this->render('avisaas.twofactor::twofactor.challenge');
    }

    public function setup()
    {
        $user = Auth::guard('web')->user();
        if (!$user) return redirect('login');

        $secret = $user->two_factor_secret ? Crypt::decryptString($user->two_factor_secret) : $this->manager->generateSecretKey();

        if (!$user->two_factor_secret) {
            $user->two_factor_secret = Crypt::encryptString($secret);
            $user->save();
        }

        $qrCodeUrl = $this->manager->getQrCodeUrl(
            config('app.name'),
            $user->email,
            $secret
        );

        $this->vars['qrCodeUrl'] = $qrCodeUrl;
        return $this->render('avisaas.twofactor::twofactor.setup');
    }

    public function verify()
    {
        $code = post('code');
        $user = Auth::guard('web')->user();
        if (!$user) return redirect('login');

        $verified = false;
        if ($user->two_factor_type === 'mail' || $user->two_factor_type === 'phone') {
            $verified = ($code === Session::get('2fa_code'));
        } else {
            $verified = $this->manager->verifyCode($user->two_factor_secret, $code);
        }

        if ($verified) {
            if (!$user->two_factor_enabled) {
                $user->two_factor_enabled = true;
                $user->save();
            }

            Session::forget('2fa_code');
            Session::put('2fa_verified', true);
            return redirect()->intended('account');
        }

        flash()->error('Invalid verification code.');
        return redirect()->back();
    }
}
