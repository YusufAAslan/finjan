<?php

namespace App\Shop;

use App\Models\Product;

final class CartLine
{
    public function __construct(
        public readonly Product $product,
        public readonly int $quantity,
        public readonly float $unitPrice,
        public readonly ?string $note,
        /** null when the line can be ordered, otherwise a translated reason. */
        public readonly ?string $issue = null,
    ) {}

    public function total(): float
    {
        return round($this->quantity * $this->unitPrice, 2);
    }
}
