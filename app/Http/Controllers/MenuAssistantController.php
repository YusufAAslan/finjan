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

        try {
            $answer = $assistant->answer($request->validated('question'));
        } catch (AssistantUnavailable $e) {
            // The reason is ours (never the customer's question), and it stays in the log.
            Log::warning('Menu assistant unavailable', ['reason' => $e->getMessage()]);

            return $this->unavailable();
        }

        return response()->json([
            'reply' => $answer->reply,
            'products' => $answer->products->map(fn (Product $product) => [
                'id' => $product->id,
                'name' => $product->name,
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
