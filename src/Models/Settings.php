<?php

namespace Avisaas\TwoFactor\Models;

use Igniter\Flame\Database\Model;
use Igniter\System\Actions\SettingsModel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

class Settings extends Model
{
    public array $implement = [SettingsModel::class];

    public string $settingsCode = 'avisaas_twofactor_settings';

    public $settingsFieldsConfig = 'settings';

    
    
    

    public function getSecurityStatus(): array
    {
        $status = [];

        
        $status['2fa_enabled'] = (bool) $this->get('enable_2fa');

        try {
            $status['migrations_run'] = Schema::hasColumn('admin_users', 'two_factor_enabled')
                && Schema::hasColumn('admin_users', 'two_factor_secret');
        } catch (\Exception $e) {
            $status['migrations_run'] = false;
        }

        $status['app_key_set'] = !empty(config('app.key'));
        $status['debug_off']   = !config('app.debug', false);

        $hasMail = !empty(config('mail.default')) && config('mail.default') !== 'log';
        $hasSms  = !empty($this->get('twilio_sid')) || !empty($this->get('vonage_api_key'));
        $status['provider_configured'] = $hasMail || $hasSms;

        $status['https']     = str_starts_with(config('app.url', ''), 'https://');
        $status['cache_ok']  = !in_array(config('cache.default'), ['array', 'null'], true);

        
        $htPath    = base_path('public/.htaccess');
        $htContent = file_exists($htPath) ? file_get_contents($htPath) : '';

        $status['sensitive_files_blocked'] = str_contains($htContent, 'env|ini|log') || str_contains($htContent, 'env|sql|log');
        $status['composer_blocked']        = str_contains($htContent, 'composer');
        $status['double_ext_blocked']      = str_contains($htContent, 'double-extension') || (str_contains($htContent, 'phtml') && str_contains($htContent, 'storage'));
        $status['trailing_slash_301']      = str_contains($htContent, 'R=301');
        $status['xframe']                  = str_contains($htContent, 'X-Frame-Options');
        $status['csp']                     = str_contains($htContent, 'Content-Security-Policy');
        $status['nosniff']                 = str_contains($htContent, 'nosniff');
        $status['referrer_policy']         = str_contains($htContent, 'Referrer-Policy');
        $status['permissions_policy']      = str_contains($htContent, 'Permissions-Policy');
        $status['xpoweredby_removed']      = str_contains($htContent, 'X-Powered-By');

        
        $storageHt = base_path('storage/.htaccess');
        $storageContent = file_exists($storageHt) ? file_get_contents($storageHt) : '';
        $status['storage_php_blocked'] = str_contains($storageContent, 'php');

        
        $installerDir = public_path('tastyIgniter-web-installer-v4');
        if (!is_dir($installerDir)) {
            $status['installer_locked'] = true; 
        } else {
            $installerHt = $installerDir . '/.htaccess';
            $installerContent = file_exists($installerHt) ? file_get_contents($installerHt) : '';
            $status['installer_locked'] = str_contains($installerContent, 'Deny from all');
        }

        return $status;
    }

    public function onSetupClearCache(): array
    {
        try {
            Artisan::call('cache:clear');
            Artisan::call('config:clear');
            Artisan::call('route:clear');
            Artisan::call('view:clear');

            return [
                'message' => 'All caches cleared successfully.',
                'output'  => Artisan::output(),
            ];
        } catch (\Exception $e) {
            return response()->json(['message' => 'Cache clear failed: ' . $e->getMessage()], 500)->getData(true);
        }
    }

    public function onSetupRunMigrations(): array
    {
        try {
            resolve(\Igniter\System\Classes\UpdateManager::class)->setLogsOutput($output = new \Symfony\Component\Console\Output\BufferedOutput)->migrateExtension('avisaas.twofactor');

            return [
                'message' => 'Migrations ran successfully.',
                'output'  => trim($output->fetch()),
            ];
        } catch (\Exception $e) {
            return response()->json(['message' => 'Migration failed: ' . $e->getMessage()], 500)->getData(true);
        }
    }

    public function onSetupApplySecurity(): array
    {
        $actions = [];

        
        if (!$this->get('enable_2fa')) {
            $this->set('enable_2fa', true);
            $actions[] = '2FA globally enabled.';
        }

        
        if (config('session.driver') === 'array') {
            $actions[] = 'WARNING: Session driver is "array" — sessions will not persist between requests. Change SESSION_DRIVER in .env to "file" or "database".';
        }

        
        if (config('app.debug')) {
            $actions[] = 'WARNING: APP_DEBUG is true — disable it in production by setting APP_DEBUG=false in .env.';
        }

        if (empty($actions)) {
            $actions[] = 'All security checks passed. No changes needed.';
        }

        return [
            'message' => 'Security check complete.',
            'output'  => implode("\n", $actions),
        ];
    }

    public function getDatabaseTableStatuses()
    {
        $ref = new \ReflectionClass($this);
        $extPath = dirname(dirname($ref->getFileName()));
        $migrationsDir = $extPath . '/Database/migrations';
        
        if (!is_dir($migrationsDir)) {
            return [];
        }
        
        $files = glob($migrationsDir . '/*.php');
        $statuses = [];

        foreach ($files as $file) {
            $content = file_get_contents($file);
            $filename = basename($file, '.php');
            
            preg_match_all('/Schema::(?:create|hasTable|table|dropIfExists)\(["\']([^"\']+)["\']/', $content, $matches);
            $tables = array_unique($matches[1]);
            
            $isCompleted = \DB::table('migrations')->where('migration', $filename)->exists();
            
            foreach ($tables as $table) {
                
                if (str_contains($content, "Schema::table('{$table}'")) {
                    continue;
                }
                
                $exists = \Illuminate\Support\Facades\Schema::hasTable($table);
                $count = $exists ? \DB::table($table)->count() : 0;
                
                $statuses[] = [
                    'table' => $table,
                    'exists' => $exists,
                    'count' => $count,
                    'migration' => $filename,
                    'completed' => $isCompleted
                ];
            }
        }

        return $statuses;
    }
}
