<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['book_id', 'image_path', 'is_primary', 'sort_order'])]

class BookImage extends Model
{
    public function book()
    {
        return $this->belongsTo(Book::class);
    }    

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
