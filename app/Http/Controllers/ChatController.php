<?php

namespace App\Http\Controllers;

use App\Bot\Bot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ChatController extends Controller
{
    public function __invoke(Request $request, Bot $bot): JsonResponse
    {
        $data = $request->validate([
            'message' => ['nullable', 'string', 'max:500'],
            'action' => ['nullable', Rule::in(array_keys(Bot::ACTIONS))],
        ]);

        return response()->json($bot->reply(
            $request->user(),
            (string) ($data['message'] ?? ''),
            $data['action'] ?? null,
            (string) ($request->user()?->id ?? $request->session()->getId()),
        ));
    }
}
