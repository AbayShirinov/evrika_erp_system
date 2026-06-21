<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;
class TestController extends Controller
{
    //Этот хук я создал чтобы можно было генерить данные для отправки в сторону acquiring
    //Тут будет уже сгенерированный SECURE отбанка HMAC когда мы собираем данные н-р данные.данные_2.секретный_токен
    #[OA\Post(
        path: "/test/webhook/sign",
        summary: "Сгенерировать подписанный webhook payload",
        description: "Вспомогательный эндпоинт для тестирования. Считает HMAC подпись для тела вебхука, чтобы вручную отправить его на /webhook/acquiring",
        tags: ["Testing"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["payment_id", "result"],
                properties: [
                    new OA\Property(property: "payment_id", type: "string", example: "acq_f42ff6fd-7c6b-4c2b-b177-410f3138152a"),
                    new OA\Property(property: "result", type: "string", enum: ["succeeded", "failed"], example: "succeeded"),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Готовый payload с подписью",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "payload", type: "object"),
                        new OA\Property(property: "body", type: "string", description: "Сырое тело — отправлять именно его, без изменений"),
                        new OA\Property(property: "signature", type: "string", description: "Значение для заголовка X-Signature"),
                    ]
                )
            ),
        ]
    )]
    public function signWebhook(Request $request): JsonResponse
    {
        $data = $request->validate([
            'payment_id' => ['required', 'string'],
            'result'     => ['required', 'in:succeeded,failed'],
        ]);

        $payload = [
            'payment_id' => $data['payment_id'],
            'result'     => $data['result'],
            'timestamp'  => now()->toIso8601String(),
        ];

        $body      = json_encode($payload);
        $signature = hash_hmac('sha256', $body, config('services.acquiring.hmac_secret'));

        return response()->json([
            'payload'   => $payload,
            'body'      => $body,
            'signature' => $signature,
        ]);
    }
}
