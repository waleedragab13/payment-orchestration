<?php

namespace App\Modules\Integrations\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Audit\Domain\Contracts\AuditLogger;
use App\Modules\Integrations\Application\UseCases\CreateProductApiClient;
use App\Modules\Integrations\Application\UseCases\DisableProductApiClient;
use App\Modules\Integrations\Application\UseCases\RevokeProductApiClient;
use App\Modules\Integrations\Application\UseCases\RotateProductApiClient;
use App\Modules\Integrations\Infrastructure\Persistence\Eloquent\ProductApiClient;
use App\Modules\Integrations\Presentation\Http\Requests\StoreProductApiClientRequest;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Passport\Passport;

final class ProductApiClientController extends Controller
{
    public function __construct(
        private readonly CreateProductApiClient $create,
        private readonly RotateProductApiClient $rotate,
        private readonly RevokeProductApiClient $revoke,
        private readonly DisableProductApiClient $disable,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Product $product): Response
    {
        $this->authorize('viewAny', [ProductApiClient::class, $product]);

        return Inertia::render('Admin/Products/ApiClients', [
            'product' => $product,
            'clients' => ProductApiClient::query()->where('product_id', $product->getKey())->latest()->get()->map(fn (ProductApiClient $client): array => [
                'id' => $client->getKey(),
                'public_id' => $client->public_id,
                'name' => $client->name,
                'status' => $client->status,
                'last_used_at' => $client->last_used_at?->toDateTimeString(),
                'credential_version' => $client->credential_version,
                'permitted_scopes' => $client->permittedScopes(),
            ]),
            'scopes' => Passport::scopes(),
        ]);
    }

    public function store(StoreProductApiClientRequest $request, Product $product): RedirectResponse
    {
        $credentials = $this->create->execute($product, $request->string('name')->toString(), $request->array('scopes'), $request->input('expires_at'));
        $this->audit->record('integration.client.created', ProductApiClient::class, (string) $credentials->client->public_id, $product->getKey(), ['scopes' => $credentials->client->permittedScopes()], $request->user()->getKey());

        return redirect()->route('admin.products.api-clients.index', $product)->with('api_client_secret', $credentials->plainSecret)->with('status', 'API client created. Save the secret now; it will not be shown again.');
    }

    public function rotate(Product $product, ProductApiClient $apiClient): RedirectResponse
    {
        $this->authorizeMapping($product, $apiClient);
        $credentials = $this->rotate->execute($apiClient);
        $this->audit->record('integration.client.rotated', ProductApiClient::class, (string) $apiClient->public_id, $product->getKey(), ['credential_version' => $apiClient->credential_version], request()->user()->getKey());

        return back()->with('api_client_secret', $credentials->plainSecret)->with('status', 'API client secret rotated. Save the new secret now.');
    }

    public function revoke(Product $product, ProductApiClient $apiClient): RedirectResponse
    {
        $this->authorizeMapping($product, $apiClient);
        $this->revoke->execute($apiClient);
        $this->audit->record('integration.client.revoked', ProductApiClient::class, (string) $apiClient->public_id, $product->getKey(), [], request()->user()->getKey());

        return back()->with('status', 'API client revoked.');
    }

    public function disable(Product $product, ProductApiClient $apiClient): RedirectResponse
    {
        $this->authorizeMapping($product, $apiClient);
        $this->disable->execute($apiClient);
        $this->audit->record('integration.client.disabled', ProductApiClient::class, (string) $apiClient->public_id, $product->getKey(), [], request()->user()->getKey());

        return back()->with('status', 'API client disabled.');
    }

    private function authorizeMapping(Product $product, ProductApiClient $apiClient): void
    {
        abort_unless((int) $apiClient->product_id === (int) $product->getKey(), 404);
        $this->authorize('manage', [ProductApiClient::class, $product]);
    }
}
