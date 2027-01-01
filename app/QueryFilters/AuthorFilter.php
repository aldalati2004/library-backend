<?php

namespace App\QueryFilters;

use App\Models\Author;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class AuthorFilter
{
    /**
     * @return QueryBuilder<Author>
     */
    public function apply(): QueryBuilder
    {
        return QueryBuilder::for(Author::class)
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
