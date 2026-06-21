<?php

namespace App\Mocks;

use App\Exceptions\ErpException;
use App\Models\Order;
use App\Services\ErpService;
use Illuminate\Support\Facades\Cache;

class MockErpService implements ErpService
{
    public function sendOrder(Order $order, string $syncId): array
    {
        // Идемпотентность повторный вызов возвращает тот же референс чтобы не дублироваться
        $cacheKey = "erp_order:{$syncId}";
        $existing = Cache::get($cacheKey);

        if ($existing !== null) {
            return ['erp_reference' => $existing];
        }

        // Падение в 30% случаев
        if (random_int(1, 100) <= 30) {
            throw new ErpException('ERP: Внутреняя ошибка сервиса');
        }

        $erpReference = 'ERP-' . strtoupper(substr($syncId, 0, 8));

        // Сохраню в кэше по ключу
        Cache::forever($cacheKey, $erpReference);

        return ['erp_reference' => $erpReference];
    }
}
