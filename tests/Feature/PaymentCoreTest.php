<?php

namespace Tests\Feature;

use App\Modules\Payments\Application\DTOs\CreatePaymentIntentData;
use App\Modules\Payments\Application\UseCases\CreatePaymentIntent;
use App\Modules\Payments\Domain\Exceptions\IdempotencyHashConflict;
use App\Modules\Payments\Domain\Services\CanonicalRequestHasher;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class PaymentCoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_creation_is_idempotent_and_writes_outbox_atomically(): void
    {
        [$product, $sourceSubdomain] = $this->productContext();
        $payload = ['source_subdomain' => $sourceSubdomain, 'external_reference' => 'order-100', 'amount' => '2500.00', 'currency' => 'EGP', 'description' => 'Order', 'metadata' => ['source' => 'test']];
        $data = $this->data($product, $payload, 'idem-100');

        $first = app(CreatePaymentIntent::class)->execute($data);
        $second = app(CreatePaymentIntent::class)->execute($data);

        $this->assertFalse($first->replayed);
        $this->assertTrue($second->replayed);
        $this->assertSame($first->intent->public_id, $second->intent->public_id);
        $this->assertDatabaseCount('payment_intents', 1);
        $this->assertDatabaseHas('outbox_messages', ['event_type' => 'payment_intent.created', 'aggregate_id' => $first->intent->public_id]);
        $this->assertDatabaseHas('idempotency_keys', ['product_id' => $product->id, 'client_scope' => 'client-test', 'key' => 'idem-100', 'status' => 'completed']);
    }

    public function test_same_idempotency_key_with_different_request_is_rejected(): void
    {
        [$product, $sourceSubdomain] = $this->productContext();
        $base = ['source_subdomain' => $sourceSubdomain, 'external_reference' => 'order-101', 'amount' => '1.00', 'currency' => 'EGP', 'description' => null, 'metadata' => []];
        app(CreatePaymentIntent::class)->execute($this->data($product, $base, 'idem-101'));

        $this->expectException(IdempotencyHashConflict::class);
        app(CreatePaymentIntent::class)->execute($this->data($product, [...$base, 'amount' => '1.01'], 'idem-101'));
    }

    private function productContext(): array
    {
        $product = Product::query()->create(['public_id' => (string) Str::ulid(), 'name' => 'Payment Product', 'code' => 'payment-'.Str::lower(Str::random(8)), 'status' => 'active']);
        \DB::table('currencies')->updateOrInsert(['code' => 'EGP'], ['name' => 'Egyptian Pound', 'minor_units' => 2, 'is_active' => true, 'updated_at' => now(), 'created_at' => now()]);
        \DB::table('product_currencies')->insert(['product_id' => $product->id, 'currency_code' => 'EGP', 'created_at' => now(), 'updated_at' => now()]);

        return [$product, 'company-a'];
    }

    private function data(Product $product, array $payload, string $key): CreatePaymentIntentData
    {
        return new CreatePaymentIntentData($product->id, 'client-test', $key, CanonicalRequestHasher::hash($payload), $payload['source_subdomain'], $payload['external_reference'], $payload['amount'], $payload['currency'], $payload['description'], $payload['metadata'], null);
    }
}
