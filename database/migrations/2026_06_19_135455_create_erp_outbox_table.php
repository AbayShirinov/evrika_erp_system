<?php

use App\Enums\ErpStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('erp_outbox', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->unique(); // один заказ = одна запись
            $table->uuid('erp_sync_id')->unique();// идемпотенционный ключ для ERP через Str uuid
            $table->enum('status', array_column(ErpStatus::cases(), 'value'))
                ->default(ErpStatus::Pending->value); // По умолчанию pending
            $table->unsignedInteger('attempts')->default(0); //Количество попыток стучаться до ERP
            $table->text('last_error')->nullable(); // Если упал скинет последнюю ошибку
            $table->timestamp('next_attempt_at')->nullable(); //Если упал скажет когда стучаться можно
            $table->timestamp('delivered_at')->nullable(); //Ура, успешный успех время доставки
            $table->timestamps();

            $table->index(['status', 'next_attempt_at']); //Индексация статуса для поиска, для удобства поиска по статусу и доставке, а именно pending и проверки next_attempt_at<=now()
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('erp_outbox');
    }
};
