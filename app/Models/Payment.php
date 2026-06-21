<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use App\Enums\PaymentStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Payment
 *
 * @property int $id
 * @property int $order_id
 * @property string $acquiring_payment_id
 * @property string $status
 * @property string $payment_url
 * @property int $amount
 * @property string $currency
 * @property string|null $raw_webhook
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @property Order $order
 *
 * @package App\Models
 */
class Payment extends Model
{
	protected $table = 'payments';

	protected $casts = [
		'order_id' => 'int',
		'amount' => 'int',
		'raw_webhook' => 'array',
        'status' => PaymentStatus::class,
	];

	protected $fillable = [
		'order_id',
		'acquiring_payment_id',
		'status',
		'payment_url',
		'amount',
		'currency',
		'raw_webhook'
	];

	public function order()
	{
		return $this->belongsTo(Order::class);
	}
}
