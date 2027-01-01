<?php

namespace App\QueryFilters;

use App\Models\Loan;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class PaymentFilter
{
    /**
     * Create a new class instance.
     */
    public function __construct() {}

    /**
     * @return QueryBuilder<Loan>
     */
    public function apply(): QueryBuilder
    {
        return QueryBuilder::for(Loan::class)
            ->allowedFilters(
                AllowedFilter::exact('payment_status'),
                AllowedFilter::exact('payment_method'),
                AllowedFilter::exact('user_id')
            )
            ->allowedSorts('id', 'created_at', 'updated_at')
            ->defaultSort('-created_at');
    }
}
