<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PaymentStatusUpdateRequest;
use App\Http\Resources\Admin\LoanResource;
use App\QueryFilters\LoanFilter;
use App\Services\Loans\LoanService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

#[OA\Tag(
    name: 'Admin - Loans',
    description: 'Admin endpoints for managing loans'
)]

class AdminLoanController extends Controller
{
    public function __construct(protected LoanService $loanService) {}

    #[OA\Get(
        path: '/api/admin/loans',
        operationId: 'adminGetLoans',
        summary: 'Get all loans',
        tags: ['Admin - Loans'],
        security: [['sanctum' => []]],
        parameters: [
            new OA\Parameter(
                name: 'filter[status]',
                in: 'query',
                schema: new OA\Schema(
                    type: 'string',
                    enum: ['preparing', 'sent', 'received', 'returned']
                )
            ),
            new OA\Parameter(
                name: 'filter[payment_status]',
                in: 'query',
                schema: new OA\Schema(
                    type: 'string',
                    enum: ['paid', 'unpaid']
                )
            ),
            new OA\Parameter(
                name: 'filter[user_id]',
                in: 'query',
                schema: new OA\Schema(type: 'integer')
            ),
            new OA\Parameter(
                name: 'sort',
                in: 'query',
                schema: new OA\Schema(
                    type: 'string',
                    example: '-created_at'
                )
            ),
            new OA\Parameter(
                name: 'page',
                in: 'query',
                schema: new OA\Schema(type: 'integer', default: 1)
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Loans retrieved successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
        ]
    )]
    public function index(LoanFilter $filters): AnonymousResourceCollection
    {
        return LoanResource::collection(
            $this->loanService->getAllLoans($filters)
        );
    }

    #[OA\Get(
        path: '/api/admin/loans/{id}',
        operationId: 'adminGetLoan',
        summary: 'Get loan details',
        tags: ['Admin - Loans'],
        security: [['sanctum' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Loan retrieved successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Loan not found'),
        ]
    )]
    public function show(int $id): LoanResource
    {
        return new LoanResource(
            $this->loanService->getLoanById($id)
        );
    }

    #[OA\Patch(
        path: '/api/admin/loans/{id}/send',
        operationId: 'adminSendLoan',
        summary: 'Send loan and decrease book quantities',
        tags: ['Admin - Loans'],
        security: [['sanctum' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Loan sent successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Loan not found'),
            new OA\Response(response: 422, description: 'Invalid status or insufficient quantity'),
        ]
    )]
    public function send(int $id): LoanResource
    {
        return new LoanResource(
            $this->loanService->sendLoan($id)
        );
    }

    #[OA\Patch(
        path: '/api/admin/loans/{id}/receive',
        operationId: 'adminReceiveLoan',
        summary: 'Mark loan as received',
        tags: ['Admin - Loans'],
        security: [['sanctum' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Loan received successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Loan not found'),
            new OA\Response(response: 422, description: 'Loan must be sent first'),
        ]
    )]
    public function receive(int $id): LoanResource
    {
        return new LoanResource(
            $this->loanService->receiveLoan($id)
        );
    }

    #[OA\Patch(
        path: '/api/admin/loans/{id}/return',
        operationId: 'adminReturnLoan',
        summary: 'Return loan and restore book quantities',
        tags: ['Admin - Loans'],
        security: [['sanctum' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Loan returned successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Loan not found'),
            new OA\Response(response: 422, description: 'Loan must be received first'),
        ]
    )]
    public function returnLoan(int $id): LoanResource
    {
        return new LoanResource(
            $this->loanService->returnLoan($id)
        );
    }

    #[OA\Patch(
        path: '/api/admin/loans/{id}/payment',
        operationId: 'adminUpdateLoanPayment',
        summary: 'Update loan payment status',
        tags: ['Admin - Loans'],
        security: [['sanctum' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['payment_status'],
                properties: [
                    new OA\Property(
                        property: 'payment_status',
                        type: 'string',
                        enum: ['paid', 'unpaid'],
                        example: 'paid'
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Payment status updated successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Loan not found'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function updatePayment(PaymentStatusUpdateRequest $request, int $id): LoanResource
    {
        return new LoanResource(
            $this->loanService->updatePaymentStatus(
                $id,
                PaymentStatus::from(
                    $request->validated('payment_status')
                )
            )
        );
    }
}
