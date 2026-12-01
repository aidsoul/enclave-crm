<?php

namespace App\Http\Resources\Concerns;

trait SanitizesExtraData
{
    /**
     * Strip sensitive internal anti-fraud telemetry while keeping UI-facing fields.
     *
     * @param  array<string, mixed>|null  $extraData
     * @return array<string, mixed>|null
     */
    protected function sanitizeExtraData(?array $extraData): ?array
    {
        if ($extraData === null) {
            return null;
        }

        if (isset($extraData['_antifraud']) && is_array($extraData['_antifraud'])) {
            $extraData['_antifraud'] = [
                'is_suspicious' => (bool) ($extraData['_antifraud']['is_suspicious'] ?? false),
                'client_ip' => $extraData['_antifraud']['client_ip'] ?? null,
            ];
        }

        return $extraData;
    }
}
