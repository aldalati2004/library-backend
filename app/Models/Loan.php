<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use App\Enums\LoanStatus;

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
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function loanItems()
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
