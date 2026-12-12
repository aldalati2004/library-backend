<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'author_id',
    'category_id',
    'title',
    'description',
    'price',
    'stock_quantity',
])]

class Book extends Model
{
    use SoftDeletes;

    public function author()
    {
        return $this->belongsTo(Author::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function images()
    {
        return $this->hasMany(BookImage::class)->orderBy('sort_order');
    }

    public function primaryImage()
    {
        return $this->hasOne(BookImage::class)
            ->where('is_primary', true);
    }

    public function loanItems()
    {
        return $this->hasMany(LoanItem::class);
    }

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stock_quantity' => 'integer',
        ];
    }
}
