<?php

namespace App\AI;

use App\Models\Product;
use Illuminate\Support\Collection;

final class MenuAnswer
{
    /**
     * @param  Collection<int, Product>  $products  Recommended products, already checked against the live menu.
     * @param  list<string>  $followUps
     */
    public function __construct(
        public readonly string $reply,
        public readonly Collection $products,
        public readonly array $followUps,
    ) {}
}
