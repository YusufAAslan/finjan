<?php

namespace App\Http\Controllers;

use App\AI\AssistantUnavailable;
use App\AI\MenuAssistant;
use App\Http\Requests\AskMenuAssistantRequest;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class MenuAssistantController extends Controller
{
    public function __invoke(AskMenuAssistantRequest $request, MenuAssistant $assistant): JsonResponse
    {
        if (! MenuAssistant::enabled()) {
            Log::warning('Menu assistant unavailable', ['reason' => 'Groq API key is not configured.']);

            return $this->unavailable();
        }

        $question = $request->validated('question');
        $history = session()->get('menu_assistant.history', []);
        $history = is_array($history) ? $history : [];
        $previousProductIds = session()->get('menu_assistant.product_ids', []);
        $previousProductIds = is_array($previousProductIds) ? $previousProductIds : [];

        try {
            $answer = $assistant->answer($question, $history, $previousProductIds);
        } catch (AssistantUnavailable $e) {
            // The reason is ours (never the customer's question), and it stays in the log.
            Log::warning('Menu assistant unavailable', ['reason' => $e->getMessage()]);

            return $this->unavailable();
        }

        $history = array_slice(array_merge($history, [
            ['role' => 'user', 'content' => $question],
            ['role' => 'assistant', 'content' => $answer->reply],
        ]), -MenuAssistant::MAX_HISTORY_MESSAGES);
        $recommendedIds = $answer->products->pluck('id')->all();
        session([
            'menu_assistant.history' => $history,
            'menu_assistant.product_ids' => $recommendedIds !== []
                ? $recommendedIds
                : array_slice($previousProductIds, 0, MenuAssistant::MAX_RECOMMENDATIONS),
        ]);

        return response()->json([
            'reply' => $answer->reply,
            'follow_ups' => $answer->followUps,
            'products' => $answer->products->map(fn (Product $product) => [
                'id' => $product->id,
                'name' => $product->name,
                'category' => $product->category?->name,
                'price_label' => number_format((float) $product->price).' '.__('SYP'),
                'image_url' => $product->image_url,
            ])->all(),
        ]);
    }

    private function unavailable(): JsonResponse
    {
        return response()->json(['message' => __('assistant.unavailable')], 503);
    }
}
