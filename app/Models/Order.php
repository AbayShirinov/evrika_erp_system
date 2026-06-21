<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use App\Enums\OrderStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Order
 *
 * @property int $id
 * @property string $status
 * @property int $total_amount
 * @property string $currency
 * @property string $items
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @property Collection|OrderStatusHistory[] $order_status_histories
 * @property Collection|Payment[] $payments
 * @property Collection|ErpOutbox[] $erp_outboxes
 *
 * @package App\Models
 */
class Order extends Model
{
	protected $table = 'orders';

	protected $casts = [
		'total_amount' => 'int',
		'items' => 'array',
        'status' => OrderStatus::class,
	];

	protected $fillable = [
		'status',
		'total_amount',
		'currency',
		'items'
	];

	public function order_status_histories()
	{
		return $this->hasMany(OrderStatusHistory::class);
	}

	public function payments()
	{
		return $this->hasMany(Payment::class);
	}

	public function erpOutbox()
	{
		return $this->hasOne(ErpOutbox::class);
	}

    public function transitionTo(OrderStatus $next, ?string $reason = null): void
    {
        $this->status->transitionTo($next);
        $from = $this->status;
        $this->status = $next;
        $this->save();
        OrderStatusHistory::create([
            'order_id'    => $this->id,
            'from_status' => $from->value,
            'to_status'   => $next->value,
            'reason'      => $reason,
        ]);
    }
}
