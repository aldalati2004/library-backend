<?php

namespace App\QueryFilters;

use App\Models\Favorite;
use App\Models\User;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class FavoriteFilter
{
    /** @return QueryBuilder<Favorite> */
    public function apply(User $user): QueryBuilder
    {
        return QueryBuilder::for(Favorite::query()->where('user_id', $user->getKey()))
            ->allowedFilters(
                AllowedFilter::exact('book_id'),
                AllowedFilter::partial('book.title'),
            )
            ->allowedSorts('created_at')
            ->defaultSort('-created_at');
    }
}
