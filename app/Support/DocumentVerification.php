<?php

namespace App\Support;

use App\Models\DocumentIssuance;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Control numbers and signed verification links for issued documents.
 *
 * The QR code carries the control number plus a short code derived with an
 * HMAC over a per-issuance secret, so a forged number cannot be verified even
 * though the public page needs no login.
 */
class DocumentVerification
{
    /** Give an issuance its permanent control number and signing secret once. */
    public static function ensureIdentity(DocumentIssuance $issuance): DocumentIssuance
    {
        if ($issuance->control_number && $issuance->verification_token) {
            return $issuance;
        }

        DB::transaction(function () use ($issuance) {
            $issuance->refresh();

            if (! $issuance->control_number) {
                $issuance->control_number = sprintf(
                    'BRG-%d-%06d',
                    $issuance->created_at?->year ?? now()->year,
                    $issuance->id,
                );
            }

            if (! $issuance->verification_token) {
                $issuance->verification_token = Str::random(48);
            }

            $issuance->saveQuietly();
        });

        return $issuance;
    }

    public static function code(DocumentIssuance $issuance): string
    {
        return strtoupper(substr(hash_hmac(
            'sha256',
            $issuance->control_number.'|'.$issuance->verification_token,
            self::key(),
        ), 0, 12));
    }

    public static function url(DocumentIssuance $issuance): string
    {
        return route('public.verify', ['control' => $issuance->control_number, 'code' => self::code($issuance)]);
    }

    public static function qrSvg(DocumentIssuance $issuance, int $size = 190): string
    {
        $renderer = new ImageRenderer(new RendererStyle($size, 1), new SvgImageBackEnd());

        return (new Writer($renderer))->writeString(self::url($issuance));
    }

    /**
     * @return array{status:string, issuance:?DocumentIssuance}
     *         status: lookup | unknown | unverified | valid | voided
     */
    public static function verify(?string $controlNumber, ?string $code): array
    {
        $controlNumber = strtoupper(trim((string) $controlNumber));

        if ($controlNumber === '') {
            return ['status' => 'lookup', 'issuance' => null];
        }

        $issuance = DocumentIssuance::where('control_number', $controlNumber)->first();

        if (! $issuance || ! $issuance->verification_token) {
            return ['status' => 'unknown', 'issuance' => null];
        }

        $code = strtoupper(trim((string) $code));

        if ($code === '' || ! hash_equals(self::code($issuance), $code)) {
            return ['status' => 'unverified', 'issuance' => $issuance];
        }

        return [
            'status' => $issuance->isVoided() ? 'voided' : 'valid',
            'issuance' => $issuance,
        ];
    }

    /** Show enough of a name to recognise the certificate without publishing it. */
    public static function maskName(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];

        if ($parts === [] || $parts[0] === '') {
            return '—';
        }

        $first = $parts[0];
        $last = count($parts) > 1 ? end($parts) : '';
        $maskedLast = $last !== '' ? mb_strtoupper(mb_substr($last, 0, 1)).'.' : '';

        return trim($first.' '.$maskedLast);
    }

    private static function key(): string
    {
        return hash('sha256', (string) config('app.key').'|document-verification', true);
    }
}
