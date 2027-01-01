<?php

namespace App\QueryFilters;

use App\Models\Book;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class BookFilter
{
    /**
     * @return QueryBuilder<Book>
     */
    public function apply(): QueryBuilder
    {
        return QueryBuilder::for(Book::class)
            ->allowedFilters(
                AllowedFilter::partial('title'),
                AllowedFilter::partial('author.name'),
                AllowedFilter::partial('category.name'),
                AllowedFilter::exact('author_id'),
                AllowedFilter::exact('category_id'),
                AllowedFilter::exact('price'),
                AllowedFilter::exact('stock_quantity'),
            )
            ->allowedSorts(
                'id',
                'title',
                'price',
                'stock_quantity',
                'created_at'
            )
            ->defaultSort('-id');
    }
}
