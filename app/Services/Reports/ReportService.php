<?php

namespace App\Services\Reports;

use App\Models\Loan;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * @return array<string, mixed>
     */
    public function getReport(string $fromDate, string $toDate): array
    {
        $orders = Loan::query()
            ->select('id', 'user_id', 'status', 'created_at')
            ->whereDate('created_at', '>=', $fromDate)
            ->whereDate('created_at', '<=', $toDate)
            ->latest('created_at')
            ->get();

        $borrowedBooks = DB::table('loan_items')
            ->join('loans', 'loans.id', '=', 'loan_items.loan_id')
            ->join('books', 'books.id', '=', 'loan_items.book_id')
            ->whereDate('loans.sent_at', '>=', $fromDate)
            ->whereDate('loans.sent_at', '<=', $toDate)
            ->select(
                'books.id as book_id',
                'books.title as book_title'
            )
            ->selectRaw('SUM(loan_items.quantity) as quantity')
            ->groupBy('books.id', 'books.title')
            ->orderByDesc('quantity')
            ->get()
            ->map(fn ($book) => [
                'book_id' => $book->book_id,
                'book_title' => $book->book_title,
                'quantity' => (int) $book->quantity,
            ]);

        return [
            'from_date' => $fromDate,
            'to_date' => $toDate,

            'total_orders' => $orders->count(),
            'orders' => $orders,

            'total_borrowed_books' => $borrowedBooks->sum('quantity'),
            'borrowed_books' => $borrowedBooks,
        ];
    }
}
