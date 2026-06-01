@extends('layouts.admin')

@section('title', __('Edit') . ' – ' . $member->name)
@section('page_title', __('Edit') . ' ' . __('Member'))

@section('content')
<div class="row g-4">

    {{-- ── Member info form ── --}}
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
            <div class="card-header bg-white border-0 py-3 px-4">
                <h6 class="fw-700 mb-0" style="color:var(--fg-blue);">👤 {{ __('Profile') }}</h6>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('admin.members.update', $member) }}">
                    @csrf @method('PUT')
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">{{ __('Name') }}</label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                                   value="{{ old('name', $member->name) }}" required>
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Email') }}</label>
                            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                                   value="{{ old('email', $member->email) }}" required>
                            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Phone') }}</label>
                            <input type="text" name="phone"
                                   class="form-control @error('phone') is-invalid @enderror"
                                   dir="ltr"
                                   style="direction:ltr;unicode-bidi:plaintext;text-align:left;"
                                   value="{{ old('phone', $member->phone) }}"
                                   placeholder="+963 9xx xxx xxx">
                            @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active"
                                       id="is_active" value="1" {{ $member->is_active ? 'checked' : '' }}>
                                <label class="form-check-label fw-600" for="is_active">{{ __('Active') }}</label>
                            </div>
                        </div>

                        {{-- ── Role Management — admin only ──────────────────── --}}
                        @can('manage-users')
                        <div class="col-12">
                            <hr class="my-1">
                            <label class="form-label fw-700" style="color:var(--fg-blue);">
                                🛡 {{ __('Role Management') }}
                            </label>
                            <select name="role"
                                    class="form-select @error('role') is-invalid @enderror"
                                    style="max-width:240px;">
                                @foreach($roles as $role)
                                    <option value="{{ $role->name }}"
                                        @selected($member->hasRole($role->name))>
                                        {{ __(ucfirst($role->name)) }}
                                    </option>
                                @endforeach
                            </select>
                            @error('role')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                            <div class="form-text text-muted" style="font-size:.75rem;">
                                {{ __('role.change_hint') }}
                            </div>
                        </div>
                        @endcan
                        <div class="col-12 d-flex gap-2">
                            <button type="submit" class="btn btn-brand rounded-pill px-5">{{ __('Save') }}</button>
                            <a href="{{ route('admin.members.index') }}" class="btn btn-outline-secondary rounded-pill px-4">
                                {{ __('Cancel') }}
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- ── Adjust Points ── --}}
        <div class="card border-0 shadow-sm" style="border-radius:1rem;">
            <div class="card-header bg-white border-0 py-3 px-4">
                <h6 class="fw-700 mb-0" style="color:var(--fg-blue);">⭐ {{ __('Points') }}</h6>
            </div>
            <div class="card-body p-4">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div style="background:rgba(30,58,138,.08);border-radius:.75rem;padding:1rem 1.5rem;">
                        <div style="font-size:2rem;font-weight:800;color:var(--fg-blue);">
                            {{ number_format($member->points_balance) }}
                        </div>
                        <div style="font-size:.75rem;color:#6b7280;">{{ __('Points Balance') }}</div>
                    </div>
                    <div>
                        <p class="text-muted mb-0" style="font-size:.85rem;">
                            {{ __('Points Hint') }}
                        </p>
                    </div>
                </div>

                <input type="hidden" id="currentBalance" value="{{ $member->points_balance }}">
                <form method="POST" action="{{ route('admin.members.points', $member) }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-12">
                            <div class="d-flex gap-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="operation"
                                           id="opAdd" value="add" checked>
                                    <label class="form-check-label fw-600" for="opAdd" style="color:#16a34a;">
                                        ＋ {{ __('Add Points') }}
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="operation"
                                           id="opDeduct" value="deduct">
                                    <label class="form-check-label fw-600" for="opDeduct" style="color:#dc2626;">
                                        − {{ __('Deduct Points') }}
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Points') }}</label>
                            <input type="number" name="points" id="pointsInput"
                                   class="form-control @error('points') is-invalid @enderror"
                                   min="1" value="{{ old('points', 0) }}">
                            @error('points') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Balance After') }}</label>
                            <div class="form-control" style="background:#f8f9ff;font-weight:700;color:var(--fg-blue);">
                                <span id="balancePreview">{{ $member->points_balance }}</span>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('Description') }}
                                <small class="text-muted fw-400">({{ __('optional') }})</small>
                            </label>
                            <input type="text" name="description" class="form-control"
                                   placeholder="{{ __('Reason for adjustment') }}">
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-brand rounded-pill px-5">
                                {{ __('Save') }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ── Points History ── --}}
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm" style="border-radius:1rem;">
            <div class="card-header bg-white border-0 py-3 px-4">
                <h6 class="fw-700 mb-0" style="color:var(--fg-blue);">📋 {{ __('Points History') }}</h6>
            </div>
            <div class="card-body p-0">
                @forelse($history as $entry)
                <div class="px-4 py-3 {{ !$loop->last ? 'border-bottom' : '' }}">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="fw-600" style="font-size:.85rem;">{{ $entry->description ?? __('Transaction') }}</div>
                            <div style="font-size:.73rem;color:#9ca3af;">
                                {{ $entry->created_at->format('d M Y, H:i') }}
                            </div>
                        </div>
                        <div class="text-end">
                            <div class="fw-700 {{ $entry->points > 0 ? 'text-success' : 'text-danger' }}"
                                 style="font-size:.9rem;">
                                {{ $entry->points > 0 ? '+' : '' }}{{ number_format($entry->points) }}
                            </div>
                            <span class="badge badge-points {{ $entry->type }} rounded-pill px-2" style="font-size:.68rem;">
                                {{ __(ucfirst($entry->type)) }}
                            </span>
                        </div>
                    </div>
                </div>
                @empty
                <div class="text-center py-5 text-muted">
                    <div style="font-size:2rem;margin-bottom:.5rem;">⭐</div>
                    {{ __('No records found') }}
                </div>
                @endforelse
            </div>
        </div>
    </div>

</div>
@endsection
