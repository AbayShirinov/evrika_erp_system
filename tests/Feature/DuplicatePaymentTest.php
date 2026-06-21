<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DuplicatePaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_repeated_pay_does_not_create_second_payment(): void
    {
        $order = Order::create([
            'status'       => OrderStatus::Pending,
            'total_amount' => 10000,
            'currency'     => 'KZT',
            'items'        => [['name' => 'Товар', 'qty' => 1, 'price' => 10000]],
        ]);

        // Первый вызов
        $this->postJson("/api/orders/{$order->id}/pay")
            ->assertOk();

        // Второй вызов
        $this->postJson("/api/orders/{$order->id}/pay")
            ->assertOk();

        // Проверю один платеж
        $this->assertDatabaseCount('payments', 1);
    }
}
