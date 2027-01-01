<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\DashboardResource;
use App\Services\Dashboard\DashboardService;
use OpenApi\Attributes as OA;

#[OA\Tag(
    name: 'Admin - Dashboard',
    description: 'Library dashboard statistics'
)]

class AdminDashboardController extends Controller
{
    public function __construct(
        protected DashboardService $dashboardService
    ) {}

    #[OA\Get(
        path: '/api/admin/dashboard',
        operationId: 'adminGetDashboard',
        summary: 'Get dashboard statistics',
        description: 'Returns statistics, borrowing activity, order statuses and recent orders.',
        security: [['sanctum' => []]],
        tags: ['Admin - Dashboard'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Dashboard retrieved successfully'
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated'
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden'
            ),
        ]
    )]
    public function index(): DashboardResource
    {
        return new DashboardResource(
            $this->dashboardService->getDashboard()
        );
    }
}
