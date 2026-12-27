<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    public const PENDING = 'pending';

    public const SUCCESS = 'success';

    public const FAILED = 'failed';

    // Đã trả tiền nhưng đơn không còn chờ thanh toán, cần hoàn lại.
    public const REFUND_NEEDED = 'refund_needed';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'confirmed_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'transaction_ref';
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
