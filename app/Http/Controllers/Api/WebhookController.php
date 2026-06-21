<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Order\OrderService;
use App\Utils\HmacValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;
class WebhookController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}
    #[OA\Post(
        path: "/webhook/acquiring",
        summary: "Вебхук от эквайринга",
        description: "Принимает результат оплаты. Подпись проверяется через HMAC-SHA256 в заголовке X-Signature. Идемпотентно — повторный вебхук не задваивает подтверждение",
        tags: ["Webhooks"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["payment_id", "result", "timestamp"],
                properties: [
                    new OA\Property(property: "payment_id", type: "string", example: "acq_f42ff6fd-7c6b-4c2b-b177-410f3138152a"),
                    new OA\Property(property: "result", type: "string", enum: ["succeeded", "failed"], example: "succeeded"),
                    new OA\Property(property: "timestamp", type: "string", format: "date-time", example: "2026-06-19T16:18:52+00:00"),
                ]
            )
        ),
        parameters: [
            new OA\Parameter(
                name: "X-Signature",
                in: "header",
                required: true,
                description: "HMAC-SHA256 подпись тела запроса",
                schema: new OA\Schema(type: "string")
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Вебхук обработан",
                content: new OA\JsonContent(
                    properties: [new OA\Property(property: "ok", type: "boolean", example: true)]
                )
            ),
            new OA\Response(response: 401, description: "Неверная подпись"),
            new OA\Response(response: 422, description: "Ошибка валидации"),
        ]
    )]
    public function acquiring(Request $request): JsonResponse
    {
        $data = $request->validate([
            'payment_id' => ['required', 'string'],
            'result'     => ['required', 'in:succeeded,failed'],
            'timestamp'  => ['required', 'string'],
        ]);
        // В Swagger есть небольшой баг в виде переформатировки тела с пробелами
        $canonicalBody = json_encode([
            'payment_id' => $data['payment_id'],
            'result'     => $data['result'],
            'timestamp'  => $data['timestamp'],
        ]);
        // Валидация HMAC подписи
        $signature = $request->header('X-Signature', '');

        if (! HmacValidator::verify($canonicalBody, $signature)) {
            return response()->json(['error' => 'Токены не валидный'], 401);
        }

        $this->orderService->handleWebhook(
            $data['payment_id'],
            $data['result'],
            $request->all(),
        );

        return response()->json(['ok' => true]);
    }
}
