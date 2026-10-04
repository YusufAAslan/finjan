<?php

namespace App\Http\Controllers\Admin;

use App\Bot\NLP\Knowledge;
use App\Bot\NLP\Normalizer;
use App\Http\Controllers\Controller;
use App\Models\BotIntent;
use App\Models\BotKeyword;
use App\Models\Product;
use App\Models\ProductAlias;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BotKnowledgeController extends Controller
{
    public function __construct(private Knowledge $knowledge) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $filter = fn ($query, string $column) => $search === ''
            ? $query
            : $query->where($column, 'like', '%'.Normalizer::normalize($search).'%');

        return view('admin.bot.index', [
            'search' => $search,
            'intents' => BotIntent::orderBy('key')->get(['id', 'key']),
            'products' => Product::active()->orderBy('name_en')->get(['id', 'name_ar', 'name_en']),
            'keywords' => $filter(BotKeyword::with('intent:id,key'), 'phrase_normalized')
                ->latest('id')->paginate(25, pageName: 'keywords')->withQueryString(),
            'aliases' => $filter(ProductAlias::with('product:id,name_ar,name_en'), 'alias_normalized')
                ->latest('id')->paginate(25, pageName: 'aliases')->withQueryString(),
        ]);
    }

    public function storeKeyword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'intent_id' => ['required', 'exists:bot_intents,id'],
            'phrase' => ['bail', 'required', 'string', 'max:150', $this->normalizedUnique(
                fn (string $normalized) => BotKeyword::where('phrase_normalized', $normalized)->exists(),
            )],
            'weight' => ['required', 'numeric', 'between:0.1,3'],
            'match_type' => ['required', Rule::in(BotKeyword::MATCH_TYPES)],
        ]);

        BotKeyword::create($data + ['language' => Normalizer::language($data['phrase'])]);

        return $this->refreshed('saved');
    }

    public function destroyKeyword(BotKeyword $keyword): RedirectResponse
    {
        $keyword->delete();

        return $this->refreshed('deleted');
    }

    public function storeAlias(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'alias' => ['bail', 'required', 'string', 'max:100', $this->normalizedUnique(
                fn (string $normalized) => ProductAlias::where('product_id', $request->integer('product_id'))
                    ->where('alias_normalized', $normalized)->exists(),
            )],
        ]);

        ProductAlias::create($data + ['language' => Normalizer::language($data['alias'])]);

        return $this->refreshed('saved');
    }

    public function destroyAlias(ProductAlias $alias): RedirectResponse
    {
        $alias->delete();

        return $this->refreshed('deleted');
    }

    /** Rejects text that normalises to under 2 characters or already exists in normalised form. */
    private function normalizedUnique(Closure $exists): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($exists) {
            $normalized = Normalizer::normalize((string) $value);
            if (mb_strlen($normalized) < 2) {
                $fail(__('validation.min.string', ['attribute' => $attribute, 'min' => 2]));
            } elseif ($exists($normalized)) {
                $fail(__('validation.unique', ['attribute' => $attribute]));
            }
        };
    }

    private function refreshed(string $message): RedirectResponse
    {
        $this->knowledge->flush();

        return back()->with('success', __("bot.admin.$message"));
    }
}
