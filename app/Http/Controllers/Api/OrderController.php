<?php

namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateOrderRequest;
use App\Models\Order;
use App\Services\Order\OrderService;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;
class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}
    #[OA\Post(
        path: "/orders",
        summary: "Создать заказ",
        tags: ["Orders"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["items", "total_amount"],
                properties: [
                    new OA\Property(
                        property: "items",
                        type: "array",
                        items: new OA\Items(
                            properties: [
                                new OA\Property(property: "name", type: "string", example: "Товар"),
                                new OA\Property(property: "qty", type: "integer", example: 1),
                                new OA\Property(property: "price", type: "integer", example: 10000, description: "Цена в минорных единицах"),
                            ]
                        )
                    ),
                    new OA\Property(property: "total_amount", type: "integer", example: 10000, description: "Сумма в тиынах/копейках/центах"),
                    new OA\Property(property: "currency", type: "string", example: "KZT", default: "KZT"),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "Заказ создан",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "id", type: "integer", example: 1),
                        new OA\Property(property: "status", type: "string", example: "pending"),
                        new OA\Property(property: "total_amount", type: "integer", example: 10000),
                        new OA\Property(property: "currency", type: "string", example: "KZT"),
                    ]
                )
            ),
            new OA\Response(response: 422, description: "Ошибка валидации"),
        ]
    )]
    public function store(CreateOrderRequest $request): JsonResponse
    {
        $order = $this->orderService->createOrder(
            $request->items,
            $request->total_amount,
            $request->input('currency', 'KZT'),
        );

        return response()->json($order, 201);
    }
    #[OA\Get(
        path: "/orders/{order}",
        summary: "Получить статус заказа",
        description: "Возвращает статус заказа, платежа, передачи в ERP и полную историю переходов",
        tags: ["Orders"],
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
                description: "Данные заказа",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "id", type: "integer"),
                        new OA\Property(property: "status", type: "string", example: "completed"),
                        new OA\Property(property: "payments", type: "array", items: new OA\Items(type: "object")),
                        new OA\Property(property: "erp_outbox", type: "object"),
                        new OA\Property(property: "order_status_histories", type: "array", items: new OA\Items(type: "object")),
                    ]
                )
            ),
            new OA\Response(response: 404, description: "Заказ не найден"),
        ]
    )]
    public function show(Order $order): JsonResponse
    {
        $order->load(['payments', 'erpOutbox', 'order_status_histories']);

        return response()->json($order);
    }
}
