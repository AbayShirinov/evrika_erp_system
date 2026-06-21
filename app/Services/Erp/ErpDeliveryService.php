<?php

namespace App\Services\Erp;

use App\Enums\ErpStatus;
use App\Enums\OrderStatus;
use App\Exceptions\ErpException;
use App\Models\ErpOutbox;
use App\Models\Order;
use App\Services\ErpService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ErpDeliveryService
{
    //Тут выставляю временные метки они будут менять attempt 1,2,3,4,5 ,5 + ну если сервис отвалился
    //Будет до бесконечности крутить педали как у велосипеда если ERP умирает и не оживает потолок 600 секунд (10 минут)
    //Таким образом наша задача добить erp и отправить оплаченный заказ в ERP даже если он умирает чаще чем думаем
    private const BACKOFF = [30, 60, 120, 300, 600];

    public function __construct(
        private readonly ErpService $erp,
    ) {}

    public function processOutbox(): void
    {
        $entries = ErpOutbox::where('status', ErpStatus::Pending)
            ->where(function ($q) {
                $q->whereNull('next_attempt_at')
                    ->orWhere('next_attempt_at', '<=', now());
            })
            ->with('order')
            ->orderBy('created_at')
            ->limit(50)
            ->get();

        foreach ($entries as $entry) {
            $this->deliver($entry);
        }
    }

    private function deliver(ErpOutbox $entry): void
    {
        try {
            $result = $this->erp->sendOrder($entry->order, $entry->erp_sync_id);

            DB::transaction(function () use ($entry) {
                $entry->update([
                    'status'       => ErpStatus::Delivered,
                    'delivered_at' => now(),
                    'last_error'   => null,
                ]);

                $order = Order::lockForUpdate()->findOrFail($entry->order_id);
                $order->transitionTo(OrderStatus::Completed, 'ERP подтвердил получение');
            });

        } catch (ErpException|\RuntimeException $e) {
            $attempts = $entry->attempts + 1;
            $delay    = self::BACKOFF[min($attempts - 1, count(self::BACKOFF) - 1)];

            $entry->update([
                'attempts'        => $attempts,
                'last_error'      => $e->getMessage(),
                'next_attempt_at' => Carbon::now()->addSeconds($delay),
            ]);
        }
    }
}
