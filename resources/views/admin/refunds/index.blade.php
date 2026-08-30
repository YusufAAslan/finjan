@extends('layouts.admin')

@section('title', __('refunds.title'))
@section('page_title', __('refunds.title'))

@section('content')
<div class="mb-4">
    <p class="text-muted mb-0">{{ __('refunds.subtitle') }}</p>
</div>

<div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('admin.refunds.index') }}" class="d-flex gap-2 flex-wrap">
            <input type="text" name="search" class="form-control" style="max-width:360px;"
                   value="{{ $search }}"
                   placeholder="{{ __('refunds.search_placeholder') }}">
            <button type="submit" class="btn btn-brand rounded-pill px-4">{{ __('Search') }}</button>
            @if($search !== '')
                <a href="{{ route('admin.refunds.index') }}" class="btn btn-outline-secondary rounded-pill px-4">
                    {{ __('Cancel') }}
                </a>
            @endif
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm" style="border-radius:1rem;">
    <div class="card-header bg-white border-0 d-flex align-items-center justify-content-between py-3 px-4"
         style="border-radius:1rem 1rem 0 0;">
        <h6 class="fw-700 mb-0" style="color:var(--fg-blue);">
            ↩️ {{ __('refunds.title') }}
            <span class="badge ms-2" style="background:rgba(30,58,138,.1);color:var(--fg-blue);font-size:.7rem;">
                {{ $orders->total() }}
            </span>
        </h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-fingan mb-0">
                <thead>
                    <tr>
                        <th>{{ __('refunds.order') }}</th>
                        <th>{{ __('refunds.employee') }}</th>
                        <th>{{ __('refunds.customer') }}</th>
                        <th>{{ __('refunds.completed_at') }}</th>
                        <th>{{ __('refunds.total') }}</th>
                        <th>{{ __('refunds.refunded') }}</th>
                        <th>{{ __('refunds.net') }}</th>
                        <th>{{ __('refunds.status') }}</th>
                        <th>{{ __('refunds.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        @php
                            $isFullyRefunded = $order->status === \App\Enums\OrderStatus::Refunded;
                            $statusLabel = $isFullyRefunded
                                ? __('refunds.statuses.refunded')
                                : __('refunds.statuses.completed');
                        @endphp
                        <tr>
                            <td class="fw-600">#{{ $order->id }}</td>
                            <td>{{ $order->employee?->name ?? '—' }}</td>
                            <td>{{ $order->customer?->name ?? __('refunds.walk_in') }}</td>
                            <td class="text-muted" style="font-size:.85rem;">
                                {{ $order->completed_at?->format('d M Y H:i') }}
                            </td>
                            <td>{{ number_format($order->total_amount, 2) }} {{ __('SYP') }}</td>
                            <td>{{ number_format($order->refunded_amount, 2) }} {{ __('SYP') }}</td>
                            <td>{{ number_format($order->refundableRemaining(), 2) }} {{ __('SYP') }}</td>
                            <td>
                                <span class="badge rounded-pill px-3"
                                      style="font-size:.72rem;background:{{ $isFullyRefunded ? 'rgba(239,68,68,.12)' : 'rgba(34,197,94,.12)' }};
                                             color:{{ $isFullyRefunded ? '#dc2626' : '#15803d' }};">
                                    {{ $statusLabel }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('admin.refunds.show', $order) }}"
                                   class="btn btn-sm btn-outline-brand rounded-pill px-3">
                                    {{ __('refunds.view') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5">{{ __('refunds.empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($orders->hasPages())
        <div class="card-footer bg-white border-0 py-3 px-4" style="border-radius:0 0 1rem 1rem;">
            {{ $orders->links() }}
        </div>
    @endif
</div>
@endsection
