<?php

declare(strict_types=1);

namespace CieloSdk\Notification;

final class NotificationParser
{
    private const CHANGE_TYPES = [
        1 => 'status_changed',
        2 => 'recurrence_created',
        3 => 'antifraud_status_changed',
        4 => 'recurrent_payment_status_changed',
        5 => 'void_denied',
        6 => 'boleto_underpaid',
        7 => 'chargeback',
        8 => 'fraud_alert',
        25 => 'partial_void_or_refund',
    ];

    /**
     * @param array<string, mixed> $payload
     * @return array{
     *     paymentId: string,
     *     recurrentPaymentId: string|null,
     *     changeType: int,
     *     changeTypeDescription: string,
     *     rawPayload: array<string, mixed>
     * }
     */
    public static function parse(array $payload): array
    {
        $changeType = (int) ($payload['ChangeType'] ?? 0);

        $recurrentPaymentId = $payload['RecurrentPaymentId'] ?? null;
        $recurrent = is_string($recurrentPaymentId) && $recurrentPaymentId !== ''
            ? $recurrentPaymentId
            : null;

        return [
            'paymentId' => (string) ($payload['PaymentId'] ?? ''),
            'recurrentPaymentId' => $recurrent,
            'changeType' => $changeType,
            'changeTypeDescription' => self::CHANGE_TYPES[$changeType] ?? 'unknown',
            'rawPayload' => $payload,
        ];
    }
}
