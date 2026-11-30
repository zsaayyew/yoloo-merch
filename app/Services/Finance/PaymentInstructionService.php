<?php

namespace App\Services\Finance;

use App\Models\PaymentMethodConfiguration;

class PaymentInstructionService
{
    /** @return array{label: string, image_url: string, instructions: string|null}|null */
    public function activeQris(): ?array
    {
        $configuration = PaymentMethodConfiguration::query()
            ->where('method', PaymentMethodConfiguration::METHOD_QRIS)
            ->where('is_active', true)
            ->first();

        if ($configuration === null || $configuration->qrImageUrl() === null) {
            return null;
        }

        return [
            'label' => $configuration->label,
            'image_url' => $configuration->qrImageUrl(),
            'instructions' => $configuration->instructions,
        ];
    }
}
