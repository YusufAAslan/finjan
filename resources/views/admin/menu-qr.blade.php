@extends('layouts.admin')

@section('title', __('qr.page_title'))
@section('page_title', __('qr.page_title'))

@push('styles')
<style>
.menu-qr-poster{
  width:min(100%,420px);margin-inline:auto;background:#0F1E4A;color:#F7F4EB;
  border-radius:1.25rem;padding:1.75rem 1.5rem 1.5rem;text-align:center;
  box-shadow:0 12px 40px rgba(15,30,74,.22);
}
.menu-qr-poster .brand{display:flex;align-items:center;justify-content:center;gap:.45rem;
  font-weight:800;font-size:1.35rem;letter-spacing:.04em;color:#F7F4EB;}
.menu-qr-poster .brand .brand-mark{height:1.45em;margin-inline-end:0;}
.menu-qr-poster .frame{background:#fff;border-radius:1.1rem;padding:1rem;margin:1.25rem 0 1rem;}
.menu-qr-poster .frame svg{display:block;width:100%;height:auto;}
.menu-qr-poster .scan-ar{font-family:'Cairo',sans-serif;font-size:1.25rem;font-weight:800;margin:0;}
.menu-qr-poster .scan-en{font-family:'Inter',sans-serif;font-size:.92rem;font-weight:600;
  letter-spacing:.08em;text-transform:uppercase;opacity:.85;margin:.2rem 0 0;}
.menu-qr-poster .url{color:#C9A84C;font-weight:700;font-size:.95rem;margin:.85rem 0 0;direction:ltr;}
.menu-qr-poster .tag{opacity:.55;font-size:.78rem;margin:.9rem 0 0;}
@media print{
  @page{size:A5 portrait;margin:0;}
  .admin-sidebar,.sidebar-overlay,.admin-topbar,.admin-content .alert,.menu-qr-toolbar{display:none!important;}
  .admin-wrapper{display:block!important;min-height:0;}
  .admin-main,.admin-content{background:#fff!important;padding:0!important;margin:0!important;}
  .menu-qr-poster{width:148mm;min-height:210mm;border-radius:0;box-shadow:none;padding:18mm 16mm;
    display:flex;flex-direction:column;justify-content:center;}
}
</style>
@endpush

@section('content')
<p class="text-muted mb-3 menu-qr-toolbar">{{ __('qr.hint') }}</p>
<div class="d-flex gap-2 flex-wrap mb-4 menu-qr-toolbar">
    <button type="button" class="btn btn-brand rounded-pill px-4" onclick="window.print()">{{ __('qr.print') }}</button>
    <a href="{{ route('admin.menu-qr.download') }}" class="btn btn-gold rounded-pill px-4">{{ __('qr.download') }}</a>
</div>

<article class="menu-qr-poster" lang="ar">
    <div class="brand"><x-brand-mark />{{ trans('Finjan', [], 'ar') }}</div>
    <div class="frame">{!! $svg !!}</div>
    <p class="scan-ar">{{ trans('qr.scan', [], 'ar') }}</p>
    <p class="scan-en" lang="en">{{ trans('qr.scan', [], 'en') }}</p>
    <p class="url">{{ preg_replace('#^https?://#', '', $url) }}</p>
    <p class="tag">{{ trans('hero.tagline', [], 'ar') }} · {{ trans('hero.tagline', [], 'en') }}</p>
</article>
@endsection
