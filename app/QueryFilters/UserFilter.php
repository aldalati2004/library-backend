<?php

namespace App\QueryFilters;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class UserFilter
{
    /**
     * @return QueryBuilder<User>
     */
    public function apply(): QueryBuilder
    {
        return QueryBuilder::for(User::query())

            // Search
            ->allowedFilters(
                AllowedFilter::callback('search', function (Builder $query, $value) {
                    $query->where(function (Builder $query) use ($value) {
                        $query->where('first_name', 'like', "%{$value}%")
                            ->orWhere('last_name', 'like', "%{$value}%")
                            ->orWhere('phone', 'like', "%{$value}%")
                            ->orWhere('email', 'like', "%{$value}%");
                    });
                }),

                // Exact Filters
                AllowedFilter::exact('status'),
                AllowedFilter::exact('preferred_language'),
            )

            // Sorting
            ->allowedSorts(
                'first_name',
                'last_name',
                'created_at',
                'last_login_at',
            )

            ->defaultSort('-created_at');
    }
}
