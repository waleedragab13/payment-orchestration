<?php

namespace App\Modules\Payments\Application\Services;

use Illuminate\Support\Facades\DB;

final class OperationalMetricsService
{
    /** @param list<int> $productIds @return array<string, int> */
    public function forProducts(array $productIds): array
    {
        if ($productIds === []) {
            return ['pending_payments' => 0, 'stale_attempts' => 0, 'failed_webhooks' => 0, 'failed_deliveries' => 0, 'unresolved_reconciliation' => 0];
        }

        return [
            'pending_payments' => DB::table('payment_attempts')->whereIn('product_id', $productIds)->whereIn('status', ['pending', 'processing', 'unknown'])->count(),
            'stale_attempts' => DB::table('payment_attempts')->whereIn('product_id', $productIds)->whereIn('status', ['pending', 'processing', 'unknown'])->where('updated_at', '<', now()->subMinutes(15))->count(),
            'failed_webhooks' => DB::table('payment_webhook_events')->whereIn('product_id', $productIds)->where('processing_status', 'failed')->count(),
            'failed_deliveries' => DB::table('webhook_deliveries')->whereIn('product_id', $productIds)->whereIn('status', ['failed', 'dead_letter'])->count(),
            'unresolved_reconciliation' => DB::table('reconciliation_items')->whereIn('product_id', $productIds)->where('resolution', 'unresolved')->count(),
        ];
    }
}
