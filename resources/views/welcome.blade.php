<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Evrika ERP</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: #0f172a;
            color: #e2e8f0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }

        .badge {
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #38bdf8;
            margin-bottom: 1.5rem;
        }

        h1 {
            font-size: 2.5rem;
            font-weight: 700;
            color: #f8fafc;
            margin-bottom: 0.75rem;
            letter-spacing: -0.02em;
        }

        .subtitle {
            color: #94a3b8;
            font-size: 1rem;
            margin-bottom: 3rem;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1rem;
            max-width: 800px;
            width: 100%;
            margin-bottom: 3rem;
        }

        .card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 0.75rem;
            padding: 1.25rem 1.5rem;
        }

        .card-label {
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #64748b;
            margin-bottom: 0.4rem;
        }

        .card-value {
            font-size: 0.95rem;
            color: #e2e8f0;
            font-weight: 500;
        }

        .endpoints {
            max-width: 800px;
            width: 100%;
        }

        .endpoints-title {
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #64748b;
            margin-bottom: 0.75rem;
        }

        .endpoint {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.65rem 0;
            border-bottom: 1px solid #1e293b;
            font-size: 0.875rem;
        }

        .method {
            font-weight: 700;
            font-size: 0.7rem;
            letter-spacing: 0.05em;
            min-width: 42px;
            text-align: center;
            padding: 0.2rem 0.4rem;
            border-radius: 0.25rem;
        }

        .get  { color: #34d399; background: #064e3b22; }
        .post { color: #38bdf8; background: #0c4a6e22; }

        .path { color: #cbd5e1; font-family: 'SF Mono', 'Fira Code', monospace; }
        .desc { color: #64748b; margin-left: auto; font-size: 0.8rem; }

        .footer {
            margin-top: 3rem;
            color: #334155;
            font-size: 0.8rem;
        }
    </style>
</head>
<body>

<div class="badge">Evrika ERP · Payment Service</div>

<h1>Order & ERP Delivery</h1>
<p class="subtitle">Сервис оплаты заказов и доставки в ERP</p>

<div class="grid">
    <div class="card">
        <div class="card-label">Stack</div>
        <div class="card-value">PHP 8.3 · Laravel 13</div>
    </div>
    <div class="card">
        <div class="card-label">Database</div>
        <div class="card-value">PostgreSQL 16</div>
    </div>
    <div class="card">
        <div class="card-label">Queue</div>
        <div class="card-value">Redis 7</div>
    </div>
    <div class="card">
        <div class="card-label">Delivery</div>
        <div class="card-value">Outbox Pattern</div>
    </div>
</div>

<div class="endpoints">
    <div class="endpoints-title">API Endpoints</div>

    <div class="endpoint">
        <span class="method post">POST</span>
        <span class="path">/api/orders</span>
        <span class="desc">Создать заказ</span>
    </div>
    <div class="endpoint">
        <span class="method post">POST</span>
        <span class="path">/api/orders/{id}/pay</span>
        <span class="desc">Инициировать оплату</span>
    </div>
    <div class="endpoint">
        <span class="method get">GET</span>
        <span class="path">/api/orders/{id}</span>
        <span class="desc">Статус заказа</span>
    </div>
    <div class="endpoint">
        <span class="method post">POST</span>
        <span class="path">/api/webhook/acquiring</span>
        <span class="desc">Вебхук эквайринга</span>
    </div>
    <div class="endpoint">
        <span class="method post">POST</span>
        <span class="path">/api/test/webhook/sign</span>
        <span class="desc">Генерация подписи</span>
    </div>
</div>

<div class="footer">pending → paying → paid → completed</div>

</body>
</html>
