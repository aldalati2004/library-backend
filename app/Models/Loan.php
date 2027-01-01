<?php

namespace App\Models;

use App\Enums\LoanStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'status',
    'delivery_address',
    'payment_method',
    'payment_status',
    'sent_at',
    'received_at',
    'returned_at',
])]
class Loan extends Model
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<LoanItem, $this>
     */
    public function loanItems(): HasMany
    {
        return $this->hasMany(LoanItem::class);
    }

    public function casts(): array
    {
        return [
            'status' => LoanStatus::class,
            'sent_at' => 'datetime',
            'received_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }
}
