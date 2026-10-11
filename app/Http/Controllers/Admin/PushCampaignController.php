<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePushCampaignRequest;
use App\Models\PushCampaign;
use App\Models\PushSubscription;
use App\Push\PushNotifier;
use App\Push\SendPushCampaign;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PushCampaignController extends Controller
{
    public function index(): View
    {
        return view('admin.push-campaigns.index', [
            'campaigns' => PushCampaign::query()->with(['creator', 'sender'])->latest()->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.push-campaigns.create');
    }

    public function store(StorePushCampaignRequest $request): RedirectResponse
    {
        $campaign = new PushCampaign($request->validated());
        $campaign->status = PushCampaign::DRAFT;
        $campaign->created_by = $request->user()->id;
        $campaign->save();

        return redirect()->route('admin.push-campaigns.show', $campaign);
    }

    public function show(PushCampaign $pushCampaign, PushNotifier $notifier): View
    {
        return view('admin.push-campaigns.show', [
            'campaign' => $pushCampaign,
            'audience' => $this->audience(),
            'configured' => $notifier->isConfigured(),
        ]);
    }

    /**
     * Sends only with explicit confirmation and only if the audience still matches the
     * preview the admin confirmed. The draft → queued switch is atomic, so a double
     * submit or a second admin can never queue the same campaign twice.
     */
    public function send(Request $request, PushCampaign $pushCampaign, PushNotifier $notifier): RedirectResponse
    {
        $data = $request->validate([
            'confirm' => ['accepted'],
            'expected_devices' => ['required', 'integer', 'min:0'],
        ]);

        $back = redirect()->route('admin.push-campaigns.show', $pushCampaign);

        if (! $notifier->isConfigured()) {
            return $back->with('error', __('campaigns.messages.not_configured'));
        }

        $devices = $this->audience()['devices'];

        if ($devices === 0) {
            return $back->with('error', __('campaigns.messages.no_recipients'));
        }

        if ($devices !== (int) $data['expected_devices']) {
            return $back->with('error', __('campaigns.messages.audience_changed'));
        }

        $queued = PushCampaign::query()
            ->whereKey($pushCampaign->id)
            ->where('status', PushCampaign::DRAFT)
            ->update([
                'status' => PushCampaign::QUEUED,
                'sent_by' => $request->user()->id,
                'queued_at' => now(),
            ]);

        if ($queued !== 1) {
            return $back->with('error', __('campaigns.messages.already_sent'));
        }

        SendPushCampaign::dispatch($pushCampaign->id);

        return redirect()
            ->route('admin.push-campaigns.index')
            ->with('success', __('campaigns.messages.queued'));
    }

    public function destroy(PushCampaign $pushCampaign): RedirectResponse
    {
        $deleted = PushCampaign::query()
            ->whereKey($pushCampaign->id)
            ->where('status', PushCampaign::DRAFT)
            ->delete();

        return redirect()
            ->route('admin.push-campaigns.index')
            ->with($deleted ? 'success' : 'error', __($deleted ? 'campaigns.messages.deleted' : 'campaigns.messages.only_drafts'));
    }

    /** @return array{members: int, devices: int} */
    private function audience(): array
    {
        return [
            'members' => PushSubscription::query()->deliverable()->distinct()->count('user_id'),
            'devices' => PushSubscription::query()->deliverable()->count(),
        ];
    }
}
