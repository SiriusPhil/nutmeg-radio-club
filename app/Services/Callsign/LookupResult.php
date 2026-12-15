<?php

namespace App\Services\Callsign;

final class LookupResult
{
    public function __construct(
        public readonly string $callsign,
        public readonly ?string $firstName = null,
        public readonly ?string $lastName = null,
        public readonly ?string $nickname = null,
        public readonly ?string $city = null,
        public readonly ?string $state = null,
        public readonly ?string $country = null,
        public readonly ?string $grid = null,
        public readonly ?string $licenseClass = null,
        public readonly string $source = 'unknown',
    ) {}

    public function toAttributes(): array
    {
        return [
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'nickname' => $this->nickname,
            'city' => $this->city,
            'state' => $this->state,
            'country' => $this->country,
            'grid' => $this->grid,
            'license_class' => $this->licenseClass,
            'source' => $this->source,
            'found' => true,
        ];
    }
}
