<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class PushSubscriptionController extends Controller
{
    private const BASE64URL = '/^[A-Za-z0-9_-]+={0,2}$/';

    /**
     * Shape matches the browser's PushSubscription.toJSON(). An endpoint is
     * unique per browser, so re-subscribing from another account moves it.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:2048', 'url:https'],
            'keys' => ['required', 'array'],
            'keys.p256dh' => ['required', 'string', 'max:255', 'regex:'.self::BASE64URL],
            'keys.auth' => ['required', 'string', 'max:255', 'regex:'.self::BASE64URL],
            'contentEncoding' => ['nullable', 'string', 'in:aes128gcm,aesgcm'],
        ]);

        try {
            $subscription = $this->saveFor($request, $data);
        } catch (UniqueConstraintViolationException) {
            // A concurrent request inserted the same endpoint first; update that row instead.
            $subscription = $this->saveFor($request, $data);
        }

        return response()->json(
            ['message' => __('push.subscribed')],
            $subscription->wasRecentlyCreated ? Response::HTTP_CREATED : Response::HTTP_OK,
        );
    }

    /**
     * Always 204 so the response does not reveal whether another account owns the endpoint.
     */
    public function destroy(Request $request): Response
    {
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:2048'],
        ]);

        $request->user()->pushSubscriptions()
            ->where('endpoint_hash', PushSubscription::hashEndpoint($data['endpoint']))
            ->delete();

        return response()->noContent();
    }

    private function saveFor(Request $request, array $data): PushSubscription
    {
        $subscription = PushSubscription::query()
            ->firstOrNew(['endpoint_hash' => PushSubscription::hashEndpoint($data['endpoint'])]);

        $subscription->fill([
            'endpoint' => $data['endpoint'],
            'public_key' => $data['keys']['p256dh'],
            'auth_token' => $data['keys']['auth'],
            'content_encoding' => $data['contentEncoding'] ?? 'aes128gcm',
            'locale' => app()->getLocale(),
            'user_agent' => $request->userAgent() ? Str::limit($request->userAgent(), 512, '') : null,
        ]);
        $subscription->user_id = $request->user()->id;
        $subscription->save();

        return $subscription;
    }
}
