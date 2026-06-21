<?php

use App\Enums\PaymentStatus;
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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained(); //Форейн кей на заказ
            $table->string('acquiring_payment_id')->unique(); // Уникальный ключ для вэбхука
            $table->enum('status', array_column(PaymentStatus::cases(), 'value'))
                ->default(PaymentStatus::Pending->value); //Статусы оплаты pending - idle, то есть ожидает оплаты
            $table->string('payment_url'); // Оплатная ссылка
            $table->unsignedBigInteger('amount'); // Minor единица (тиыны, копейки, центы)
            $table->string('currency', 3); // ISO 4217 KZT RUB USD и тд
            $table->jsonb('raw_webhook')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
