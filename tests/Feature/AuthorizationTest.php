<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_roles_restrict_writes_without_blocking_the_catalogue(): void
    {
        $book = $this->book();
        $this->getJson('/api/loans')->assertUnauthorized();
        $this->asUser($this->libraryUser())->getJson('/api/admin/books?filter[category_id]='.$book->category_id)
            ->assertOk()->assertJsonPath('data.0.id', $book->id);
        $this->getJson("/api/admin/books/{$book->id}")->assertOk();
        $this->postJson('/api/admin/books', [])->assertForbidden();
        $this->deleteJson("/api/admin/books/{$book->id}")->assertForbidden();
        $admin = $this->libraryUser('admin');
        $this->asUser($this->libraryUser('librarian'))->deleteJson("/api/admin/users/{$admin->id}")->assertForbidden();
    }

    public function test_only_the_owner_can_read_and_receive_a_member_loan(): void
    {
        $owner = $this->libraryUser();
        $other = $this->libraryUser();
        $id = $this->asUser($owner)->postJson('/api/loans', $this->loanPayload($this->item($this->book())))
            ->assertCreated()->json('data.id');
        $this->asUser($this->libraryUser('admin'))->patchJson("/api/admin/loans/$id/send")->assertOk();

        $this->asUser($other)->getJson('/api/loans?filter[user_id]='.$owner->id)->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/loans/$id")->assertNotFound();
        $this->patchJson("/api/loans/$id/receive")->assertNotFound();
        $this->patchJson("/api/admin/loans/$id/payment", ['payment_status' => 'paid'])->assertForbidden();
        $this->assertDatabaseHas('loans', ['id' => $id, 'status' => 'sent', 'payment_status' => 'unpaid']);
        $this->asUser($owner)->getJson("/api/loans/$id")->assertOk();
        $this->patchJson("/api/loans/$id/receive")->assertOk();
    }
}
