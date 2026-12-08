<?php

namespace App\Modules\Notifications\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Notifications\Infrastructure\Jobs\DeliverProductWebhookJob;
use App\Modules\Notifications\Infrastructure\Persistence\Eloquent\WebhookDeliveryRecord;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class AdminWebhookDeliveryRetryController extends Controller
{
    public function __invoke(Product $product, int $delivery, Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasProductPermission($product->getKey(), 'webhooks.retry'), 403);

        $record = WebhookDeliveryRecord::query()
            ->whereKey($delivery)
            ->where('product_id', $product->getKey())
            ->whereIn('status', ['failed', 'dead_letter'])
            ->firstOrFail();
        $record->forceFill(['status' => 'pending', 'next_attempt_at' => null, 'dead_lettered_at' => null, 'last_error' => null])->save();

        DeliverProductWebhookJob::dispatch($record->outbox_message_id, $product->getKey(), $record->endpoint_url)->onQueue('outbound-webhooks');

        return back()->with('status', 'Outbound webhook delivery queued for retry.');
    }
}
