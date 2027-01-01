<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportRequest;
use App\Http\Resources\Admin\ReportResource;
use App\Services\Reports\ReportService;
use OpenApi\Attributes as OA;

#[OA\Tag(
    name: 'Admin - Reports',
    description: 'Library loan and borrowed books reports'
)]
class AdminReportController extends Controller
{
    public function __construct(
        protected ReportService $reportService
    ) {}

    #[OA\Get(
        path: '/api/admin/reports',
        operationId: 'adminGetReports',
        summary: 'Get library reports',
        description: 'Returns loan orders and borrowed books within the selected date range.',
        security: [['sanctum' => []]],
        tags: ['Admin - Reports'],
        parameters: [
            new OA\Parameter(
                name: 'from_date',
                description: 'Start date',
                in: 'query',
                required: true,
                schema: new OA\Schema(
                    type: 'string',
                    format: 'date',
                    example: '2026-12-01'
                )
            ),
            new OA\Parameter(
                name: 'to_date',
                description: 'End date',
                in: 'query',
                required: true,
                schema: new OA\Schema(
                    type: 'string',
                    format: 'date',
                    example: '2026-12-31'
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Reports retrieved successfully'
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated'
            ),
            new OA\Response(
                response: 403,
                description: 'Forbidden'
            ),
            new OA\Response(
                response: 422,
                description: 'Invalid date range'
            ),
        ]
    )]
    public function index(ReportRequest $request): ReportResource
    {
        return new ReportResource(
            $this->reportService->getReport(
                $request->validated('from_date'),
                $request->validated('to_date')
            )
        );
    }
}
