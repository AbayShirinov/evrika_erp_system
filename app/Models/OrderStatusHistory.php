<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class OrderStatusHistory
 * 
 * @property int $id
 * @property int $order_id
 * @property string|null $from_status
 * @property string $to_status
 * @property string|null $reason
 * @property Carbon $created_at
 * 
 * @property Order $order
 *
 * @package App\Models
 */
class OrderStatusHistory extends Model
{
	protected $table = 'order_status_histories';
	public $timestamps = false;

	protected $casts = [
		'order_id' => 'int'
	];

	protected $fillable = [
		'order_id',
		'from_status',
		'to_status',
		'reason'
	];

	public function order()
	{
		return $this->belongsTo(Order::class);
	}
}
