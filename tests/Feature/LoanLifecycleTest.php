<?php

namespace Tests\Feature;

use App\Models\Loan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoanLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_changes_once_per_transition_and_deletion_waits_for_return(): void
    {
        $member = $this->libraryUser();
        $admin = $this->libraryUser('admin');
        $book = $this->book();
        $id = $this->asUser($member)->postJson('/api/loans', $this->loanPayload($this->item($book, 3)))
            ->assertCreated()->assertJsonPath('data.status', 'preparing')->assertJsonPath('data.total_amount', 37.5)
            ->json('data.id');
        $url = "/api/admin/loans/$id";
        $delete = "/api/admin/books/{$book->id}";
        $this->assertSame(10, $book->refresh()->stock_quantity);
        $this->asUser($admin)->deleteJson($delete)->assertUnprocessable()
            ->assertJsonPath('message', 'Cannot delete a book with active loans.');
        $this->patchJson("$url/receive")->assertUnprocessable();
        $this->patchJson("$url/send")->assertOk()->assertJsonPath('data.status', 'sent');
        $this->patchJson("$url/send")->assertUnprocessable();
        $this->deleteJson($delete)->assertUnprocessable();
        $this->patchJson("$url/return")->assertUnprocessable();
        $this->assertSame(7, $book->refresh()->stock_quantity);

        $this->asUser($member)->patchJson("/api/loans/$id/receive")->assertOk()->assertJsonPath('data.status', 'received');
        $this->assertSame(7, $book->refresh()->stock_quantity);
        $this->asUser($admin)->deleteJson($delete)->assertUnprocessable();
        $this->patchJson("$url/return")->assertOk()->assertJsonPath('data.status', 'returned');
        $this->patchJson("$url/return")->assertUnprocessable();
        $this->assertSame(10, $book->refresh()->stock_quantity);
        $this->assertNotNull(Loan::findOrFail($id)->loanItems()->sole()->returned_at);
        $this->deleteJson($delete)->assertOk();
        $this->assertSoftDeleted($book);
    }

    public function test_an_unavailable_book_rolls_back_the_entire_multi_book_shipment(): void
    {
        $first = $this->book();
        $second = $this->book(1);
        $this->asUser($this->libraryUser());
        $id = $this->postJson('/api/loans', $this->loanPayload($this->item($second), $this->item($first, 2)))
            ->assertCreated()->assertJsonCount(2, 'data.items')->json('data.id');
        $other = $this->postJson('/api/loans', $this->loanPayload($this->item($second)))->assertCreated()->json('data.id');

        $this->asUser($this->libraryUser('admin'))->patchJson("/api/admin/loans/$other/send")->assertOk();
        $this->patchJson("/api/admin/loans/$id/send")->assertUnprocessable();
        $this->assertSame(10, $first->refresh()->stock_quantity);
        $this->assertSame(0, $second->refresh()->stock_quantity);
        $this->assertDatabaseHas('loans', ['id' => $id, 'status' => 'preparing', 'sent_at' => null]);
    }

    public function test_invalid_items_never_leave_orders_or_stock_changes(): void
    {
        $book = $this->book();
        $item = $this->item($book);
        $this->asUser($this->libraryUser());
        $this->postJson('/api/loans', $this->loanPayload($item, $item))->assertUnprocessable();
        $this->postJson('/api/loans', $this->loanPayload($this->item($book, 11)))->assertUnprocessable();
        $this->postJson('/api/loans', $this->loanPayload(['return_date' => today()->toDateString()] + $item))->assertUnprocessable();
        $this->assertDatabaseCount('loans', 0);
        $this->assertDatabaseCount('loan_items', 0);
        $this->assertSame(10, $book->refresh()->stock_quantity);
        $book->delete();
        $this->postJson('/api/loans', $this->loanPayload($item))->assertUnprocessable();
    }
}
