@extends('layouts.member')

@section('title', __('Points History'))

@section('content')

{{-- Points balance hero --}}
<div class="d-flex align-items-center justify-content-between mb-4 p-4 rounded-3"
     style="background:linear-gradient(135deg,var(--fg-dark),var(--fg-blue));color:var(--fg-cream);">
    <div>
        <div style="font-size:.75rem;color:rgba(247,244,235,.55);text-transform:uppercase;letter-spacing:.1em;">
            {{ __('Points Balance') }}
        </div>
        <div style="font-size:2.8rem;font-weight:800;color:var(--fg-gold);line-height:1.1;">
            {{ number_format($user->points_balance) }}
        </div>
        <div style="font-size:.8rem;color:rgba(247,244,235,.5);">{{ __('points') }}</div>
    </div>
    <div style="font-size:5rem;opacity:.12;">⭐</div>
</div>

{{-- Full history --}}
<div class="card border-0 shadow-sm" style="border-radius:1rem;">
    <div class="card-header bg-white border-0 py-3 px-4">
        <h6 class="fw-700 mb-0" style="color:var(--fg-blue);">📋 {{ __('Points History') }}</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-fingan mb-0">
                <thead>
                    <tr>
                        <th>{{ __('Date') }}</th>
                        <th>{{ __('Description') }}</th>
                        <th>{{ __('Type') }}</th>
                        <th>{{ __('Points') }}</th>
                        <th>{{ __('Balance After') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($history as $entry)
                    <tr>
                        <td style="font-size:.82rem;color:#6b7280;">{{ $entry->created_at->format('d M Y, H:i') }}</td>
                        <td style="font-size:.85rem;">{{ $entry->description ?? '—' }}</td>
                        <td>
                            <span class="badge badge-points {{ $entry->type }} rounded-pill px-3"
                                  style="font-size:.72rem;">
                                {{ __(ucfirst($entry->type)) }}
                            </span>
                        </td>
                        <td>
                            <span class="fw-700 {{ $entry->points > 0 ? 'text-success' : 'text-danger' }}">
                                {{ $entry->points > 0 ? '+' : '' }}{{ number_format($entry->points) }}
                            </span>
                        </td>
                        <td style="font-weight:600;color:var(--fg-blue);">{{ number_format($entry->balance_after) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="text-center py-5 text-muted">{{ __('No records found') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($history->hasPages())
    <div class="card-footer bg-white border-0 px-4 py-3" style="border-radius:0 0 1rem 1rem;">
        {{ $history->links() }}
    </div>
    @endif
</div>

@endsection
