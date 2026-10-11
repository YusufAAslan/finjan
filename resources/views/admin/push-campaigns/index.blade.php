@extends('layouts.admin')

@section('title', __('campaigns.title'))
@section('page_title', __('campaigns.title'))

@section('content')
<div class="mb-4">
    <p class="text-muted mb-0">{{ __('campaigns.subtitle') }}</p>
</div>

<div class="card border-0 shadow-sm" style="border-radius:1rem;">
    <div class="card-header bg-white border-0 d-flex align-items-center justify-content-between py-3 px-4"
         style="border-radius:1rem 1rem 0 0;">
        <h6 class="fw-700 mb-0" style="color:var(--fg-blue);">🔔 {{ __('campaigns.title') }}</h6>
        <a href="{{ route('admin.push-campaigns.create') }}" class="btn btn-brand btn-sm rounded-pill px-4">
            + {{ __('campaigns.create') }}
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-fingan mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ __('campaigns.fields.title_' . (app()->getLocale() === 'ar' ? 'ar' : 'en')) }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('campaigns.recipients') }}</th>
                        <th>{{ __('campaigns.created_by') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($campaigns as $campaign)
                        <tr>
                            <td class="text-muted" style="font-size:.8rem;">{{ $campaign->id }}</td>
                            <td>
                                <div class="fw-600" style="font-size:.88rem;">
                                    {{ app()->getLocale() === 'ar' ? $campaign->title_ar : $campaign->title_en }}
                                </div>
                                <div style="font-size:.73rem;color:#9ca3af;">
                                    {{ ($campaign->sent_at ?? $campaign->created_at)->format('d M Y, H:i') }}
                                </div>
                            </td>
                            <td>
                                <span class="badge rounded-pill px-3 {{ match ($campaign->status) {
                                    'sent' => 'bg-success-subtle text-success',
                                    'queued' => 'bg-warning-subtle text-warning-emphasis',
                                    'failed' => 'bg-danger-subtle text-danger',
                                    default => 'bg-secondary-subtle text-secondary',
                                } }}" style="font-size:.72rem;">
                                    {{ __('campaigns.status.' . $campaign->status) }}
                                </span>
                            </td>
                            <td class="text-muted" style="font-size:.85rem;">{{ $campaign->recipients_count ?? '—' }}</td>
                            <td class="text-muted" style="font-size:.85rem;">{{ $campaign->creator?->name ?? '—' }}</td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="{{ route('admin.push-campaigns.show', $campaign) }}"
                                       class="btn btn-sm btn-outline-secondary rounded-pill px-3" style="font-size:.75rem;">
                                        {{ $campaign->isDraft() ? __('campaigns.preview') : __('View') }}
                                    </a>
                                    @if($campaign->isDraft())
                                        <form method="POST" action="{{ route('admin.push-campaigns.destroy', $campaign) }}">
                                            @csrf @method('DELETE')
                                            <button type="button" data-confirm-delete
                                                    class="btn btn-sm btn-outline-danger rounded-pill px-3" style="font-size:.75rem;">
                                                {{ __('Delete') }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">{{ __('No records found') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($campaigns->hasPages())
        <div class="card-footer bg-white border-0 px-4 py-3" style="border-radius:0 0 1rem 1rem;">
            {{ $campaigns->links() }}
        </div>
    @endif
</div>
@endsection
