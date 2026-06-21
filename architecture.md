# Architecture
Я бы мог использовать Laravel DDD чистую архитектуру
Но как видно из-задачи такой задачи не стояло
Поэтому использую чистую реализацию Laravel обычную реализацию
http://localhost:8000/api/documentation <- Вот тут swagger документация

## Как реализовал

Сервис проводит заказ через три шага:

POST /orders — создаю заказ, статус pending
POST /orders/{id}/pay — вызываю эквайринг, статус paying
POST /webhook/acquiring — получаю результат, при успехе -> paid, а если провал то failed
Worker - доставляю в ERP, статус completed
Ну еще и добавил в TestController для генерации секретного ключа от оплаты для тестовой среды (X-Signature в заголовке)

## Логика
- Все модели и миграции я расписал, там можно почитать мои комментарии
- Сначала создаем заказ
- Инициируем оплату
- Имитируем сервис оплаты он может дать нам оплачен/не оплачен (по не оплачено ввел в допущения)
- Если оплачено то создаю erp_outbox - статус который будет pending затем наш шедулер (каждую 1 минуту) DeliverToErpJob (Redis)
- Потом сервис ErpDeliveryService::processOutbox() берет из queue и условием SELECT * FROM erp_outbox WHERE status='pending' AND next_attempt_at <= now()
- И начинает стучаться в deliver который иммитирует работу ERP с 30% случаев падения (ErpDeliveryService который в Mock)
- Так если он упал наш счетчик растет attempt, будет крутиться как велосипед с таймингами 30-60 и тд до 600 секунд
- Если ERP не упал и все отлично outbox становится delivered и меняет order - completed

## Допущения

- failed — терминальный статус. Повторная оплата неудачного заказа не предусмотрена в рамках задания клиент создаёт новый заказ.
  При необходимости легко расширяется: failed → pending с новым переходом
  в OrderStatus::transitionTo()
- Но если бы нужно было бы я бы подсоединил отдельную модель Transaction (charge/refund) к заказу и отслеживал оплаты через транзакции и успешная сразу бы меняла статус
- Аутентификация и авторизация не реализованы по условию задания не требовались
- Я бы мог использовать Laravel DDD чистую архитектуру.  Но как видно из-задачи такой задачи не стояло


## Почему Outbox Pattern

Главная проблема: как гарантировать что оплаченный заказ попадёт в ERP, даже если ERP в момент оплаты упал или отвалился
Решил через outbox таблицу. При переходе заказа в paid создаю запись в erp_outbox в той же транзакции, что и сам переход. Это атомарно либо оба изменения прошли, либо ни одно. Gap невозможен
Отдельный воркер каждую минуту забирает pending записи и пытается доставить.
При ошибке  бэкофф будет расти (30s -> 60s -> 120s -> 300s -> 600s), статус остаётся pending. Заказ дойдёт до ERP рано или поздно автоматически.

## Идемпотентность

**Вебхук эквайринга**  эквайринг может прислать одно и то же дважды:
- acquiring_payment_id уникален на уровне БД
- При обработке беру lockForUpdate на строку payment
- Если статус уже не pending — просто возвращаю 200 без действий
- HMAC подпись проверяю до любой бизнес-логики, потому что это гарантирует подлинность ответа именно от банка

**Доставка в ERP**  воркер может повторить вызов много раз:
- erp_sync_id генерирую один раз при создании outbox записи
- Передаю в ERP как ключ идемпотентности
- ERP запоминает его и при повторе возвращает тот же ответ

**Повторный POST /pay** — клиент может нажать дважды:
- Проверяю наличие активного платежа до вызова эквайринга
- После lockForUpdate — повторная проверка на случай гонки

## Транзакционные границы
POST /pay | создание Payment + order -> paying
webhook succeeded | Payment -> succeeded + order -> paid + ErpOutbox создание
ERP deliver | ErpOutbox -> delivered + order -> completed
Внешние HTTP вызовы (эквайринг, ERP) делаю вне транзакций т.к. нельзя держать транзакцию открытой пока ждёшь ответа от внешнего сервиса.

## State machine

pending -> paying -> paid -> completed
                 ->failed

Переходы валидирую в OrderStatus::transitionTo().
Невалидный переход бросает DomainException случайно перепрыгнуть статус невозможно.

## Если бы нагрузка бы возросла

- Запустил бы несколько воркеров для outbox — lockForUpdate защитит от двойной обработки
- Партиционировал бы order_status_histories по дате — она растёт быстро
- Вынес бы ERP доставку в отдельную очередь с приоритетами
- Добавил бы мониторинг застрявших заказов — alert если attempts > 5


## RoadMap для проверки (для удобства)
1. Создаем заказ
   curl -X 'POST' \
   'http://localhost:8000/api/orders' \
   -H 'accept: application/json' \
   -H 'Content-Type: application/json' \
   -H 'X-CSRF-TOKEN: ' \
   -d '{
   "items": [
   {
   "name": "Товар",
   "qty": 1,
   "price": 10000
   }
   ],
   "total_amount": 10000,
   "currency": "KZT"
   }'

Получаем
{
"status": "pending",
"total_amount": 10000,
"currency": "KZT",
"items": [
{
"name": "Товар",
"qty": 1,
"price": 10000
}
],
"updated_at": "2026-06-21T05:56:33.000000Z",
"created_at": "2026-06-21T05:56:33.000000Z",
"id": 1
}

2.Инициируем оплату
curl -X 'POST' \
'http://localhost:8000/api/orders/1/pay' \
-H 'accept: application/json' \
-H 'X-CSRF-TOKEN: ' \
-d ''
Получаем
{
"payment_id": 1,
"payment_url": "https://mock-acquiring.test/pay/acq_05ef58e1-e307-49d3-9c5b-24b35cfaa235",
"status": "pending"
}

3. Для тестовой среды генерируем - секретный ключ для проведения оплаты
   curl -X 'POST' \
   'http://localhost:8000/api/test/webhook/sign' \
   -H 'accept: application/json' \
   -H 'Content-Type: application/json' \
   -H 'X-CSRF-TOKEN: ' \
   -d '{
   "payment_id": "acq_05ef58e1-e307-49d3-9c5b-24b35cfaa235",
   "result": "succeeded"
   }'
   Получаем готовый payload для отправки оплаты
   {
   "payload": {
   "payment_id": "acq_05ef58e1-e307-49d3-9c5b-24b35cfaa235",
   "result": "succeeded",
   "timestamp": "2026-06-21T05:58:39+00:00"
   },
   "body": "{\"payment_id\":\"acq_05ef58e1-e307-49d3-9c5b-24b35cfaa235\",\"result\":\"succeeded\",\"timestamp\":\"2026-06-21T05:58:39+00:00\"}",
   "signature": "e8d77031b8c8845653b3d2a990b68b5f1bcb0f03277e6ab3b00312ec3a0046dd"
   }

4. Имитируем работу Эквайринга

curl -X 'POST' \
'http://localhost:8000/api/webhook/acquiring' \
-H 'accept: application/json' \
-H 'X-Signature: e8d77031b8c8845653b3d2a990b68b5f1bcb0f03277e6ab3b00312ec3a0046dd' \
-H 'Content-Type: application/json' \
-H 'X-CSRF-TOKEN: ' \
-d '{
"payment_id": "acq_05ef58e1-e307-49d3-9c5b-24b35cfaa235",
"result": "succeeded",
"timestamp": "2026-06-21T05:58:39+00:00"
}'
В случае успешной декомпозиции получаем (токены прошли и верифицированы)
{
"ok": true
}

5. Ожидаем отправки в ERP (ежеминутная проверка и отправка via erp_outbox) каждую минуту
   curl -X 'GET' \
   'http://localhost:8000/api/orders/1' \
   -H 'accept: application/json' \
   -H 'X-CSRF-TOKEN: '
   Получаем
   {
   "id": 1,
   "status": "completed",
   "total_amount": 10000,
   "currency": "KZT",
   "items": [
   {
   "qty": 1,
   "name": "Товар",
   "price": 10000
   }
   ],
   "created_at": "2026-06-21T05:56:33.000000Z",
   "updated_at": "2026-06-21T06:01:02.000000Z",
   "payments": [
   {
   "id": 1,
   "order_id": 1,
   "acquiring_payment_id": "acq_05ef58e1-e307-49d3-9c5b-24b35cfaa235",
   "status": "succeeded",
   "payment_url": "https://mock-acquiring.test/pay/acq_05ef58e1-e307-49d3-9c5b-24b35cfaa235",
   "amount": 10000,
   "currency": "KZT",
   "raw_webhook": {
   "result": "succeeded",
   "timestamp": "2026-06-21T05:58:39+00:00",
   "payment_id": "acq_05ef58e1-e307-49d3-9c5b-24b35cfaa235"
   },
   "created_at": "2026-06-21T05:57:11.000000Z",
   "updated_at": "2026-06-21T06:00:07.000000Z"
   }
   ],
   "erp_outbox": {
   "id": 1,
   "order_id": 1,
   "erp_sync_id": "61aaaf35-6f7e-4424-ba78-c2ca2a645a70",
   "status": "delivered",
   "attempts": 0,
   "last_error": null,
   "next_attempt_at": null,
   "delivered_at": "2026-06-21T06:01:02.000000Z",
   "created_at": "2026-06-21T06:00:07.000000Z",
   "updated_at": "2026-06-21T06:01:02.000000Z"
   },
   "order_status_histories": [
   {
   "id": 1,
   "order_id": 1,
   "from_status": "pending",
   "to_status": "paying",
   "reason": null,
   "created_at": "2026-06-21 05:57:11"
   },
   {
   "id": 2,
   "order_id": 1,
   "from_status": "paying",
   "to_status": "paid",
   "reason": "оплата подтверждена эквайрингом",
   "created_at": "2026-06-21 06:00:08"
   },
   {
   "id": 3,
   "order_id": 1,
   "from_status": "paid",
   "to_status": "completed",
   "reason": "ERP подтвердил получение",
   "created_at": "2026-06-21 06:01:02"
   }
   ]
   }


Проверяю тесты
docker exec -it order_app php artisan test

PASS  Tests\Unit\ExampleTest
✓ that true is true

PASS  Tests\Feature\DuplicatePaymentTest
✓ repeated pay does not create second payment                                                                                                                                                                              0.30s

PASS  Tests\Feature\DuplicateWebhookTest
✓ duplicate webhook does not double confirm                                                                                                                                                                                0.03s

PASS  Tests\Feature\ErpDeliveryRetryTest
✓ erp retries after failure and eventually delivers                                                                                                                                                                        0.03s

PASS  Tests\Feature\ExampleTest
✓ the application returns a successful response                                                                                                                                                                            0.02s

PASS  Tests\Feature\FullOrderFlowTest
✓ full order flow from pending to completed                                                                                                                                                                                0.04s

Tests:    6 passed (26 assertions)
Duration: 0.49s





