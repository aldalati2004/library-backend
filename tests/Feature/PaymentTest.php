<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_resource_filters_status_and_totals_use_loan_prices(): void
    {
        $member = $this->libraryUser();
        $book = $this->book(10, '9.95');
        $id = $this->asUser($member)->postJson('/api/loans', $this->loanPayload(
            $this->item($book, 2), $this->item($this->book(10, '1.10'), 3)
        ))->assertCreated()->json('data.id');
        $this->asUser($this->libraryUser())->postJson('/api/loans', $this->loanPayload($this->item($book)))->assertCreated();
        $book->update(['price' => '50.00']);

        $this->asUser($this->libraryUser('admin'));
        $payment = "/api/admin/loans/$id/payment";
        $this->patchJson($payment, ['payment_status' => 'invalid'])->assertUnprocessable();
        $this->patchJson($payment, ['payment_status' => 'paid'])->assertOk()->assertJsonPath('data.payment_status', 'paid');
        $url = '/api/admin/payments';
        $this->getJson("$url/$id")->assertOk()->assertJsonPath('data.loan_id', $id)
            ->assertJsonPath('data.total_amount', '23.20')->assertJsonPath('data.user.id', $member->id)
            ->assertJsonMissingPath('data.user.password')->assertJsonMissingPath('data.delivery_address');
        $this->getJson("$url?filter[payment_method]=cash&filter[payment_status]=paid&filter[user_id]=$member->id")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.total_amount', '23.20');
        $this->getJson("$url?filter[payment_status]=unpaid")->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("$url?filter[payment_method]=card")->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("$url?filter[unknown]=x")->assertBadRequest();
        $this->getJson("$url/statistics")->assertOk()->assertExactJson(['data' => [
            'total_payments' => 2, 'paid_count' => 1, 'unpaid_count' => 1,
            'paid_amount' => '23.20', 'unpaid_amount' => '9.95',
        ]]);
    }
}
