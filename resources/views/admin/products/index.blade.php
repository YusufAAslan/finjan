@extends('layouts.admin')

@section('title', __('Products'))
@section('page_title', __('Products'))

@section('content')

{{-- Filters + Add --}}
<div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('admin.products.index') }}"
              class="d-flex gap-2 flex-wrap align-items-center">
            <input type="text" name="search" class="form-control" style="max-width:260px;"
                   value="{{ request('search') }}"
                   placeholder="{{ app()->getLocale() === 'ar' ? 'بحث بالاسم...' : 'Search by name...' }}">
            <select name="category" class="form-select" style="max-width:200px;">
                <option value="">{{ __('Category') }}</option>
                @foreach($categories as $cat)
                <option value="{{ $cat->id }}" {{ request('category') == $cat->id ? 'selected' : '' }}>
                    {{ $cat->name }}
                </option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-brand rounded-pill px-4">{{ __('Search') }}</button>
            @if(request()->hasAny(['search','category']))
                <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary rounded-pill px-4">
                    {{ __('Cancel') }}
                </a>
            @endif
            <a href="{{ route('admin.products.create') }}" class="btn btn-gold rounded-pill px-4 ms-auto">
                ＋ {{ __('Add') }} {{ __('Products') }}
            </a>
        </form>
    </div>
</div>

{{-- Products Table --}}
<div class="card border-0 shadow-sm" style="border-radius:1rem;">
    <div class="card-header bg-white border-0 d-flex align-items-center justify-content-between py-3 px-4"
         style="border-radius:1rem 1rem 0 0;">
        <h6 class="fw-700 mb-0" style="color:var(--fg-blue);">
            ☕ {{ __('Products') }}
            <span class="badge ms-2" style="background:rgba(30,58,138,.1);color:var(--fg-blue);font-size:.7rem;">
                {{ $products->total() }}
            </span>
        </h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-fingan mb-0">
                <thead>
                    <tr>
                        <th>{{ __('Image') }}</th>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Category') }}</th>
                        <th>{{ __('Price') }}</th>
                        <th>{{ __('shop.products.stock') }}</th>
                        <th>{{ __('Featured') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                    <tr>
                        <td>
                            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy"
                                 style="width:44px;height:44px;object-fit:cover;border-radius:8px;">
                        </td>
                        <td>
                            <div class="fw-600" style="font-size:.88rem;">{{ $product->name_ar }}</div>
                            <div style="font-size:.75rem;color:#9ca3af;">{{ $product->name_en }}</div>
                        </td>
                        <td style="font-size:.85rem;">{{ $product->category->name ?? '—' }}</td>
                        <td>
                            <span class="fw-700" style="color:var(--fg-blue);">{{ number_format($product->price) }}</span>
                            <small class="text-muted">{{ __('SYP') }}</small>
                        </td>
                        <td style="font-size:.85rem;">
                            @if(! $product->tracksStock())
                                <span class="text-muted">∞</span>
                            @elseif($product->stock_quantity < 1)
                                <span class="badge bg-danger-subtle text-danger rounded-pill">{{ __('shop.menu.sold_out') }}</span>
                            @else
                                {{ $product->stock_quantity }}
                            @endif
                        </td>
                        <td>
                            @if($product->is_featured)
                                <span class="badge bg-warning text-dark rounded-pill px-2" style="font-size:.7rem;">{{ __('Featured') }}</span>
                            @else
                                <span class="text-muted" style="font-size:.8rem;">—</span>
                            @endif
                        </td>
                        <td>
                            @if($product->is_active)
                                <span class="badge bg-success-subtle text-success rounded-pill px-3" style="font-size:.72rem;">{{ __('Active') }}</span>
                            @else
                                <span class="badge bg-danger-subtle text-danger rounded-pill px-3" style="font-size:.72rem;">{{ __('Inactive') }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="{{ route('admin.products.edit', $product) }}"
                                   class="btn btn-sm btn-outline-secondary rounded-pill px-3" style="font-size:.75rem;">
                                    {{ __('Edit') }}
                                </a>
                                @if(auth()->user()->isAdmin())
                                <form method="POST" action="{{ route('admin.products.destroy', $product) }}">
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
                    <tr><td colspan="8" class="text-center py-5 text-muted">{{ __('No records found') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($products->hasPages())
    <div class="card-footer bg-white border-0 px-4 py-3" style="border-radius:0 0 1rem 1rem;">
        {{ $products->links() }}
    </div>
    @endif
</div>

@endsection
