<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\LoanStoreRequest;
use App\Http\Resources\User\LoanResource;
use App\QueryFilters\LoanFilter;
use App\Services\Loans\LoanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

#[OA\Tag(
    name: 'User - Loans',
    description: "Manage authenticated user's library loans"
)]
class UserLoanController extends Controller
{
    public function __construct(
        protected LoanService $loanService
    ) {}

    #[OA\Get(
        path: '/api/loans',
        operationId: 'getMyLoans',
        summary: 'Get my loans',
        description: "Returns the authenticated user's loans. Use status returned to view the loan archive.",
        security: [['sanctum' => []]],
        tags: ['User - Loans'],
        parameters: [
            new OA\Parameter(
                name: 'filter[status]',
                in: 'query',
                required: false,
                schema: new OA\Schema(
                    type: 'string',
                    enum: [
                        'preparing',
                        'sent',
                        'received',
                        'returned',
                    ]
                )
            ),
            new OA\Parameter(
                name: 'filter[payment_status]',
                in: 'query',
                required: false,
                schema: new OA\Schema(
                    type: 'string',
                    enum: ['paid', 'unpaid']
                )
            ),
            new OA\Parameter(
                name: 'sort',
                in: 'query',
                required: false,
                schema: new OA\Schema(
                    type: 'string',
                    example: '-created_at'
                )
            ),
            new OA\Parameter(
                name: 'page',
                in: 'query',
                required: false,
                schema: new OA\Schema(
                    type: 'integer',
                    minimum: 1,
                    example: 1
                )
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Loans retrieved successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
        ]
    )]
    public function index(Request $request, LoanFilter $filters): AnonymousResourceCollection
    {
        return LoanResource::collection(
            $this->loanService->getMyLoans(
                $request->user()->id,
                $filters
            )
        );
    }

    #[OA\Post(
        path: '/api/loans',
        operationId: 'createMyLoan',
        summary: 'Create a loan',
        description: 'Creates a loan containing one or more books. Stock is validated before creating the loan.',
        security: [['sanctum' => []]],
        tags: ['User - Loans'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['delivery_address', 'items'],
                properties: [
                    new OA\Property(
                        property: 'delivery_address',
                        type: 'string',
                        maxLength: 255,
                        example: 'Damascus, Syria'
                    ),
                    new OA\Property(
                        property: 'items',
                        type: 'array',
                        minItems: 1,
                        items: new OA\Items(
                            type: 'object',
                            required: [
                                'book_id',
                                'quantity',
                                'return_date',
                            ],
                            properties: [
                                new OA\Property(
                                    property: 'book_id',
                                    type: 'integer',
                                    example: 1
                                ),
                                new OA\Property(
                                    property: 'quantity',
                                    type: 'integer',
                                    minimum: 1,
                                    example: 2
                                ),
                                new OA\Property(
                                    property: 'return_date',
                                    type: 'string',
                                    format: 'date',
                                    example: '2027-01-15'
                                ),
                            ]
                        )
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Loan created successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 422, description: 'Validation error or insufficient stock'),
        ]
    )]
    public function store(LoanStoreRequest $request): JsonResponse
    {
        $loan = $this->loanService->createLoan(
            $request->validated(),
            $request->user()->id
        );

        return (new LoanResource($loan))
            ->response()
            ->setStatusCode(201);
    }

    #[OA\Get(
        path: '/api/loans/{id}',
        operationId: 'getMyLoanById',
        summary: 'Get my loan details',
        security: [['sanctum' => []]],
        tags: ['User - Loans'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(
                    type: 'integer',
                    example: 1
                )
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Loan retrieved successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Loan not found'),
        ]
    )]
    public function show(Request $request, int $id): LoanResource
    {
        return new LoanResource(
            $this->loanService->getMyLoanById(
                $id,
                $request->user()->id
            )
        );
    }

    #[OA\Patch(
        path: '/api/loans/{id}/receive',
        operationId: 'receiveMyLoan',
        summary: 'Confirm loan delivery',
        description: "Changes the authenticated user's loan status from sent to received.",
        security: [['sanctum' => []]],
        tags: ['User - Loans'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                schema: new OA\Schema(
                    type: 'integer',
                    example: 1
                )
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
    public function receive(Request $request, int $id): LoanResource
    {
        return new LoanResource(
            $this->loanService->receiveLoan(
                $id,
                $request->user()->id
            )
        );
    }
}
