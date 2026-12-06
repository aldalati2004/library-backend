<?php

namespace App\QueryFilters;

use App\Models\Category;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;

class CategoryFilter
{
    public function apply(): QueryBuilder
    {
        return QueryBuilder::for(Category::class)
            ->allowedFilters(
                AllowedFilter::partial('name'),
            )
            ->allowedSorts(
                'id',
                'name',
                'created_at',
            )
            ->defaultSort('-id');
    }
}