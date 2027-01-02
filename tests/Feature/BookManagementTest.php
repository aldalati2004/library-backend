<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_creation_and_partial_updates_preserve_unsent_fields(): void
    {
        $this->asUser($this->libraryUser('admin'));
        $url = '/api/admin/books';
        $this->postJson($url, ['title' => 'Missing'])->assertUnprocessable();
        $id = $this->postJson($url, [
            'title' => 'Original', 'author_id' => Author::create(['name' => 'Writer'])->id,
            'category_id' => Category::create(['name' => 'Science'])->id,
            'stock_quantity' => 10, 'price' => '12.50', 'description' => 'Notes',
        ])->assertCreated()->json('book.id');

        $this->putJson("$url/$id", ['title' => 'Changed'])->assertOk()
            ->assertJsonPath('book.price', '12.50')->assertJsonPath('book.stock_quantity', 10);
        $this->putJson("$url/$id", ['price' => '14.25'])->assertOk()->assertJsonPath('book.title', 'Changed');
        $this->putJson("$url/$id", ['stock_quantity' => 0])->assertOk()->assertJsonPath('book.description', 'Notes');
        $this->assertDatabaseHas('books', ['id' => $id, 'title' => 'Changed', 'price' => '14.25', 'stock_quantity' => 0]);
    }

    public function test_update_rejects_deleted_relations_and_invalid_numbers(): void
    {
        $book = $this->book();
        $author = Author::create(['name' => 'Deleted']);
        $category = Category::create(['name' => 'Deleted']);
        $author->delete();
        $category->delete();
        $invalid = ['author_id' => $author->id, 'category_id' => $category->id, 'price' => -1, 'stock_quantity' => -1];
        $this->asUser($this->libraryUser('admin'))->putJson("/api/admin/books/{$book->id}", $invalid)
            ->assertUnprocessable()->assertJsonValidationErrors(array_keys($invalid));
        $this->putJson("/api/admin/books/{$book->id}", ['price' => '1.234'])
            ->assertUnprocessable()->assertJsonValidationErrors('price');
        $this->assertSame(10, $book->refresh()->stock_quantity);
    }
}
