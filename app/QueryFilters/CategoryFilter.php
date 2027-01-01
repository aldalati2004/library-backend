<?php

namespace App\QueryFilters;

use App\Models\Category;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class CategoryFilter
{
    /**
     * @return QueryBuilder<Category>
     */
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
