<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use App\Enums\ErpStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class ErpOutbox
 *
 * @property int $id
 * @property int $order_id
 * @property uuid $erp_sync_id
 * @property string $status
 * @property int $attempts
 * @property string|null $last_error
 * @property Carbon|null $next_attempt_at
 * @property Carbon|null $delivered_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @property Order $order
 *
 * @package App\Models
 */
class ErpOutbox extends Model
{
	protected $table = 'erp_outbox';

	protected $casts = [
		'order_id' => 'int',
		'erp_sync_id' => 'string',
		'attempts' => 'int',
		'next_attempt_at' => 'datetime',
		'delivered_at' => 'datetime',
        'status'=>ErpStatus::class
	];

	protected $fillable = [
		'order_id',
		'erp_sync_id',
		'status',
		'attempts',
		'last_error',
		'next_attempt_at',
		'delivered_at'
	];

	public function order()
	{
		return $this->belongsTo(Order::class);
	}
}
