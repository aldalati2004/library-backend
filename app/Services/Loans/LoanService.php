<?php

namespace App\Services\Loans;

use App\Enums\LoanStatus;
use App\Enums\PaymentStatus;
use App\Models\Book;
use App\Models\Loan;
use App\QueryFilters\LoanFilter;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * @phpstan-type LoanStoreData array{delivery_address: string, items: array<array{book_id: int|numeric-string, quantity: int|numeric-string, return_date: string}>}
 */
class LoanService
{
    public function getLoanById(int $id): Loan
    {
        return Loan::with([
            'user',
            'loanItems.book',
        ])->findOrFail($id);
    }

    /**
     * @param  LoanStoreData  $data
     */
    public function createLoan(array $data, int $userId): Loan
    {
        return DB::transaction(function () use ($data, $userId) {
            // Lock in the same order as sending and returning, then keep the submitted item order.
            $books = Book::query()->orderBy('id')->lockForUpdate()
                ->findOrFail(array_column($data['items'], 'book_id'))->keyBy('id');

            $loan = Loan::create([
                'user_id' => $userId,
                'status' => LoanStatus::Preparing->value,
                'delivery_address' => $data['delivery_address'],
                'payment_method' => 'cash',
                'payment_status' => PaymentStatus::Unpaid->value,
            ]);

            foreach ($data['items'] as $item) {

                $book = $books[(int) $item['book_id']];

                if ($book->stock_quantity < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => [
                            "Insufficient quantity for book: {$book->title}",
                        ],
                    ]);
                }

                $loan->loanItems()->create([
                    'book_id' => $book->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $book->price,
                    'return_date' => $item['return_date'],
                ]);
            }

            return $loan->load(['user', 'loanItems.book']);
        });
    }

    public function sendLoan(int $id): Loan
    {
        return DB::transaction(function () use ($id) {

            $loan = Loan::lockForUpdate()->findOrFail($id);

            if ($loan->status !== LoanStatus::Preparing) {
                throw ValidationException::withMessages([
                    'status' => ['Loan must be preparing.'],
                ]);
            }

            foreach ($loan->loanItems()->orderBy('book_id')->get() as $item) {

                $book = Book::lockForUpdate()
                    ->findOrFail($item->book_id);

                if ($book->stock_quantity < $item->quantity) {
                    throw ValidationException::withMessages([
                        'items' => [
                            "Insufficient quantity for book: {$book->title}",
                        ],
                    ]);
                }

                $book->decrement('stock_quantity', $item->quantity);
            }

            $loan->update([
                'status' => LoanStatus::Sent->value,
                'sent_at' => now(),
            ]);

            return $loan->load(['user', 'loanItems.book']);
        });
    }

    public function receiveLoan(int $id, ?int $userId = null): Loan
    {
        return DB::transaction(function () use ($id, $userId) {

            $loan = Loan::query()
                ->when($userId !== null, function ($query) use ($userId) {
                    $query->where('user_id', $userId);
                })
                ->lockForUpdate()
                ->findOrFail($id);

            if ($loan->status !== LoanStatus::Sent) {
                throw ValidationException::withMessages([
                    'status' => ['Loan must be sent first.'],
                ]);
            }

            $loan->update([
                'status' => LoanStatus::Received->value,
                'received_at' => now(),
            ]);

            return $loan->load(['user', 'loanItems.book']);
        });
    }

    public function returnLoan(int $id): Loan
    {
        return DB::transaction(function () use ($id) {

            $loan = Loan::lockForUpdate()->findOrFail($id);

            if ($loan->status !== LoanStatus::Received) {
                throw ValidationException::withMessages([
                    'status' => ['Loan must be received first.'],
                ]);
            }

            foreach ($loan->loanItems()->orderBy('book_id')->get() as $item) {

                $book = Book::lockForUpdate()
                    ->findOrFail($item->book_id);

                $book->increment('stock_quantity', $item->quantity);

                $item->update([
                    'returned_at' => now(),
                ]);
            }

            $loan->update([
                'status' => LoanStatus::Returned->value,
                'returned_at' => now(),
            ]);

            return $loan->load(['user', 'loanItems.book']);
        });
    }

    public function updatePaymentStatus(int $id, PaymentStatus $status): Loan
    {
        $loan = Loan::findOrFail($id);

        $loan->update([
            'payment_status' => $status->value,
        ]);

        return $loan->load(['user', 'loanItems.book']);
    }

    /**
     * @return LengthAwarePaginator<int, Loan>
     */
    public function getAllLoans(LoanFilter $filters): LengthAwarePaginator
    {
        return $filters->apply()
            ->with(['user', 'loanItems.book'])
            ->paginate(10);
    }

    /**
     * @return LengthAwarePaginator<int, Loan>
     */
    public function getMyLoans(int $userId, LoanFilter $filters): LengthAwarePaginator
    {
        return $filters->apply()
            ->where('user_id', $userId)
            ->with(['user', 'loanItems.book'])
            ->paginate(10);
    }

    public function getMyLoanById(int $id, int $userId): Loan
    {
        return Loan::with(['user', 'loanItems.book'])
            ->where('user_id', $userId)
            ->findOrFail($id);
    }
}
