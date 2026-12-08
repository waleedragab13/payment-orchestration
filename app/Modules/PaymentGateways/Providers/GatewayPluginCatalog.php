<?php

namespace App\Modules\PaymentGateways\Providers;

use App\Modules\PaymentGateways\Domain\Services\GatewayManifest;
use LogicException;

final class GatewayPluginCatalog
{
    /** @param list<GatewayPluginInterface> $plugins */
    public function __construct(private readonly array $plugins)
    {
        $codes = [];
        foreach ($plugins as $plugin) {
            $code = $plugin->manifest()->code;
            if (isset($codes[$code])) {
                throw new LogicException("Duplicate gateway code registered: [{$code}].");
            }
            $codes[$code] = true;
        }
    }

    /** @return list<GatewayPluginInterface> */
    public function all(): array
    {
        return $this->plugins;
    }

    /** @return list<GatewayManifest> */
    public function manifests(): array
    {
        return array_map(static fn (GatewayPluginInterface $plugin): GatewayManifest => $plugin->manifest(), $this->plugins);
    }
}
