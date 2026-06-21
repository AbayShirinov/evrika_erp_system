<?php

use App\Enums\OrderStatus;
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
        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete(); //FK на ордерс при удалении удалить и истории
            $table->enum('from_status', array_column(OrderStatus::cases(), 'value'))->nullable(); // При переходе из статуса
            $table->enum('to_status', array_column(OrderStatus::cases(), 'value')); // Переход на статус
            $table->string('reason')->nullable(); //Причина перехода Оплачен или Доставлен в ERP
            $table->timestamp('created_at')->useCurrent(); //Тут я лишь вписываю дату создания, а обновление не нужно истории создаются сами и не обновляются
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');
    }
};
