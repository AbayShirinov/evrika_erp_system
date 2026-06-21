<?php

namespace App\Services;

interface AcquiringService
{
    /**
     * @return array{payment_id: string, payment_url: string}
     */
    public function createPayment(int $orderId, int $amountCents, string $currency): array;
}
