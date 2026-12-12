<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\LoanStoreRequest;
use App\Http\Resources\User\LoanResource;
use App\QueryFilters\LoanFilter;
use App\Services\Loans\LoanService;
use Illuminate\Http\Request;

class UserLoanController extends Controller
{
    public function __construct(
        protected LoanService $loanService
    ) {}

    public function index(Request $request, LoanFilter $filters)
    {
        return LoanResource::collection(
            $this->loanService->getMyLoans(
                $request->user()->id,
                $filters
            )
        );
    }

    public function store(LoanStoreRequest $request)
    {
        $loan = $this->loanService->createLoan(
            $request->validated(),
            $request->user()->id
        );

        return (new LoanResource($loan))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, int $id)
    {
        return new LoanResource(
            $this->loanService->getMyLoanById(
                $id,
                $request->user()->id
            )
        );
    }

    public function receive(Request $request, int $id)
    {
        return new LoanResource(
            $this->loanService->receiveLoan(
                $id,
                $request->user()->id
            )
        );
    }
}
