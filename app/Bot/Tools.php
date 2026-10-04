<?php

namespace App\Bot;

use App\Enums\PaymentMethod;
use App\Models\Category;
use App\Models\Product;
use App\Models\Reward;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * The only data the bot can read. Every query filters to active records, and the
 * customer is always the authenticated session user — never anything typed in a message.
 */
class Tools
{
    /** @return list<array{id: int, name: string, price: string, description: string}> */
    public function searchProducts(array $productIds, array $categoryIds, string $lang, ?int $limit = null): array
    {
        return $this->format($this->products()
            ->where(fn ($q) => $q->whereIn('id', $productIds)->orWhereIn('category_id', $categoryIds))
            ->orderBy('category_id')->orderBy('sort_order')
            ->limit($limit ?? ($productIds !== [] ? config('bot.max_products') : 12))
            ->get(), $lang);
    }

    /** Three active products, featured first, optionally within the given categories. */
    public function recommendProducts(array $categoryIds, string $lang): array
    {
        return $this->format($this->products()
            ->when($categoryIds !== [], fn ($q) => $q->whereIn('category_id', $categoryIds))
            ->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('id')
            ->limit(3)->get(), $lang);
    }

    private function products()
    {
        return Product::active()->whereHas('category', fn ($q) => $q->where('is_active', true));
    }

    private function format($products, string $lang): array
    {
        return $products->map(fn (Product $p) => [
            'id' => $p->id,
            'name' => $p->{"name_$lang"},
            'price' => number_format((float) $p->price).' '.trans(config('business.currency'), [], $lang),
            'description' => (string) $p->{"description_$lang"},
        ])->all();
    }

    /** @return array{categories: list<string>, url: string} */
    public function getMenu(string $lang): array
    {
        return [
            'categories' => Category::where('is_active', true)->orderBy('sort_order')->pluck("name_$lang")->all(),
            'url' => route('menu', ['lang' => $lang]),
        ];
    }

    /** @return array{found: bool, name?: string, points?: int} */
    public function getLoyaltyPoints(?User $user): array
    {
        return $user?->isMember() && $user->is_active
            ? ['found' => true, 'name' => Str::before($user->name, ' '), 'points' => (int) $user->points_balance]
            : ['found' => false];
    }

    /** Only explicitly configured details; missing ones are simply absent. */
    public function getBusinessInformation(): array
    {
        $info = array_filter(config('business.contact'));
        if (isset($info['whatsapp'])) {
            $info['whatsapp'] = 'https://wa.me/'.preg_replace('/\D/', '', $info['whatsapp']);
        }

        return $info;
    }

    /** null when opening/closing times aren't configured. */
    public function isOpen(): ?bool
    {
        ['opens_at' => $open, 'closes_at' => $close, 'timezone' => $tz] = config('business.hours');
        if (! $open || ! $close) {
            return null;
        }
        $now = now($tz)->format('H:i');

        return $open < $close ? $now >= $open && $now < $close : $now >= $open || $now < $close;
    }

    /** @return list<array{name: string, points: int}> */
    public function getRewards(string $lang): array
    {
        return Reward::where('is_active', true)->orderBy('points_required')->get()
            ->map(fn (Reward $r) => ['name' => $r->{"name_$lang"}, 'points' => (int) $r->points_required])->all();
    }

    /** @return list<string> */
    public function getPaymentMethods(string $lang): array
    {
        return array_map(fn (PaymentMethod $m) => trans("bot.payment_method.{$m->value}", [], $lang), PaymentMethod::cases());
    }
}
