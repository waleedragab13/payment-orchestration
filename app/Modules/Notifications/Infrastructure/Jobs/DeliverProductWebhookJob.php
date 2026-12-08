<?php

namespace App\Modules\Notifications\Infrastructure\Jobs;

use App\Modules\Notifications\Domain\Services\RetryPolicy;
use App\Modules\Notifications\Infrastructure\Persistence\Eloquent\OutboxMessageRecord;
use App\Modules\Notifications\Infrastructure\Persistence\Eloquent\WebhookDeliveryRecord;
use App\Modules\Notifications\Infrastructure\Services\SafeWebhookUrlValidator;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class DeliverProductWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(public int $outboxMessageId, public int $productId, public string $endpointUrl) {}

    public function handle(SafeWebhookUrlValidator $validator, RetryPolicy $retry): void
    {
        $outbox = OutboxMessageRecord::query()->find($this->outboxMessageId);
        $product = Product::query()->find($this->productId);
        if ($outbox === null || $product === null) {
            return;
        }

        $delivery = WebhookDeliveryRecord::query()->firstOrCreate(
            ['outbox_message_id' => $outbox->getKey(), 'product_id' => $this->productId, 'endpoint_hash' => hash('sha256', $this->endpointUrl)],
            ['event_id' => $outbox->event_id, 'endpoint_url' => $this->endpointUrl, 'status' => 'pending', 'attempt_count' => 0, 'max_attempts' => 12],
        );
        if ($delivery->status === 'delivered' || $delivery->status === 'dead_letter') {
            return;
        }

        try {
            $validator->validate($this->endpointUrl);
        } catch (\Throwable $exception) {
            $delivery->forceFill(['status' => 'dead_letter', 'failure_class' => 'ssrf_rejected', 'last_error' => 'Webhook destination rejected by policy', 'dead_lettered_at' => now()])->save();
            $this->syncOutbox($outbox);

            return;
        }

        $delivery->forceFill(['status' => 'processing', 'attempt_count' => $delivery->attempt_count + 1, 'last_attempt_at' => now(), 'last_error' => null])->save();
        $secret = $this->secret($product->webhook_signing_secret_encrypted ?? null);
        if ($secret === '') {
            $delivery->forceFill(['status' => 'dead_letter', 'failure_class' => 'missing_signing_secret', 'last_error' => 'Product webhook signing secret is not configured.', 'dead_lettered_at' => now()])->save();
            $this->syncOutbox($outbox);

            return;
        }
        $body = json_encode(['id' => $outbox->event_id, 'type' => $outbox->event_type, 'data' => $outbox->payload], JSON_THROW_ON_ERROR);
        $headers = ['Content-Type' => 'application/json', 'X-Engaz-Event-Id' => $outbox->event_id, 'X-Engaz-Signature' => 'sha256='.hash_hmac('sha256', $body, $secret)];

        try {
            $response = Http::withHeaders($headers)->withOptions(['allow_redirects' => false, 'http_errors' => false])->connectTimeout(5)->timeout(15)->post($this->endpointUrl, json_decode($body, true, 512, JSON_THROW_ON_ERROR));
            $success = $response->successful();
            $safeBody = Str::limit(preg_replace('/[\r\n]+/', ' ', $response->body()) ?: '', 2000, '');
            $delivery->forceFill(['response_status' => $response->status(), 'response_body_safe' => $safeBody]);
            if ($success) {
                $delivery->forceFill(['status' => 'delivered', 'delivered_at' => now(), 'next_attempt_at' => null])->save();
                $this->syncOutbox($outbox);

                return;
            }
            $this->failed($delivery, 'http_failure', 'Remote endpoint returned a non-2xx response.', $retry);
        } catch (ConnectionException) {
            $this->failed($delivery, 'connection_failure', 'Remote endpoint was unavailable.', $retry);
        }
        $this->syncOutbox($outbox);
    }

    private function failed(WebhookDeliveryRecord $delivery, string $failureClass, string $message, RetryPolicy $retry): void
    {
        $dead = $delivery->attempt_count >= $delivery->max_attempts;
        $delivery->forceFill([
            'status' => $dead ? 'dead_letter' : 'failed',
            'failure_class' => $failureClass,
            'last_error' => $message,
            'next_attempt_at' => $dead ? null : $retry->nextAttempt($delivery->attempt_count),
            'dead_lettered_at' => $dead ? now() : null,
        ])->save();
    }

    private function syncOutbox(OutboxMessageRecord $outbox): void
    {
        $deliveries = WebhookDeliveryRecord::query()->where('outbox_message_id', $outbox->getKey())->get(['status']);
        if ($deliveries->isEmpty() || $deliveries->contains(fn ($delivery): bool => in_array($delivery->status, ['pending', 'processing'], true))) {
            $outbox->forceFill(['status' => $deliveries->isEmpty() ? 'pending' : 'processing'])->save();

            return;
        }
        if ($deliveries->contains(fn ($delivery): bool => $delivery->status === 'failed')) {
            $outbox->forceFill(['status' => 'failed', 'failed_at' => now(), 'last_error' => 'One or more product webhook deliveries failed.'])->save();

            return;
        }
        if ($deliveries->contains(fn ($delivery): bool => $delivery->status === 'dead_letter')) {
            $outbox->forceFill(['status' => 'dead_letter', 'dead_lettered_at' => now(), 'last_error' => 'One or more product webhook deliveries reached the dead-letter state.'])->save();

            return;
        }
        $outbox->forceFill(['status' => 'delivered', 'processed_at' => now(), 'last_error' => null])->save();
    }

    private function secret(?string $encrypted): string
    {
        if ($encrypted === null || $encrypted === '') {
            return '';
        }

        try {
            return Crypt::decryptString($encrypted);
        } catch (\Throwable) {
            return '';
        }
    }
}
