<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Utils\HmacValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DuplicateWebhookTest extends TestCase
{
    use RefreshDatabase;

    private function makeWebhookPayload(string $paymentId, string $result): array
    {
        $payload = [
            'payment_id' => $paymentId,
            'result'     => $result,
            'timestamp'  => now()->toIso8601String(),
        ];

        $body      = json_encode($payload);
        $signature = hash_hmac('sha256', $body, config('services.acquiring.hmac_secret'));

        return compact('body', 'signature');
    }

    public function test_duplicate_webhook_does_not_double_confirm(): void
    {
        $order = Order::create([
            'status'       => OrderStatus::Paying,
            'total_amount' => 10000,
            'currency'     => 'KZT',
            'items'        => [['name' => 'Товар', 'qty' => 1, 'price' => 10000]],
        ]);

        $payment = Payment::create([
            'order_id'             => $order->id,
            'acquiring_payment_id' => 'acq_test_001',
            'status'               => PaymentStatus::Pending,
            'payment_url'          => 'https://mock.test/pay/acq_test_001',
            'amount'               => 10000,
            'currency'             => 'KZT',
        ]);

        ['body' => $body, 'signature' => $sig] = $this->makeWebhookPayload('acq_test_001', 'succeeded');

        $this->postJson('/api/webhook/acquiring', json_decode($body, true), [
            'X-Signature' => $sig,
        ])->assertOk();

        $this->postJson('/api/webhook/acquiring', json_decode($body, true), [
            'X-Signature' => $sig,
        ])->assertOk();

        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('payments', [
            'id'     => $payment->id,
            'status' => 'succeeded',
        ]);

        $this->assertDatabaseCount('order_status_histories', 1);

        $this->assertDatabaseCount('erp_outbox', 1);
    }
}
