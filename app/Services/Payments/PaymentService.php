<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use App\Models\Loan;
use App\Models\LoanItem;
use App\QueryFilters\PaymentFilter;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    /**
     * @return LengthAwarePaginator<int, Loan>
     */
    public function getAllPayments(PaymentFilter $filters): LengthAwarePaginator
    {
        return $filters->apply()->with(['user', 'loanItems'])->paginate(10);
    }

    public function getPaymentById(int $id): Loan
    {
        return Loan::with(['user', 'loanItems'])
            ->findOrFail($id);
    }

    /**
     * @return array{total_payments: int, paid_count: int, unpaid_count: int, paid_amount: string, unpaid_amount: string}
     */
    public function getStatistics(): array
    {
        return [
            'total_payments' => Loan::count(),

            'paid_count' => Loan::where(
                'payment_status',
                PaymentStatus::Paid->value
            )->count(),

            'unpaid_count' => Loan::where(
                'payment_status',
                PaymentStatus::Unpaid->value
            )->count(),

            'paid_amount' => $this->getTotal(
                PaymentStatus::Paid
            ),

            'unpaid_amount' => $this->getTotal(
                PaymentStatus::Unpaid
            ),
        ];
    }

    private function getTotal(PaymentStatus $status): string
    {
        $total = LoanItem::whereHas(
            'loan',
            function ($query) use ($status) {
                $query->where(
                    'payment_status',
                    $status->value
                );
            }
        )->sum(DB::raw('quantity * unit_price'));

        return number_format((float) $total, 2, '.', '');
    }
}
