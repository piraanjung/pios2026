<?php

namespace App\Support;

use App\Models\Admin\Organization;

class PaymentQrBuilder
{
    public const DEFAULT_BANK_FORMAT = '|{biller_id}\r\n{ref1}\r\n{ref2}\r\n{amount_satang}';

    public static function buildFromOrganization(?Organization $org, array $context, float $netPaid): array
    {
        $qrType = $org?->payment_qr_type ?? 'none';
        $qrId = trim((string) ($org?->payment_qr_id ?? ''));
        $qrImg = trim((string) ($org?->payment_qr_img ?? ''));
        $qrLabel = trim((string) ($org?->payment_qr_label ?? ''));

        if ($qrType === 'none' || $netPaid <= 0) {
            return ['enabled' => false];
        }

        if ($qrType === 'static_image' && $qrImg !== '') {
            return [
                'enabled'   => true,
                'type'      => 'static_image',
                'mode'      => 'image',
                'image_url' => asset($qrImg),
                'label'     => $qrLabel,
            ];
        }

        if ($qrType === 'promptpay' && $qrId !== '') {
            try {
                return [
                    'enabled' => true,
                    'type'    => 'promptpay',
                    'mode'    => 'payload',
                    'payload' => PromptPayQr::payload($qrId, $netPaid),
                    'label'   => $qrLabel,
                ];
            } catch (\Throwable $e) {
                return ['enabled' => false];
            }
        }

        if ($qrType === 'bill_payment' && $qrId !== '') {
            $billerId = preg_replace('/\D+/', '', $qrId);
            if ($billerId !== '') {
                $meterIdPadded = str_pad((string) ($context['meter_id'] ?? '0'), 18, '0', STR_PAD_LEFT);
                $invIdPadded = str_pad((string) ($context['invoice_id'] ?? '0'), 18, '0', STR_PAD_LEFT);
                $amountSatang = (string) round($netPaid * 100);
                return [
                    'enabled' => true,
                    'type'    => 'bill_payment',
                    'mode'    => 'payload',
                    'payload' => "|{$billerId}\r\n{$meterIdPadded}\r\n{$invIdPadded}\r\n{$amountSatang}",
                    'label'   => $qrLabel,
                ];
            }
        }

        if ($qrType === 'bank_format') {
            if ($qrId === '') {
                return ['enabled' => false];
            }
            $template = trim((string) ($org?->payment_qr_format ?? ''));
            if ($template === '') {
                $template = self::DEFAULT_BANK_FORMAT;
            }
            $ref1Source = $org?->payment_qr_ref1_source ?? 'meter_id';
            $ref2Source = $org?->payment_qr_ref2_source ?? 'invoice_id';
            $padWidth = max(0, min(32, (int) ($org?->payment_qr_ref_pad ?? 18)));

            $payload = self::renderBankFormatPayload(
                $template,
                $qrId,
                $ref1Source,
                $ref2Source,
                $padWidth,
                $context,
                $netPaid,
                (string) ($org?->org_code ?? '')
            );

            if ($payload !== '') {
                return [
                    'enabled' => true,
                    'type'    => 'bank_format',
                    'mode'    => 'payload',
                    'payload' => $payload,
                    'label'   => $qrLabel,
                ];
            }
        }

        return ['enabled' => false];
    }

    public static function renderBankFormatPayload(
        string $template,
        string $billerIdRaw,
        string $ref1Source,
        string $ref2Source,
        int $padWidth,
        array $context,
        float $netPaid,
        string $orgCode = ''
    ): string {
        $billerId = preg_replace('/\D+/', '', $billerIdRaw) ?: trim($billerIdRaw);
        if ($billerId === '') {
            return '';
        }

        $rawRef1 = self::resolveRefValue($ref1Source, $context, $orgCode, '0');
        $rawRef2 = self::resolveRefValue($ref2Source, $context, $orgCode, '0');

        $ref1 = $padWidth > 0 ? str_pad($rawRef1, $padWidth, '0', STR_PAD_LEFT) : $rawRef1;
        $ref2 = $padWidth > 0 ? str_pad($rawRef2, $padWidth, '0', STR_PAD_LEFT) : $rawRef2;

        $amountSatang = (string) round($netPaid * 100);
        $amountDecimal = number_format($netPaid, 2, '.', '');
        $amountPad10 = str_pad($amountSatang, 10, '0', STR_PAD_LEFT);

        // Support literal \r\n and \n escape sequences if saved as text
        $normalized = str_replace(['\\r\\n', '\\n', '\\r'], ["\r\n", "\n", "\r"], $template);

        return strtr($normalized, [
            '{biller_id}'     => $billerId,
            '{ref1}'          => $ref1,
            '{ref2}'          => $ref2,
            '{ref1_raw}'      => $rawRef1,
            '{ref2_raw}'      => $rawRef2,
            '{amount_satang}' => $amountSatang,
            '{amount}'        => $amountDecimal,
            '{amount_pad10}'  => $amountPad10,
            '{org_code}'      => $orgCode,
        ]);
    }

    public static function resolveRefValue(string $source, array $context, string $orgCode = '', string $fallback = '0'): string
    {
        $val = match ($source) {
            'meter_id'        => $context['meter_id'] ?? $fallback,
            'meternumber'     => $context['meternumber'] ?? ($context['meter_id'] ?? $fallback),
            'user_id'         => $context['user_id'] ?? $fallback,
            'id_card'         => preg_replace('/\D+/', '', (string) ($context['id_card'] ?? '')) ?: $fallback,
            'invoice_id'      => $context['invoice_id'] ?? $fallback,
            'acc_trans_id_fk' => $context['acc_trans_id_fk'] ?? ($context['invoice_id'] ?? $fallback),
            'inv_no'          => preg_replace('/\W+/', '', (string) ($context['inv_no'] ?? '')) ?: ($context['invoice_id'] ?? $fallback),
            'inv_period_id'   => $context['inv_period_id'] ?? $fallback,
            'org_code'        => $orgCode ?: $fallback,
            default           => $context['invoice_id'] ?? $context['meter_id'] ?? $fallback,
        };

        $cleaned = trim((string) $val);
        return $cleaned !== '' ? $cleaned : $fallback;
    }

    public static function orgConfigArray(?Organization $org): array
    {
        $qrImg = trim((string) ($org?->payment_qr_img ?? ''));
        return [
            'type'        => $org?->payment_qr_type ?? 'none',
            'id'          => trim((string) ($org?->payment_qr_id ?? '')),
            'image_url'   => $qrImg !== '' ? asset($qrImg) : '',
            'label'       => trim((string) ($org?->payment_qr_label ?? '')),
            'format'      => trim((string) ($org?->payment_qr_format ?? '')) ?: self::DEFAULT_BANK_FORMAT,
            'ref1_source' => $org?->payment_qr_ref1_source ?? 'meter_id',
            'ref2_source' => $org?->payment_qr_ref2_source ?? 'invoice_id',
            'ref_pad'     => (int) ($org?->payment_qr_ref_pad ?? 18),
            'org_code'    => trim((string) ($org?->org_code ?? '')),
        ];
    }
}
