<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $table = 'orders';

    protected $primaryKey = 'order_id';

    protected $fillable = [
        'customer_id',
        'order_date',
        'total_amount',
        'order_status',
        'order_type',
    ];

    protected $casts = [
        'order_date' => 'datetime',
        'total_amount' => 'decimal:2',
        'cancellation_requested_at' => 'datetime',
        'cancellation_resolved_at' => 'datetime',
    ];

    public function hasPendingCancellation(): bool
    {
        return $this->order_status === 'Preparing' && $this->cancellation_request_status === 'Pending';
    }

    /** Cancellation requests first, then active work (FIFO), then history. */
    public function scopePrioritizePreparing(Builder $query): Builder
    {
        return $query
            ->orderByRaw("CASE WHEN order_status = ? AND cancellation_request_status = ? THEN 0 WHEN order_status = ? THEN 1 ELSE 2 END", ['Preparing', 'Pending', 'Preparing'])
            ->orderByRaw("CASE WHEN order_status = ? AND cancellation_request_status = ? THEN cancellation_requested_at END ASC", ['Preparing', 'Pending'])
            ->orderByRaw("CASE WHEN order_status = ? THEN order_date END ASC", ['Preparing'])
            ->orderByRaw("CASE WHEN order_status = ? THEN order_id END ASC", ['Preparing'])
            ->orderByDesc('order_date')
            ->orderByDesc('order_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id', 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id', 'order_id');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class, 'order_id', 'order_id');
    }

    public function delivery(): HasOne
    {
        return $this->hasOne(Delivery::class, 'order_id', 'order_id');
    }
}