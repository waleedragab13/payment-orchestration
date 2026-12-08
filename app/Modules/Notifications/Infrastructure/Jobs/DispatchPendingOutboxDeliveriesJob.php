<?php

namespace App\Modules\Notifications\Infrastructure\Jobs;

use App\Modules\Notifications\Infrastructure\Persistence\Eloquent\OutboxMessageRecord;
use App\Modules\Notifications\Infrastructure\Persistence\Eloquent\WebhookDeliveryRecord;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

final class DispatchPendingOutboxDeliveriesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function handle(): void
    {
        OutboxMessageRecord::query()->whereIn('status', ['pending', 'failed'])->where(function ($query): void {
            $query->whereNull('available_at')->orWhere('available_at', '<=', now());
        })->orderBy('id')->limit(100)->get()->each(function (OutboxMessageRecord $message): void {
            $urls = Product::query()->whereKey($message->product_id)->first()?->allowed_callback_urls ?? [];
            $validUrls = array_values(array_filter(is_array($urls) ? $urls : [], static fn ($url): bool => is_string($url) && $url !== ''));
            foreach ($validUrls as $url) {
                WebhookDeliveryRecord::query()->firstOrCreate(
                    ['outbox_message_id' => $message->getKey(), 'product_id' => $message->product_id, 'endpoint_hash' => hash('sha256', $url)],
                    ['event_id' => $message->event_id, 'endpoint_url' => $url, 'status' => 'pending', 'attempt_count' => 0, 'max_attempts' => 12],
                );
            }
            if ($validUrls === []) {
                $message->forceFill(['status' => 'delivered', 'processed_at' => now(), 'last_error' => null])->save();
            }
            foreach ($validUrls as $url) {
                if (is_string($url) && $url !== '') {
                    DeliverProductWebhookJob::dispatch($message->getKey(), $message->product_id, $url)->onQueue('outbound-webhooks');
                }
            }
        });
    }
}
