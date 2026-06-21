<?php

namespace App\Services\Order;

use App\Models\Order;
use App\Models\Payment;
use App\Models\ErpOutbox;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ErpStatus;
use App\Services\AcquiringService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    public function __construct(
        private readonly AcquiringService $acquiring,
    ) {}

    public function createOrder(array $items, int $totalCents, string $currency = 'KZT'): Order
    {
        //Создаю заказ
        return Order::create(
            [
                "status" => OrderStatus::Pending,
                "total_amount" => $totalCents,
                "currency" => $currency,
                "items" => $items,
            ]
        );
    }

    public function initiatePayment(Order $order): Payment
    {
        //Возвращаю платежку если он уже оплачен или только инициирован
        $existing = $order->payments()
            ->whereIn('status', ['pending', 'succeeded'])
            ->first();

        if ($existing) {
            return $existing;
        }

        //Если заказ не в инициации то тогда
        if ($order->status !== OrderStatus::Pending) {
            throw new \DomainException("Заказ уже в статусе: {$order->status->value}");
        }

        //Вызов сервиса оплаты
        $paymentResult = $this->acquiring->createPayment(
            $order->id,
            $order->total_amount,
            $order->currency,
        );

        return DB::transaction(function () use ($order,$paymentResult) {
            //Защита от гонки
            $order = Order::lockForUpdate()->findOrFail($order->id);
            //Вторичная проверка
            $existing = $order->payments()
                ->whereIn('status', ['pending', 'succeeded'])
                ->first();

            if ($existing) {
                return $existing;
            }
            //Создаю payment
            $payment = Payment::create([
                'order_id'             => $order->id,
                'acquiring_payment_id' => $paymentResult['payment_id'],
                'status'               => PaymentStatus::Pending,
                'payment_url'          => $paymentResult['payment_url'],
                'amount'               => $order->total_amount,
                'currency'             => $order->currency,
            ]);
            //Теперь статус перевожу на готов к оплате
            $order->transitionTo(OrderStatus::Paying);
            //Возвращаю оплату
            return $payment;
        });

    }

    public function handleWebhook(string $acquiringPaymentId, string $result, array $rawPayload): void
    {
        DB::transaction(function () use ($acquiringPaymentId, $result, $rawPayload) {
            // Защита от гонок
            $payment = Payment::where('acquiring_payment_id', $acquiringPaymentId)
                ->lockForUpdate()
                ->firstOrFail();

            // Теперь у нас нет дублей т.к. статус и так в пендинге
            if ($payment->status !== PaymentStatus::Pending) {
                return;
            }
            //Защищаем от гонок
            $order = Order::lockForUpdate()->findOrFail($payment->order_id);
            //Обновляю платежку
            $payment->update([
                'status'      => $result === 'succeeded' ? PaymentStatus::Success : PaymentStatus::Failed,
                'raw_webhook' => $rawPayload,
            ]);
            //Если результат успешен то меняю статус на оплачен с сообщением оплачено
            if ($result === 'succeeded') {
                $order->transitionTo(OrderStatus::Paid, 'оплата подтверждена эквайрингом');

                // Создаю отчет что мы видим что в ERP доставка будет обеспечена, задаем erp_sync_id уникальный ключ
                ErpOutbox::create([
                    'order_id'    => $order->id,
                    'erp_sync_id' => Str::uuid(),
                    'status'      => ErpStatus::Pending,
                    'attempts'    => 0,
                ]);
            } else {
                //Тут оплата отклонена значит все что не succeeded будет считаться фейлом (например другие статусы банка)
                $order->transitionTo(OrderStatus::Failed, 'оплата отклонена эквайрингом');
            }
        });
    }
}
