<?php

namespace Tests\Feature;

use App\Models\Book;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BorrowerIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_authentication_and_member_permissions_are_enforced(): void
    {
        foreach (['books', 'profile', 'favorites', 'authors', 'categories'] as $path) {
            $this->getJson('/api/'.$path)->assertUnauthorized();
        }

        $librarian = $this->libraryUser('librarian');
        $this->asUser($librarian)->getJson('/api/favorites')->assertForbidden();
        $member = $this->libraryUser();
        $this->asUser($member)->getJson('/api/admin/users')->assertForbidden();
        $member->forceFill(['status' => 'inactive'])->save();
        $this->asUser($member)->getJson('/api/profile')->assertUnauthorized();
    }

    public function test_profile_edits_preserve_ownership_and_email_verification_rules(): void
    {
        $me = $this->libraryUser();
        $other = $this->libraryUser();
        $me->forceFill(['email_verified_at' => now()])->save();
        $this->asUser($me)->getJson('/api/profile')->assertOk()
            ->assertJsonPath('data.id', $me->id)->assertJsonMissingPath('data.password');
        $this->putJson('/api/profile', ['email' => strtoupper($other->email)])->assertUnprocessable();
        $this->putJson('/api/profile', ['first_name' => 'Rami', 'id' => $other->id, 'status' => 'inactive'])
            ->assertOk()->assertJsonPath('data.full_name', 'Rami Reader')->assertJsonPath('data.status', 'active');
        $this->assertNotNull($me->refresh()->email_verified_at);
        $this->putJson('/api/profile', ['email' => 'New@Example.org'])->assertOk()
            ->assertJsonPath('data.email', 'new@example.org');
        $this->assertNull($me->refresh()->email_verified_at);
        $this->assertSame('Sam', $other->refresh()->first_name);
        $this->postJson('/api/profile/language', ['preferred_language' => 'en'])->assertOk()
            ->assertJsonPath('data.preferred_language', 'en');
        $this->postJson('/api/profile/language', ['preferred_language' => 'xx'])->assertUnprocessable();
    }

    public function test_password_change_requires_the_current_password_and_revokes_old_tokens(): void
    {
        $user = $this->libraryUser();
        $token = $user->createToken('phone')->plainTextToken;
        $otherToken = $user->createToken('web')->plainTextToken;
        $new = ['password' => 'Another123!', 'password_confirmation' => 'Another123!'];
        $this->asToken($token)->postJson('/api/profile/password', $new + ['current_password' => 'wrong'])
            ->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->assertSame(2, $user->tokens()->count());
        $this->postJson('/api/profile/password', $new + ['current_password' => 'Example123!'])->assertOk();
        $this->assertTrue(Hash::check($new['password'], $user->refresh()->password));
        $this->asToken($otherToken)->getJson('/api/profile')->assertUnauthorized();
        $this->asToken($token)->getJson('/api/profile')->assertUnauthorized();
    }

    public function test_avatar_replacement_keeps_the_file_after_an_invalid_upload(): void
    {
        Storage::fake('public');
        $user = $this->libraryUser();
        $path = $this->asUser($user)->postJson('/api/profile/avatar', [
            'avatar' => UploadedFile::fake()->image('a.jpg'),
        ])->assertOk()->json('data.avatar');
        Storage::disk('public')->assertExists($path);
        $this->postJson('/api/profile/avatar', ['avatar' => UploadedFile::fake()->create('bad.txt')])->assertUnprocessable();
        Storage::disk('public')->assertExists($path);
        $this->postJson('/api/profile/avatar', ['avatar' => UploadedFile::fake()->image('b.png')])->assertOk();
        Storage::disk('public')->assertMissing($path)->assertExists($user->refresh()->avatar);
    }

    public function test_borrower_catalogue_filters_do_not_hide_empty_stock_from_staff(): void
    {
        $member = $this->libraryUser();
        $available = $this->book(2);
        $this->book(0);
        $this->asUser($member)->getJson('/api/books?filter[author.name]=Auth&filter[title]=Lib')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $available->id);
        $this->getJson('/api/books/'.$available->id)->assertOk()->assertJsonPath('data.author.name', 'Author');
        foreach (['authors' => $available->author_id, 'categories' => $available->category_id] as $type => $id) {
            $this->getJson("/api/$type")->assertOk()->assertJsonCount(1, 'data');
            $this->getJson("/api/$type/$id")->assertOk()->assertJsonPath('data.id', $id);
            $this->getJson("/api/$type/$id/books")->assertOk()->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.id', $available->id);
            $this->getJson("/api/$type/999999/books")->assertNotFound();
        }
        $this->asUser($this->libraryUser('admin'))->getJson('/api/admin/books')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_favorites_are_unique_and_private(): void
    {
        $me = $this->libraryUser();
        $other = $this->libraryUser();
        $book = $this->book();
        $payload = ['book_id' => $book->id, 'user_id' => $other->id];
        $id = $this->asUser($me)->postJson('/api/favorites', $payload)->assertSuccessful()->json('data.id');
        $this->postJson('/api/favorites', $payload)->assertSuccessful()->assertJsonPath('data.id', $id);
        $this->assertDatabaseCount('favorites', 1);
        $this->getJson('/api/favorites?filter[book.title]=Library')->assertOk()
            ->assertJsonPath('data.0.book.id', $book->id);
        $this->asUser($other)->getJson('/api/favorites')->assertOk()->assertJsonCount(0, 'data');
        $this->deleteJson('/api/favorites/'.$id)->assertNotFound();
        $this->asUser($me)->deleteJson('/api/favorites/'.$id)->assertOk();
        $this->assertDatabaseCount('favorites', 0);
        $book->delete();
        $this->postJson('/api/favorites', $payload)->assertUnprocessable();
    }

    public function test_admin_images_reports_and_the_existing_loan_flow_still_work(): void
    {
        Storage::fake('public');
        $member = $this->libraryUser();
        $admin = $this->libraryUser('admin');
        $book = $this->book(2);
        $this->asUser($admin)->postJson("/api/admin/books/$book->id/images", [
            'image' => UploadedFile::fake()->image('book.jpg'),
        ])->assertCreated();
        $this->asUser($member)->getJson('/api/books/'.$book->id)->assertOk()
            ->assertJsonPath('data.images.0.is_primary', true);
        $id = $this->postJson('/api/loans', $this->loanPayload($this->item($book)))->assertCreated()->json('data.id');
        $this->getJson('/api/loans/'.$id)->assertOk()->assertJsonPath('data.items.0.book_id', $book->id);
        $this->asUser($admin)->patchJson("/api/admin/loans/$id/send")->assertOk();
        $this->assertSame(1, $book->refresh()->stock_quantity);
        $this->deleteJson('/api/admin/books/'.$book->id)->assertUnprocessable();
        $this->assertTrue(Book::whereKey($book->id)->exists());
        $this->asUser($member)->patchJson("/api/loans/$id/receive")->assertOk();
        $this->asUser($admin)->patchJson("/api/admin/loans/$id/return")->assertOk();
        $this->assertSame(2, $book->refresh()->stock_quantity);
        $date = now()->toDateString();
        $this->getJson("/api/admin/reports?from_date=$date&to_date=$date")->assertOk()
            ->assertJsonPath('data.total_orders', 1);
        $this->assertSame('api/forgot-password', app('router')->getRoutes()->getByName('auth.forgot-password')->uri());
        $this->assertSame('api/reset-password', app('router')->getRoutes()->getByName('auth.reset-password')->uri());
    }
}
