@extends('layouts.admin')

@section('title', __('bot.admin.title'))
@section('page_title', __('bot.admin.title'))

@section('content')
<div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('admin.bot.index') }}" class="d-flex gap-2 flex-wrap">
            <input type="text" name="search" class="form-control" style="max-width:320px;" value="{{ $search }}"
                   placeholder="{{ __('bot.admin.filter') }}">
            <button type="submit" class="btn btn-brand rounded-pill px-4">{{ __('Search') }}</button>
            @if($search !== '')
                <a href="{{ route('admin.bot.index') }}" class="btn btn-outline-secondary rounded-pill px-4">{{ __('Cancel') }}</a>
            @endif
        </form>
    </div>
</div>

{{-- Keywords --}}
<div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
    <div class="card-header bg-white border-0 py-3 px-4" style="border-radius:1rem 1rem 0 0;">
        <h6 class="fw-700 mb-3" style="color:var(--fg-blue);">
            🔑 {{ __('bot.admin.keywords') }}
            <span class="badge ms-2" style="background:rgba(30,58,138,.1);color:var(--fg-blue);font-size:.7rem;">{{ $keywords->total() }}</span>
        </h6>
        <form method="POST" action="{{ route('admin.bot.keywords.store') }}" class="row g-2 align-items-start">
            @csrf
            <div class="col-md-3">
                <select name="intent_id" class="form-select" required aria-label="{{ __('bot.admin.intent') }}">
                    @foreach($intents as $intent)
                        <option value="{{ $intent->id }}" @selected(old('intent_id') == $intent->id)>{{ $intent->key }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <input type="text" name="phrase" maxlength="150" required value="{{ old('phrase') }}"
                       class="form-control @error('phrase') is-invalid @enderror" placeholder="{{ __('bot.admin.phrase') }}">
                @error('phrase')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-2">
                <input type="number" name="weight" min="0.1" max="3" step="0.1" required value="{{ old('weight', 1) }}"
                       class="form-control @error('weight') is-invalid @enderror" aria-label="{{ __('bot.admin.weight') }}" title="{{ __('bot.admin.weight') }}">
            </div>
            <div class="col-md-2">
                <select name="match_type" class="form-select" aria-label="{{ __('bot.admin.match_type') }}">
                    @foreach(\App\Models\BotKeyword::MATCH_TYPES as $type)
                        <option value="{{ $type }}" @selected(old('match_type', 'word') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-1 d-grid">
                <button type="submit" class="btn btn-brand rounded-pill">{{ __('bot.admin.add') }}</button>
            </div>
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-fingan mb-0">
                <thead>
                    <tr>
                        <th>{{ __('bot.admin.phrase') }}</th>
                        <th>{{ __('bot.admin.intent') }}</th>
                        <th>{{ __('bot.admin.weight') }}</th>
                        <th>{{ __('bot.admin.match_type') }}</th>
                        <th>{{ __('bot.admin.language') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($keywords as $keyword)
                        <tr>
                            <td class="fw-600">{{ $keyword->phrase }}</td>
                            <td><code>{{ $keyword->intent->key }}</code></td>
                            <td>{{ $keyword->weight }}</td>
                            <td>{{ $keyword->match_type }}</td>
                            <td class="text-muted">{{ $keyword->language }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.bot.keywords.destroy', $keyword) }}">
                                    @csrf @method('DELETE')
                                    <button type="button" data-confirm-delete class="btn btn-sm btn-outline-danger rounded-pill px-3" style="font-size:.75rem;">
                                        {{ __('bot.admin.delete') }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-5 text-muted">{{ __('bot.admin.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($keywords->hasPages())
        <div class="card-footer bg-white border-0 px-4 py-3" style="border-radius:0 0 1rem 1rem;">{{ $keywords->links() }}</div>
    @endif
</div>

{{-- Product aliases --}}
<div class="card border-0 shadow-sm" style="border-radius:1rem;">
    <div class="card-header bg-white border-0 py-3 px-4" style="border-radius:1rem 1rem 0 0;">
        <h6 class="fw-700 mb-3" style="color:var(--fg-blue);">
            🏷️ {{ __('bot.admin.aliases') }}
            <span class="badge ms-2" style="background:rgba(30,58,138,.1);color:var(--fg-blue);font-size:.7rem;">{{ $aliases->total() }}</span>
        </h6>
        <form method="POST" action="{{ route('admin.bot.aliases.store') }}" class="row g-2 align-items-start">
            @csrf
            <div class="col-md-5">
                <select name="product_id" class="form-select" required aria-label="{{ __('bot.admin.product') }}">
                    @foreach($products as $product)
                        <option value="{{ $product->id }}" @selected(old('product_id') == $product->id)>{{ $product->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <input type="text" name="alias" maxlength="100" required value="{{ old('alias') }}"
                       class="form-control @error('alias') is-invalid @enderror" placeholder="{{ __('bot.admin.alias') }}">
                @error('alias')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-brand rounded-pill">{{ __('bot.admin.add') }}</button>
            </div>
        </form>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-fingan mb-0">
                <thead>
                    <tr>
                        <th>{{ __('bot.admin.alias') }}</th>
                        <th>{{ __('bot.admin.product') }}</th>
                        <th>{{ __('bot.admin.language') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($aliases as $alias)
                        <tr>
                            <td class="fw-600">{{ $alias->alias }}</td>
                            <td>{{ $alias->product->name }}</td>
                            <td class="text-muted">{{ $alias->language }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.bot.aliases.destroy', $alias) }}">
                                    @csrf @method('DELETE')
                                    <button type="button" data-confirm-delete class="btn btn-sm btn-outline-danger rounded-pill px-3" style="font-size:.75rem;">
                                        {{ __('bot.admin.delete') }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center py-5 text-muted">{{ __('bot.admin.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($aliases->hasPages())
        <div class="card-footer bg-white border-0 px-4 py-3" style="border-radius:0 0 1rem 1rem;">{{ $aliases->links() }}</div>
    @endif
</div>
@endsection
