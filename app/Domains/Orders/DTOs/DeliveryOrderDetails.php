<?php

declare(strict_types=1);

namespace App\Domains\Orders\DTOs;

final readonly class DeliveryOrderDetails
{
    /**
     * @param  array<string, mixed>  $address
     * @param  list<array<string, mixed>>  $items
     */
    public function __construct(
        public string $cooperativeOrderId,
        public string $cooperativeOrderReference,
        public string $orderReference,
        public string $customerName,
        public ?string $customerTelephone,
        public string $cooperativeName,
        public array $address,
        public array $items,
        public string $itemsSubtotal,
        public string $deliveryFee,
        public string $grandTotal,
        public string $orderId,
        public string $customerId,
        public string $cooperativeId,
        public int $cooperativeOrderCount,
    ) {}
}
