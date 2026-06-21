<?php

namespace Tests\Feature;

use App\Services\AcquiringService;
use App\Services\ErpService;
use App\Services\Erp\ErpDeliveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FullOrderFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_order_flow_from_pending_to_completed(): void
    {
        // Мокаем внешние сервисы
        $this->mock(AcquiringService::class, function ($mock) {
            $mock->shouldReceive('createPayment')
                ->once()
                ->andReturn([
                    'payment_id'  => 'acq_flow_001',
                    'payment_url' => 'https://mock.test/pay/acq_flow_001',
                ]);
        });

        $this->mock(ErpService::class, function ($mock) {
            $mock->shouldReceive('sendOrder')
                ->once()
                ->andReturn(['erp_reference' => 'ERP-FLOW001']);
        });

        // 1. Создаём заказ
        $response = $this->postJson('/api/orders', [
            'items'        => [['name' => 'Товар', 'qty' => 1, 'price' => 10000]],
            'total_amount' => 10000,
            'currency'     => 'KZT',
        ]);
        $response->assertStatus(201);
        $orderId = $response->json('id');

        // 2. Инициируем оплату
        $this->postJson("/api/orders/{$orderId}/pay")->assertOk();

        // 3. Вебхук от эквайринга
        $payload = [
            'payment_id' => 'acq_flow_001',
            'result'     => 'succeeded',
            'timestamp'  => now()->toIso8601String(),
        ];
        $body      = json_encode($payload);
        $signature = hash_hmac('sha256', $body, config('services.acquiring.hmac_secret'));

        $this->postJson('/api/webhook/acquiring', $payload, [
            'X-Signature' => $signature,
        ])->assertOk();

        // Заказ в paid, outbox создан
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => 'paid']);
        $this->assertDatabaseHas('erp_outbox', ['order_id' => $orderId, 'status' => 'pending']);

        // 4. Доставка в ERP
        app(ErpDeliveryService::class)->processOutbox();

        // 5. Проверяем финальный статус
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => 'completed']);
        $this->assertDatabaseHas('erp_outbox', ['order_id' => $orderId, 'status' => 'delivered']);

        // История переходов
        $this->assertDatabaseCount('order_status_histories', 3); // pending→paying, paying→paid, paid→completed
    }
}
