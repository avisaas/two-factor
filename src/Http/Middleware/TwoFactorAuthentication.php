<?php

namespace Avisaas\TwoFactor\Http\Middleware;

use Avisaas\TwoFactor\Classes\TwoFactorManager;
use Avisaas\TwoFactor\Models\Settings;
use Closure;
use Igniter\User\Facades\AdminAuth;
use Illuminate\Support\Facades\Session;

class TwoFactorAuthentication
{
    public function handle($request, Closure $next)
    {
        
        if (!Settings::get('enable_2fa')) {
            return $next($request);
        }

        $adminPrefix = config('igniter-admin.url', 'admin');

        
        if ($request->is($adminPrefix . '/login*') && $request->query('cancel2fa')) {
            Session::forget(['2fa_pending_user_id', '2fa_code', '2fa_pending_type']);
            return redirect()->to(admin_url('login'));
        }

        
        if ($request->is($adminPrefix . '/login*') && Session::has('2fa_pending_user_id')) {
            return $next($request);
        }

        
        $user = AdminAuth::user();

        if (!$user || !$user->two_factor_enabled) {
            return $next($request);
        }

        
        if (Session::get('2fa_verified')) {
            return $next($request);
        }

        
        if ($request->is($adminPrefix . '/avisaas/twofactor*')) {
            return $next($request);
        }

        
        if ($request->is($adminPrefix . '/avisaas/twofactor/settings*')) {
            return $next($request);
        }

        
        
        $userId    = $user->user_id ?? $user->id ?? null;
        $userType  = $user->two_factor_type ?? 'mail';

        
        if (in_array($userType, ['mail', 'phone'], true) && !Session::has('2fa_code')) {
            $manager = new TwoFactorManager();
            $code    = $manager->generateNumericCode();
            Session::put('2fa_code', $code);

            if ($userType === 'mail') {
                try { $manager->sendEmailCode($user, $code); } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error('2FA email send failed: ' . $e->getMessage());
                }
            } elseif ($userType === 'phone') {
                $telephone = $user->telephone ?? ($user->staff_telephone ?? null);
                if ($telephone) {
                    try { $manager->sendSmsCode($telephone, $code); } catch (\Exception $e) {
                        \Illuminate\Support\Facades\Log::error('2FA SMS send failed: ' . $e->getMessage());
                    }
                }
            }
        }

        
        Session::put('2fa_pending_user_id', $userId);
        Session::put('2fa_pending_type', $userType);

        
        AdminAuth::logout();

        
        return redirect()->to(admin_url('login'));
    }
}
