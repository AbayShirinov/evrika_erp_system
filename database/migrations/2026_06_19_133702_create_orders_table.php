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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->enum('status', array_column(OrderStatus::cases(), 'value'))
                ->default(OrderStatus::Pending->value); // По умолчанию pending
            $table->unsignedBigInteger('total_amount'); //минорная единица (копейки, тиыны, центы) 1500.00 KZT → 150000 (тиын)
            $table->string('currency', 3)->default('KZT'); //ISO 4217 KZT USD RUB
            $table->jsonb('items'); //Товары "items": {"name": "Товар","qty": 1,"price": 10000}],
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
