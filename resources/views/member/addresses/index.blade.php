@extends('layouts.member')

@section('title', __('shop.nav.my_addresses'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 fw-bold mb-0" style="color:var(--fg-blue);">📍 {{ __('shop.nav.my_addresses') }}</h1>
    <a href="{{ route('member.addresses.create') }}" class="btn btn-gold rounded-pill px-4">＋ {{ __('shop.addresses.add') }}</a>
</div>

<div class="row g-3">
    @forelse($addresses as $address)
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius:1rem;">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between">
                        <div class="fw-bold">{{ $address->label }}</div>
                        @if($address->is_default)
                            <span class="badge bg-warning text-dark">{{ __('shop.addresses.default') }}</span>
                        @endif
                    </div>
                    <div class="small mt-2">{{ $address->recipient_name }} · {{ $address->phone }}</div>
                    <div class="small text-muted">{{ $address->oneLine() }}</div>
                    @if($address->instructions)
                        <div class="small text-muted fst-italic">{{ $address->instructions }}</div>
                    @endif
                    <div class="d-flex gap-2 mt-3">
                        <a href="{{ route('member.addresses.edit', $address->id) }}"
                           class="btn btn-sm btn-outline-secondary rounded-pill px-3">{{ __('Edit') }}</a>
                        <form method="POST" action="{{ route('member.addresses.destroy', $address->id) }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3"
                                    onclick="return confirm('{{ __('shop.addresses.delete_confirm') }}')">{{ __('Delete') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12 text-center py-5 text-muted">{{ __('shop.addresses.none') }}</div>
    @endforelse
</div>
@endsection
