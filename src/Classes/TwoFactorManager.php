<?php

namespace Avisaas\TwoFactor\Classes;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class TwoFactorManager
{
    private ?object $google2fa = null;

    
    private function getGoogle2FA(): object
    {
        if ($this->google2fa === null) {
            if (class_exists(\PragmaRX\Google2FAQRCode\Google2FA::class)) {
                $this->google2fa = new \PragmaRX\Google2FAQRCode\Google2FA();
            } elseif (class_exists(\PragmaRX\Google2FA\Google2FA::class)) {
                $this->google2fa = new \PragmaRX\Google2FA\Google2FA();
            } else {
                throw new \RuntimeException(
                    'Google Authenticator requires pragmarx/google2fa. Run: composer require pragmarx/google2fa-laravel'
                );
            }
        }
        return $this->google2fa;
    }

    public function generateSecretKey(): string
    {
        return $this->getGoogle2FA()->generateSecretKey();
    }

    public function getQrCodeUrl(string $companyName, string $companyEmail, string $secret): string
    {
        return $this->getGoogle2FA()->getQRCodeUrl($companyName, $companyEmail, $secret);
    }

     
    public function getQrCodeInline(string $companyName, string $companyEmail, string $secret, int $size = 250): string
    {
        $g2fa = $this->getGoogle2FA();
        if (method_exists($g2fa, 'getQRCodeInline')) {
            try {
                return $g2fa->getQRCodeInline($companyName, $companyEmail, $secret, $size);
            } catch (\Exception $e) {
                
            }
        }
        
        
        $otpauth = $g2fa->getQRCodeUrl($companyName, $companyEmail, $secret);
        return 'https://api.qrserver.com/v1/create-qr-code/?size=' . $size . 'x' . $size
             . '&margin=10&data=' . urlencode($otpauth);
    }

    public function verifyCode(string $secret, string $code): bool
    {
        try {
            $secret = Crypt::decryptString($secret);
        } catch (\Exception $e) {
            
        }
        return $this->getGoogle2FA()->verifyKey($secret, $code);
    }

    public function generateNumericCode(int $length = 6): string
    {
        return str_pad((string)random_int(0, (int)pow(10, $length) - 1), $length, '0', STR_PAD_LEFT);
    }

    public function sendEmailCode($user, string $code): void
    {
        Mail::raw("Your 2FA verification code is: {$code}\n\nThis code expires in 10 minutes.", function ($message) use ($user) {
            $message->to($user->email)
                ->subject('Your Verification Code');
        });
    }

    public function sendSmsCode(string $phoneNumber, string $code): bool
    {
        $provider = \Avisaas\TwoFactor\Models\Settings::get('sms_provider', '');

        if ($provider === 'vonage') {
            return (new VonageSmsProvider())->sendSms($phoneNumber, "Your 2FA verification code is: {$code}");
        }

        
        return (new TwilioSmsProvider())->sendSms($phoneNumber, "Your 2FA verification code is: {$code}");
    }
}



interface SmsProviderInterface
{
    public function sendSms(string $phoneNumber, string $message): bool;
}



class TwilioSmsProvider implements SmsProviderInterface
{
    public function sendSms(string $phoneNumber, string $message): bool
    {
        $sid   = \Avisaas\TwoFactor\Models\Settings::get('twilio_sid');
        $token = \Avisaas\TwoFactor\Models\Settings::get('twilio_auth_token');
        $from  = \Avisaas\TwoFactor\Models\Settings::get('twilio_from_number');

        if (!$sid || !$token || !$from) {
            Log::error('TwoFactor: Twilio not fully configured (sid/token/from missing).');
            return false;
        }

        try {
            $client = new \Twilio\Rest\Client($sid, $token);
            $client->messages->create($phoneNumber, ['from' => $from, 'body' => $message]);
            return true;
        } catch (\Exception $e) {
            Log::error('TwoFactor Twilio SMS failed: ' . $e->getMessage());
            return false;
        }
    }
}



class VonageSmsProvider implements SmsProviderInterface
{
    public function sendSms(string $phoneNumber, string $message): bool
    {
        $apiKey    = \Avisaas\TwoFactor\Models\Settings::get('vonage_api_key');
        $apiSecret = \Avisaas\TwoFactor\Models\Settings::get('vonage_api_secret');
        $from      = \Avisaas\TwoFactor\Models\Settings::get('vonage_from', 'Avisaas');

        if (!$apiKey || !$apiSecret) {
            Log::error('TwoFactor: Vonage not fully configured (api_key/api_secret missing).');
            return false;
        }

        try {
            $url  = 'https://rest.nexmo.com/sms/json';
            $data = [
                'api_key'    => $apiKey,
                'api_secret' => $apiSecret,
                'to'         => preg_replace('/[^0-9+]/', '', $phoneNumber),
                'from'       => $from,
                'text'       => $message,
            ];

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            $response = curl_exec($ch);
            curl_close($ch);

            $result = json_decode($response, true);
            $status = $result['messages'][0]['status'] ?? '1';

            if ($status !== '0') {
                Log::error('TwoFactor Vonage SMS failed: ' . ($result['messages'][0]['error-text'] ?? 'Unknown error'));
                return false;
            }

            return true;
        } catch (\Exception $e) {
            Log::error('TwoFactor Vonage SMS exception: ' . $e->getMessage());
            return false;
        }
    }
}
