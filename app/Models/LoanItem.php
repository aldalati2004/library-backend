<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'loan_id',
    'book_id',
    'quantity',
    'unit_price',
    'return_date',
    'returned_at',
])]

class LoanItem extends Model
{
    public function loan()
    {
        return $this->belongsTo(Loan::class);
    }

    public function book()
    {
        return $this->belongsTo(Book::class);
    }
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'return_date' => 'date',
            'returned_at' => 'datetime',
        ];
    }
}
