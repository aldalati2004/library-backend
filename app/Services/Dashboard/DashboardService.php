<?php

namespace App\Services\Dashboard;

use App\Enums\LoanStatus;
use App\Enums\PaymentStatus;
use App\Models\Book;
use App\Models\User;
use App\Models\Loan;
use App\Models\LoanItem;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function getDashboard(): array
    {
        return [
            'statistics' => $this->getStatistics(),
            'borrowing_activity' => $this->getBorrowingActivity(),
            'order_status' => $this->getOrderStatus(),
            'recent_orders' => $this->getRecentOrders(),
        ];
    }

    // الإحصائيات الأساسية
    private function getStatistics(): array
    {
        return [
            'total_books' => Book::count(),

            'total_users' => User::count(),

            'available_copies' => (int) Book::sum('stock_quantity'),

            'total_loans' => Loan::count(),

            'active_loans' => Loan::whereIn('status', [
                LoanStatus::Sent->value,
                LoanStatus::Received->value,
            ])->count(),

            'overdue_loans' => Loan::whereIn('status', [
                LoanStatus::Sent->value,
                LoanStatus::Received->value,
            ])->whereHas('loanItems', function ($query) {
                $query->whereDate('return_date', '<', today())
                    ->whereNull('returned_at');
            })->count(),

            'paid_amount' => $this->getPaymentTotal(
                PaymentStatus::Paid
            ),

            'unpaid_amount' => $this->getPaymentTotal(
                PaymentStatus::Unpaid
            ),
        ];
    }

    // حساب إجمالي المدفوعات
    private function getPaymentTotal(PaymentStatus $status): string
    {
        $total = LoanItem::whereHas('loan', function ($query) use ($status) {
            $query->where('payment_status', $status->value);
        })->sum(DB::raw('quantity * unit_price'));

        return number_format((float) $total, 2, '.', '');
    }

    // نشاط الاستعارات خلال آخر 7 أيام
    private function getBorrowingActivity(): array
    {
        $activity = [];

        for ($i = 6; $i >= 0; $i--) {

            $date = today()->subDays($i)->toDateString();

            $activity[] = [
                'date' => $date,

                'orders' => Loan::whereDate(
                    'created_at', $date
                )->count(),

                'borrowed_books' => (int) LoanItem::whereHas(
                    'loan',
                    function ($query) use ($date) {
                        $query->whereDate('sent_at', $date);
                    }
                )->sum('quantity'),
            ];
        }

        return $activity;
    }

    // عدد الطلبات حسب الحالة
    private function getOrderStatus(): array
    {
        $statuses = [];

        foreach (LoanStatus::cases() as $status) {

            $statuses[] = [
                'status' => $status->value,

                'count' => Loan::where(
                    'status', $status->value
                )->count(),
            ];
        }

        return $statuses;
    }

    // أحدث 5 طلبات استعارة
    private function getRecentOrders()
    {
        return Loan::with(['user', 'loanItems.book'])
            ->latest('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();
    }
}