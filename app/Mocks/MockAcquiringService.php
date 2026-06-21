<?php

namespace App\Mocks;

use App\Services\AcquiringService;
use Illuminate\Support\Str;

class MockAcquiringService implements AcquiringService
{
    public function createPayment(int $orderId, int $amountCents, string $currency): array
    {
        // 10% падения
        if (random_int(1, 100) <= 10) {
            throw new \RuntimeException('Таймаут времени (simulated)');
        }

        $paymentId = 'acq_' . Str::uuid();
        //Тут я возвращаю уникальный id оплаты и payment_url для завершения оплаты
        return [
            'payment_id'  => $paymentId,
            'payment_url' => "https://mock-acquiring.test/pay/{$paymentId}",
        ];
    }
}
