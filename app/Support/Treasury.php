<?php

namespace App\Support;

use App\Models\BusinessPermit;
use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Models\OfficialReceipt;
use App\Models\Payment;
use App\Models\Resident;
use Carbon\CarbonInterface;

class Treasury
{
    /** The fee in force for a service on a given date, if one is configured. */
    public static function feeFor(DocumentType $type, ?CarbonInterface $date = null): ?float
    {
        // Date casts are stored with a time component on SQLite, so compare against
        // the end of the day rather than a bare Y-m-d string.
        $fee = $type->fees()
            ->where('effective_from', '<=', ($date ?? today())->endOfDay()->toDateTimeString())
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->first();

        return $fee ? (float) $fee->amount : null;
    }

    /**
     * The fee frozen on the request at approval. Requests approved before the
     * snapshot existed, or while no fee was configured, fall back to the
     * schedule until the first collection freezes it.
     */
    public static function assessedFee(DocumentRequest|BusinessPermit $payable): ?float
    {
        if ($payable->assessed_fee !== null) {
            return (float) $payable->assessed_fee;
        }

        return ($payable instanceof DocumentRequest && $payable->type)
            ? self::feeFor($payable->type)
            : null;
    }

    /**
     * Freeze the schedule amount on the request once. Later fee-schedule edits
     * never move a balance that was already assessed.
     */
    public static function assess(DocumentRequest|BusinessPermit $payable): ?float
    {
        if ($payable->assessed_fee === null && $payable instanceof DocumentRequest && $payable->type) {
            $fee = self::feeFor($payable->type);

            if ($fee !== null) {
                $payable->forceFill(['assessed_fee' => $fee])->saveQuietly();
            }
        }

        return $payable->assessed_fee !== null ? (float) $payable->assessed_fee : null;
    }

    /** Cash plus waived amounts already settled, ignoring voided payments. */
    public static function paidTotal(DocumentRequest|BusinessPermit $payable): float
    {
        return round($payable->payments
            ->reject(fn (Payment $payment) => $payment->isVoided())
            ->sum(fn (Payment $payment) => (float) $payment->amount_paid + (float) $payment->waived_amount), 2);
    }

    public static function balance(DocumentRequest|BusinessPermit $payable): ?float
    {
        $fee = self::assessedFee($payable);

        if ($fee === null) {
            return null;
        }

        return round(max(0, $fee - self::paidTotal($payable)), 2);
    }

    /**
     * Waiver bases the resident actually qualifies for, with the configured
     * percentage. Empty when the request is not linked to a registry record.
     *
     * @return array<string, int>
     */
    public static function eligibleWaivers(?Resident $resident): array
    {
        if (! $resident) {
            return [];
        }

        $eligible = [];

        foreach (config('treasury.waivers') as $basis => $waiver) {
            if ((int) $waiver['percent'] > 0 && $resident->{$waiver['flag']}) {
                $eligible[$basis] = (int) $waiver['percent'];
            }
        }

        return $eligible;
    }

    /** Receipts, collections, waivers and voids for one calendar day. */
    public static function dailySummary(CarbonInterface $date): array
    {
        $receipts = OfficialReceipt::with([
            'series', 'payment.documentRequest.type', 'payment.businessPermit',
            'issuer', 'voidedBy',
        ])
            ->whereDate('issued_at', $date->toDateString())
            ->orderBy('issued_at')
            ->orderBy('id')
            ->get();

        $payments = Payment::with(['documentRequest.type', 'businessPermit', 'receipt', 'receiver'])
            ->whereDate('paid_at', $date->toDateString())
            ->whereNull('voided_at')
            ->get();

        $valid = $receipts->filter(fn (OfficialReceipt $receipt) => ! $receipt->isVoided());
        $voided = $receipts->filter(fn (OfficialReceipt $receipt) => $receipt->isVoided());

        $seriesUsage = $receipts->groupBy('receipt_series_id')->map(function ($group) {
            $series = $group->first()->series;
            $numbers = $group->pluck('receipt_number')->sort()->values();

            return [
                'code' => $series?->code ?? '—',
                'name' => $series?->name ?? '—',
                'from' => $numbers->first(),
                'to' => $numbers->last(),
                'issued' => $group->count(),
                'valid' => $group->reject(fn (OfficialReceipt $receipt) => $receipt->isVoided())->count(),
                'voided' => $group->filter(fn (OfficialReceipt $receipt) => $receipt->isVoided())->count(),
                'amount' => round($group->reject(fn (OfficialReceipt $receipt) => $receipt->isVoided())->sum(fn (OfficialReceipt $receipt) => (float) $receipt->amount), 2),
            ];
        })->sortBy('code')->values();

        $waivers = $payments
            ->filter(fn (Payment $payment) => (float) $payment->waived_amount > 0)
            ->values();

        return [
            'date' => $date,
            'receipts' => $receipts,
            'valid_count' => $valid->count(),
            'collected' => round($valid->sum(fn (OfficialReceipt $receipt) => (float) $receipt->amount), 2),
            'voided_count' => $voided->count(),
            'voided_amount' => round($voided->sum(fn (OfficialReceipt $receipt) => (float) $receipt->amount), 2),
            'waived' => round($payments->sum(fn (Payment $payment) => (float) $payment->waived_amount), 2),
            'payments_count' => $payments->count(),
            'series_usage' => $seriesUsage,
            'waivers' => $waivers,
            'by_method' => $payments->groupBy('method')->map(fn ($group) => [
                'count' => $group->count(),
                'paid' => round($group->sum(fn (Payment $payment) => (float) $payment->amount_paid), 2),
                'waived' => round($group->sum(fn (Payment $payment) => (float) $payment->waived_amount), 2),
            ]),
        ];
    }
}
