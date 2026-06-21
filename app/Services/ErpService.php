<?php

namespace App\Services;

use App\Exceptions\ErpException;
use App\Models\Order;

interface ErpService
{
    /**
     * @param string $syncId  — стабильный idempotency key, ERP дедуплицирует по нему
     * @return array{erp_reference: string}
     * @throws ErpException
     */
    public function sendOrder(Order $order, string $syncId): array;
}
