<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Report\TopProductsReportRequest;
use App\Http\Resources\TopProductReportResource;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class AdminReportController extends Controller
{
    public function __construct(private readonly ReportService $reportService)
    {
    }

    public function topProducts(TopProductsReportRequest $request): JsonResponse
    {
        $from = Carbon::parse($request->validated('from'))->startOfDay();
        $to = Carbon::parse($request->validated('to'))->endOfDay();

        $rows = $this->reportService->topProductsByQuantitySold($from, $to);

        return response()->json([
            'data' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'products' => TopProductReportResource::collection($rows),
            ],
        ]);
    }
}