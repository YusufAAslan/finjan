<?php

namespace App\Bot\NLP;

final readonly class IntentMatch
{
    /**
     * @param  array{products: list<int>, categories: list<int>, unavailable: list<int>}  $entities
     * @param  bool  $greeted  The message also greeted (answer the actionable part, prefixed by a greeting).
     */
    public function __construct(
        public string $intent,
        public float $confidence,
        public array $entities = ['products' => [], 'categories' => [], 'unavailable' => []],
        public bool $arabizi = false,
        public bool $greeted = false,
    ) {}

    public function withIntent(string $intent): self
    {
        return new self($intent, $this->confidence, $this->entities, $this->arabizi, $this->greeted);
    }

    public function withEntities(array $entities): self
    {
        return new self($this->intent, $this->confidence, $entities, $this->arabizi, $this->greeted);
    }

    public function hasEntities(): bool
    {
        return $this->entities['products'] !== [] || $this->entities['categories'] !== [] || $this->entities['unavailable'] !== [];
    }
}
