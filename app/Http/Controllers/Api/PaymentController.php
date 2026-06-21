<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Order\OrderService;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;
class PaymentController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}
    #[OA\Post(
        path: "/orders/{order}/pay",
        summary: "Инициировать оплату заказа",
        description: "Создаёт платёж в эквайринге. Идемпотентно — повторный вызов возвращает существующий платёж",
        tags: ["Payments"],
        parameters: [
            new OA\Parameter(
                name: "order",
                in: "path",
                required: true,
                description: "ID заказа",
                schema: new OA\Schema(type: "integer")
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Платёж создан или уже существует",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "payment_id", type: "integer", example: 1),
                        new OA\Property(property: "payment_url", type: "string", example: "https://mock-acquiring.test/pay/acq_..."),
                        new OA\Property(property: "status", type: "string", example: "pending"),
                    ]
                )
            ),
            new OA\Response(response: 404, description: "Заказ не найден"),
            new OA\Response(response: 422, description: "Заказ уже в другом статусе"),
        ]
    )]
    public function pay(Order $order): JsonResponse
    {
        $payment = $this->orderService->initiatePayment($order);

        return response()->json([
            'payment_id'  => $payment->id,
            'payment_url' => $payment->payment_url,
            'status'      => $payment->status,
        ]);
    }
}
