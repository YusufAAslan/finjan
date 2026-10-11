@extends('layouts.admin')

@section('title', __('shop.admin.navigation'))
@section('page_title', __('shop.admin.navigation'))

@section('content')
@php
    $tabs = ['open' => __('shop.admin.tab_open').' ('.$openCount.')', 'all' => __('shop.admin.tab_all')];
    foreach (\App\Enums\OrderStatus::cases() as $s) {
        if ($s === \App\Enums\OrderStatus::Pending) { continue; }
        $tabs[$s->value] = $s->label();
    }
@endphp

<div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
    <div class="card-body p-3">
        <div class="d-flex flex-wrap gap-2 mb-3">
            @foreach(['open' => $tabs['open'], 'pending' => \App\Enums\OrderStatus::Pending->label().' ('.($counts['pending'] ?? 0).')'] + $tabs as $key => $label)
                <a href="{{ route('admin.online-orders.index', array_filter(['status' => $key, 'search' => request('search'), 'fulfillment' => request('fulfillment')])) }}"
                   class="btn btn-sm rounded-pill {{ $status === $key ? 'btn-brand' : 'btn-outline-secondary' }}">{{ $label }}</a>
            @endforeach
        </div>
        <form method="GET" class="d-flex gap-2 flex-wrap">
            <input type="hidden" name="status" value="{{ $status }}">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" style="max-width:260px;"
                   placeholder="{{ __('shop.admin.search') }}">
            <select name="fulfillment" class="form-select" style="max-width:180px;">
                <option value="">{{ __('shop.admin.all_fulfillment') }}</option>
                @foreach(\App\Enums\FulfillmentType::cases() as $f)
                    <option value="{{ $f->value }}" {{ request('fulfillment') === $f->value ? 'selected' : '' }}>{{ $f->label() }}</option>
                @endforeach
            </select>
            <button class="btn btn-brand rounded-pill px-4">{{ __('Search') }}</button>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm" style="border-radius:1rem;">
    <div class="table-responsive">
        <table class="table table-fingan mb-0 align-middle">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('shop.admin.customer') }}</th>
                    <th>{{ __('shop.admin.type') }}</th>
                    <th>{{ __('shop.cart.total') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('shop.admin.placed') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td class="fw-bold">{{ $order->number }}</td>
                        <td>
                            {{ $order->customer?->name ?? '—' }}
                            <div class="small text-muted">{{ $order->customer?->phone }}</div>
                        </td>
                        <td>{{ $order->fulfillment_type?->label() }}</td>
                        <td>{{ number_format($order->total_amount) }} {{ __('SYP') }}</td>
                        <td><span class="badge bg-{{ $order->status->colour() }}">{{ $order->status->label() }}</span></td>
                        <td class="small text-muted">{{ $order->placed_at?->diffForHumans() }}</td>
                        <td class="text-end">
                            <a href="{{ route('admin.online-orders.show', $order->id) }}"
                               class="btn btn-sm btn-outline-secondary rounded-pill px-3">{{ __('shop.admin.open') }}</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-5 text-muted">{{ __('No records found') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($orders->hasPages())
        <div class="card-footer bg-white border-0 px-4 py-3">{{ $orders->links() }}</div>
    @endif
</div>
@endsection
