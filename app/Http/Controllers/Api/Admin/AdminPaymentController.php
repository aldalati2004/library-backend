<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\PaymentResource;
use App\QueryFilters\PaymentFilter;
use App\Services\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

#[OA\Tag(
    name: 'Admin - Payments',
    description: 'Admin endpoints for managing payments'
)]
class AdminPaymentController extends Controller
{
    public function __construct(protected PaymentService $paymentService) {}

    #[OA\Get(
        path: '/api/admin/payments',
        operationId: 'adminGetPayments',
        summary: 'Get all payments',
        tags: ['Admin - Payments'],
        security: [['sanctum' => []]],
        parameters: [
            new OA\Parameter(
                name: 'filter[payment_status]',
                in: 'query',
                schema: new OA\Schema(
                    type: 'string',
                    enum: ['paid', 'unpaid']
                )
            ),
            new OA\Parameter(
                name: 'filter[payment_method]',
                in: 'query',
                schema: new OA\Schema(
                    type: 'string',
                    enum: ['cash']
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
                schema: new OA\Schema(
                    type: 'integer',
                    default: 1
                )
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Payments retrieved successfully'),
            new OA\Response(response: 400, description: 'Invalid filter or sort'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
        ]
    )]
    public function index(PaymentFilter $filters): AnonymousResourceCollection
    {
        return PaymentResource::collection(
            $this->paymentService->getAllPayments($filters)
        );
    }

    #[OA\Get(
        path: '/api/admin/payments/{id}',
        operationId: 'adminGetPayment',
        summary: 'Get payment details by loan ID',
        tags: ['Admin - Payments'],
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
            new OA\Response(response: 200, description: 'Payment retrieved successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Payment not found'),
        ]
    )]
    public function show(int $id): PaymentResource
    {
        return new PaymentResource(
            $this->paymentService->getPaymentById($id)
        );
    }

    #[OA\Get(
        path: '/api/admin/payments/statistics',
        operationId: 'adminGetPaymentStatistics',
        summary: 'Get payment statistics',
        tags: ['Admin - Payments'],
        security: [['sanctum' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Statistics retrieved successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Forbidden'),
        ]
    )]
    public function statistics(): JsonResponse
    {
        return response()->json([
            'data' => $this->paymentService->getStatistics(),
        ]);
    }
}
