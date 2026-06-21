# Система обработки заказов и интеграции с ERP
- Согласно задаче, где создается заказ - оплачивается и улатает в ERP
- Основная цель добить ERP и гарантировать что оплаченный заказ улетит в ERP

# Архитектура
- Backend: PHP 8.3 + Laravel 13.
- База: PostgreSQL 16
- Очереди и кэш: Redis 7 + Laravel Queue.
- Инфраструктура: Docker / Docker Compose.
- Тесты: PHPUnit (упор на Feature-тесты).

# Как это устроено
- Подробнее в architecture.md
- Но коротко orders->payment->erp_outbox->orders
- Enums - Статусы
- Mocks - Сервисы тестовые иммитаторы
- Services - Erp реализация сервиса ERP (Для контроллера) и OrderService (Для контроллера) и два интерфейса
- Injection - AppServiceProvider там реализованы Mock конечно можно будет написать callback функцию с проверкой среды (dev,stage,prod) и менять, но это тестовое
- Injection - А Сервисы инджектятся стандартно через Контроллеры
- Jobs - DeliverToErpJob - диспатчится в console.php
- P.S. Добавил MockAcquiringService и MockErpService они тестовые и как раз симулируют работу

# Запуск
- Можно скопировать содержимое .env.example в .env ничего секретного там нет
```bash
   docker compose up --build
```
- Поднимутся 4 контейнера - order_app, order_worker, order_postgres и order_redis
- Для тестов запускаем
```bash
   docker exec -it order_app php artisan test
```

# Endpoints
API Endpoints
- GET /api/documentation Удобнее через Swagger
- POST /api/orders Создать заказ
- POST /api/orders/{id}/pay Инициировать оплату
- GET /api/orders/{id} Статус заказа
- POST /api/webhook/acquiring Вебхук эквайринга
- POST /api/test/webhook/sign Генерация подписи (Отдает готовый ответ с защищенным ключом)

# Порядок действий
- Создаем новый заказ через POST /api/orders. Получаем ID заказа.
- Запускаем процесс оплаты через POST /api/orders/{id}/pay. Получаем payment_url и переходим в статус paying
- Используете POST /api/test/webhook/sign для получения валидной подписи (X-Signature) и тела запроса, чтобы сымитировать ответ от эквайринга.
- Отправляем POST /api/webhook/acquiring с полученной подписью. Система верифицирует данные, обновляет статус заказа на paid и создает запись в erp_outbox
- Через минуту проверяем GET /api/orders/{id}. Статус должен смениться на completed, а в поле erp_outbox статус должен быть delivered. В order_status_histories появится вся цепочка переходов. (Это если успешно)
- А если заказ создан и оплачен, то ждем пока ERP добьют до состояния успешно попытками


