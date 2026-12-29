<?php

namespace MixCode\MixPixel\Core\Data;

final readonly class ContentItem
{
    public function __construct(
        public string $id,
        public int $quantity = 1,
        public ?float $price = null,
        public ?string $name = null,
        public ?string $category = null,
        public ?string $brand = null,
        public ?string $itemType = null,
    ) {}

    /**
     * @return array{
     *     id: string,
     *     quantity: int,
     *     price: float|null,
     *     name: string|null,
     *     category: string|null,
     *     brand: string|null,
     *     item_type: string|null,
     * }
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'quantity' => $this->quantity,
            'price' => $this->price,
            'name' => $this->name,
            'category' => $this->category,
            'brand' => $this->brand,
            'item_type' => $this->itemType,
        ];
    }

    /**
     * @param  array{
     *     id: string,
     *     quantity?: int,
     *     price?: float|int|null,
     *     name?: string|null,
     *     category?: string|null,
     *     brand?: string|null,
     *     item_type?: string|null,
     * }  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) $data['id'],
            quantity: isset($data['quantity']) ? (int) $data['quantity'] : 1,
            price: isset($data['price']) ? (float) $data['price'] : null,
            name: isset($data['name']) ? (string) $data['name'] : null,
            category: isset($data['category']) ? (string) $data['category'] : null,
            brand: isset($data['brand']) ? (string) $data['brand'] : null,
            itemType: isset($data['item_type']) ? (string) $data['item_type'] : null,
        );
    }
}
