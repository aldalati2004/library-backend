<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'description'])]
class Category extends Model
{
    use SoftDeletes;

    public function books()
    {
        return $this->hasMany(Book::class);
    }

    
}
