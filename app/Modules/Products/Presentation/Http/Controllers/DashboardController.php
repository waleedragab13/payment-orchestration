<?php

namespace App\Modules\Products\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Payments\Application\Services\OperationalMetricsService;
use App\Modules\Products\Application\Services\ProductQueryService;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController extends Controller
{
    public function __construct(private readonly ProductQueryService $products, private readonly OperationalMetricsService $metrics) {}

    public function __invoke(): Response
    {
        $products = $this->products->forUser(request()->user());

        return Inertia::render('Dashboard', ['products' => $products, 'metrics' => $this->metrics->forProducts($products->modelKeys())]);
    }
}
