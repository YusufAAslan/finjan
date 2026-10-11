@extends('layouts.admin')

@section('title', __('shop.coupons.navigation'))
@section('page_title', __('shop.coupons.navigation'))

@section('content')
<div class="d-flex justify-content-end mb-3">
    <a href="{{ route('admin.coupons.create') }}" class="btn btn-gold rounded-pill px-4">＋ {{ __('shop.coupons.add') }}</a>
</div>

<div class="card border-0 shadow-sm" style="border-radius:1rem;">
    <div class="table-responsive">
        <table class="table table-fingan mb-0 align-middle">
            <thead>
                <tr>
                    <th>{{ __('shop.coupons.fields.code') }}</th>
                    <th>{{ __('shop.coupons.fields.value') }}</th>
                    <th>{{ __('shop.coupons.fields.min_subtotal') }}</th>
                    <th>{{ __('shop.coupons.used') }}</th>
                    <th>{{ __('shop.coupons.fields.expires_at') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($coupons as $coupon)
                    <tr>
                        <td class="fw-bold">{{ $coupon->code }}<div class="small text-muted">{{ $coupon->description }}</div></td>
                        <td>
                            @if($coupon->type === \App\Enums\CouponType::Percent)
                                {{ rtrim(rtrim(number_format($coupon->value, 2), '0'), '.') }}%
                            @else
                                {{ number_format($coupon->value) }} {{ __('SYP') }}
                            @endif
                        </td>
                        <td>{{ number_format($coupon->min_subtotal) }}</td>
                        <td>{{ $coupon->used_count }}{{ $coupon->usage_limit ? ' / '.$coupon->usage_limit : '' }}</td>
                        <td class="small">{{ $coupon->expires_at?->format('d M Y') ?? '—' }}</td>
                        <td>
                            @if($coupon->isCurrentlyValid())
                                <span class="badge bg-success-subtle text-success rounded-pill px-3">{{ __('Active') }}</span>
                            @else
                                <span class="badge bg-danger-subtle text-danger rounded-pill px-3">{{ __('Inactive') }}</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-flex gap-1 justify-content-end">
                                <a href="{{ route('admin.coupons.edit', $coupon) }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">{{ __('Edit') }}</a>
                                <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}">
                                    @csrf @method('DELETE')
                                    <button type="button" data-confirm-delete class="btn btn-sm btn-outline-danger rounded-pill px-3">{{ __('Delete') }}</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-5 text-muted">{{ __('No records found') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($coupons->hasPages())
        <div class="card-footer bg-white border-0 px-4 py-3">{{ $coupons->links() }}</div>
    @endif
</div>
@endsection
