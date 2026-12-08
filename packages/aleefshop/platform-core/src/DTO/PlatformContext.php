<?php

namespace AleefShop\PlatformCore\DTO;

final readonly class PlatformContext
{
    public function __construct(
        public int $tenantId,
        public string $tenantPublicId,
        public string $tenantCode,
        public string $tenantName,
        public string $countryCode,
        public ?string $currencyCode,
        public ?string $timezone,
        public int $principalId,
        public string $principalType,
        public string $roleKey,
        public ?int $storeId = null,
    ) {
    }

    public function toArray(): array
    {
        return [
            'tenant' => ['id' => $this->tenantId, 'public_id' => $this->tenantPublicId, 'code' => $this->tenantCode, 'name' => $this->tenantName],
            'country' => ['code' => $this->countryCode, 'currency_code' => $this->currencyCode, 'timezone' => $this->timezone],
            'principal' => ['id' => $this->principalId, 'type' => $this->principalType, 'role' => $this->roleKey],
            'store_id' => $this->storeId,
        ];
    }
}
