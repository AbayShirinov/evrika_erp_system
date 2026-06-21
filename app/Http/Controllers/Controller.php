<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: "1.0.0",
    title: "Evrika ERP — Order Payment API",
    description: "Сервис оплаты заказов через эквайринг и доставки в ERP"
)]
#[OA\Server(url: "/api", description: "API server")]
abstract class Controller
{
    //
}
