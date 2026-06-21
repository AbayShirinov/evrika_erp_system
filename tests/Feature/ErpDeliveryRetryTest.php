<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\ErpException;
use App\Models\ErpOutbox;
use App\Models\Order;
use App\Models\Payment;
use App\Services\ErpService;
use App\Services\Erp\ErpDeliveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErpDeliveryRetryTest extends TestCase
{
    use RefreshDatabase;

    public function test_erp_retries_after_failure_and_eventually_delivers(): void
    {
        // ERP сначала падает, потом успешно
        $this->mock(ErpService::class, function ($mock) {
            $mock->shouldReceive('sendOrder')
                ->once()
                ->andThrow(new ErpException('ERP недоступен'));

            $mock->shouldReceive('sendOrder')
                ->once()
                ->andReturn(['erp_reference' => 'ERP-12345678']);
        });

        $order = Order::create([
            'status'       => OrderStatus::Paid,
            'total_amount' => 10000,
            'currency'     => 'KZT',
            'items'        => [['name' => 'Товар', 'qty' => 1, 'price' => 10000]],
        ]);

        \App\Models\ErpOutbox::create([
            'order_id'    => $order->id,
            'erp_sync_id' => \Illuminate\Support\Str::uuid(),
            'status'      => \App\Enums\ErpStatus::Pending,
            'attempts'    => 0,
        ]);

        $service = app(ErpDeliveryService::class);

        // Первая попытка ну если ERP падает
        $service->processOutbox();

        $this->assertDatabaseHas('erp_outbox', [
            'order_id' => $order->id,
            'status'   => 'pending',
            'attempts' => 1,
        ]);

        // Сбрасываем next_attempt_at чтобы не ждать backoff
        ErpOutbox::where('order_id', $order->id)
            ->update(['next_attempt_at' => now()->subMinute()]);

        // Вторая попытка — ERP отвечает
        $service->processOutbox();

        $this->assertDatabaseHas('erp_outbox', [
            'order_id' => $order->id,
            'status'   => 'delivered',
        ]);

        $this->assertDatabaseHas('orders', [
            'id'     => $order->id,
            'status' => 'completed',
        ]);
    }
}
