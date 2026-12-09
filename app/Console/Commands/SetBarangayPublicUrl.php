<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\BarangaySetting;
use App\Support\PublicBaseUrl;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class SetBarangayPublicUrl extends Command
{
    protected $signature = 'barangay:set-public-url {url : Current public HTTPS domain}';
    protected $description = 'Save the current HTTPS address for resident QR posters (does not enable applications).';

    public function handle(): int
    {
        try {
            $url = PublicBaseUrl::normalize((string) $this->argument('url'));
        } catch (ValidationException $error) {
            $this->error($error->getMessage());
            return self::FAILURE;
        }
        $setting = BarangaySetting::firstOrCreate([]);
        if ($setting->qr_public_url === $url) {
            $this->info('QR website already current: '.$url);
            return self::SUCCESS;
        }
        $setting->update(['qr_public_url' => $url]);
        AuditLog::create(['user_id' => null, 'action' => 'qr_url_auto_updated', 'details' => ['host' => parse_url($url, PHP_URL_HOST)]]);
        $this->info('QR website updated: '.$url);
        $this->warn('If you printed QR posters using a previous temporary tunnel address, regenerate them.');
        return self::SUCCESS;
    }
}
