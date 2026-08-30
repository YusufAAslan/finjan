@extends('layouts.admin')

@section('title', __('refunds.details'))
@section('page_title', __('refunds.details'))

@section('content')
@php
    $primaryPayment = $order->payments->first();
    $remaining = $order->refundableRemaining();
    $canRefund = $order->isRefundable() && $refundablePayments->isNotEmpty();
@endphp

<div class="mb-3">
    <a href="{{ route('admin.refunds.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
        ← {{ __('refunds.title') }}
    </a>
</div>

@if($errors->any())
    <div class="alert alert-danger mb-4" role="alert">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-7">
        <section class="checkout-panel">
            <div class="checkout-panel-header d-flex justify-content-between align-items-center">
                <h2 class="mb-0">{{ __('refunds.order') }} #{{ $order->id }}</h2>
                <span class="badge rounded-pill px-3"
                      style="font-size:.75rem;background:{{ $order->status === \App\Enums\OrderStatus::Refunded ? 'rgba(239,68,68,.12)' : 'rgba(34,197,94,.12)' }};
                             color:{{ $order->status === \App\Enums\OrderStatus::Refunded ? '#dc2626' : '#15803d' }};">
                    {{ $order->status === \App\Enums\OrderStatus::Refunded
                        ? __('refunds.statuses.refunded')
                        : __('refunds.statuses.completed') }}
                </span>
            </div>
            <div class="checkout-panel-scroll">
                <div class="p-3 border-bottom" style="border-color:#edf0f5 !important;">
                    <div class="row g-3 small">
                        <div class="col-sm-6">
                            <div class="text-muted">{{ __('refunds.employee') }}</div>
                            <div class="fw-600">{{ $order->employee?->name ?? '—' }}</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted">{{ __('refunds.customer') }}</div>
                            <div class="fw-600">{{ $order->customer?->name ?? __('refunds.walk_in') }}</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted">{{ __('refunds.completed_at') }}</div>
                            <div class="fw-600">{{ $order->completed_at?->format('d M Y H:i') }}</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted">{{ __('refunds.payment_method') }}</div>
                            <div class="fw-600">{{ __('checkout.cash') }}</div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-fingan mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('refunds.product') }}</th>
                                <th>{{ __('refunds.quantity') }}</th>
                                <th>{{ __('refunds.unit_price') }}</th>
                                <th>{{ __('refunds.line_total') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($order->items as $item)
                                <tr>
                                    <td>{{ app()->getLocale() === 'ar' ? $item->product_name_ar : $item->product_name_en }}</td>
                                    <td>{{ $item->quantity }}</td>
                                    <td>{{ number_format($item->unit_price, 2) }} {{ __('SYP') }}</td>
                                    <td>{{ number_format($item->line_total, 2) }} {{ __('SYP') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>

    <div class="col-lg-5">
        <section class="checkout-panel checkout-cart-panel">
            <div class="checkout-panel-header">
                <h2>{{ __('refunds.payment') }}</h2>
            </div>
            <div class="checkout-fields">
                <div class="checkout-totals">
                    <div><span>{{ __('checkout.subtotal') }}</span><strong>{{ number_format($order->subtotal, 2) }} {{ __('SYP') }}</strong></div>
                    <div><span>{{ __('checkout.discount') }}</span><strong>{{ number_format($order->discount_amount, 2) }} {{ __('SYP') }}</strong></div>
                    <div class="checkout-total"><span>{{ __('refunds.total') }}</span><strong>{{ number_format($order->total_amount, 2) }} {{ __('SYP') }}</strong></div>
                    <div><span>{{ __('refunds.refunded') }}</span><strong>{{ number_format($order->refunded_amount, 2) }} {{ __('SYP') }}</strong></div>
                    <div class="checkout-total"><span>{{ __('refunds.remaining_refundable') }}</span><strong>{{ number_format($remaining, 2) }} {{ __('SYP') }}</strong></div>
                </div>

                @if($primaryPayment)
                    <div class="small text-muted border-top pt-3" style="border-color:#edf0f5 !important;">
                        @if(isset($primaryPayment->metadata['cash_received']))
                            <div class="d-flex justify-content-between mb-1">
                                <span>{{ __('refunds.cash_received') }}</span>
                                <span>{{ number_format($primaryPayment->metadata['cash_received'], 2) }} {{ __('SYP') }}</span>
                            </div>
                        @endif
                        @if(isset($primaryPayment->metadata['change_given']))
                            <div class="d-flex justify-content-between">
                                <span>{{ __('refunds.change_given') }}</span>
                                <span>{{ number_format($primaryPayment->metadata['change_given'], 2) }} {{ __('SYP') }}</span>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            @if($canRefund)
                <form method="POST"
                      action="{{ route('admin.refunds.store', $order) }}"
                      id="refundForm"
                      class="checkout-panel-footer"
                      data-confirm="{{ __('refunds.confirm_prompt', [
                          'amount' => ':amount',
                          'number' => $order->id,
                      ]) }}">
                    @csrf
                    <input type="hidden" name="payment_id" value="{{ $refundablePayments->first()->id }}">

                    <div class="checkout-fields border-0 pt-0">
                        <label for="refundAmount" class="form-label fw-600">{{ __('refunds.refund_amount') }}</label>
                        <div class="input-group">
                            <input type="number"
                                   name="refund_amount"
                                   id="refundAmount"
                                   class="form-control @error('refund_amount') is-invalid @enderror"
                                   min="0.01"
                                   step="0.01"
                                   max="{{ $remaining }}"
                                   value="{{ old('refund_amount') }}"
                                   required>
                            <span class="input-group-text">{{ __('SYP') }}</span>
                        </div>
                        @error('refund_amount')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror

                        <button type="button"
                                class="btn btn-sm btn-outline-secondary rounded-pill"
                                id="fullRefundBtn"
                                data-max="{{ $remaining }}">
                            {{ __('refunds.full_refund') }}
                        </button>
                    </div>

                    <button type="submit"
                            class="btn btn-brand w-100 rounded-pill"
                            id="refundSubmitBtn">
                        {{ __('refunds.confirm_refund') }}
                    </button>
                </form>
            @else
                <div class="checkout-panel-footer">
                    <div class="alert alert-secondary mb-0">
                        {{ $remaining <= 0 ? __('refunds.fully_refunded') : __('refunds.not_refundable') }}
                    </div>
                </div>
            @endif
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('refundForm');
    if (!form) return;

    const amountInput = document.getElementById('refundAmount');
    const submitBtn = document.getElementById('refundSubmitBtn');
    const fullBtn = document.getElementById('fullRefundBtn');
    const max = parseFloat(fullBtn?.dataset.max || amountInput.max || '0');
    const confirmTemplate = form.dataset.confirm || '';

    const syncState = () => {
        const value = parseFloat(amountInput.value || '0');
        const valid = value > 0 && value <= max;
        submitBtn.disabled = !valid;
    };

    fullBtn?.addEventListener('click', () => {
        amountInput.value = max.toFixed(2);
        syncState();
    });

    amountInput.addEventListener('input', syncState);
    syncState();

    form.addEventListener('submit', (event) => {
        const value = parseFloat(amountInput.value || '0');
        if (value <= 0 || value > max) {
            event.preventDefault();
            syncState();
            return;
        }

        const message = confirmTemplate.replace(':amount', value.toLocaleString(undefined, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }));

        if (!window.confirm(message)) {
            event.preventDefault();
        }
    });
})();
</script>
@endpush
