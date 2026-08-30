@extends('layouts.admin')

@section('title', __('staff.title'))
@section('page_title', __('staff.title'))

@section('content')
<div class="mb-4">
    <p class="text-muted mb-0">{{ __('staff.subtitle') }}</p>
</div>

<div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('admin.staff.index') }}" class="d-flex gap-2 flex-wrap">
            <input type="text" name="search" class="form-control" style="max-width:320px;"
                   value="{{ $search }}"
                   placeholder="{{ __('staff.search_placeholder') }}">
            <button type="submit" class="btn btn-brand rounded-pill px-4">{{ __('Search') }}</button>
            @if($search !== '')
                <a href="{{ route('admin.staff.index') }}" class="btn btn-outline-secondary rounded-pill px-4">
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
            🧑‍💼 {{ __('staff.title') }}
            <span class="badge ms-2" style="background:rgba(30,58,138,.1);color:var(--fg-blue);font-size:.7rem;">
                {{ $staffMembers->total() }}
            </span>
        </h6>
        <a href="{{ route('admin.staff.create') }}" class="btn btn-brand btn-sm rounded-pill px-4">
            + {{ __('staff.add') }}
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-fingan mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Email') }}</th>
                        <th>{{ __('Phone') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($staffMembers as $staff)
                        <tr>
                            <td class="text-muted" style="font-size:.8rem;">
                                {{ $loop->iteration + ($staffMembers->currentPage() - 1) * $staffMembers->perPage() }}
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div style="width:34px;height:34px;border-radius:50%;
                                                background:var(--fg-gold);color:var(--fg-dark);
                                                display:flex;align-items:center;justify-content:center;
                                                font-size:.82rem;font-weight:700;flex-shrink:0;">
                                        {{ mb_substr($staff->name, 0, 1) }}
                                    </div>
                                    <div>
                                        <div class="fw-600" style="font-size:.88rem;">{{ $staff->name }}</div>
                                        <div style="font-size:.73rem;color:#9ca3af;">
                                            {{ $staff->created_at->diffForHumans() }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-muted" style="font-size:.85rem;">{{ $staff->email }}</td>
                            <td class="text-muted" style="font-size:.85rem;">{{ $staff->phone ?? '—' }}</td>
                            <td>
                                @if($staff->is_active)
                                    <span class="badge bg-success-subtle text-success rounded-pill px-3" style="font-size:.72rem;">
                                        {{ __('Active') }}
                                    </span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger rounded-pill px-3" style="font-size:.72rem;">
                                        {{ __('Inactive') }}
                                    </span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="{{ route('admin.staff.edit', $staff) }}"
                                       class="btn btn-sm btn-outline-secondary rounded-pill px-3" style="font-size:.75rem;">
                                        {{ __('Edit') }}
                                    </a>
                                    <form method="POST" action="{{ route('admin.staff.destroy', $staff) }}">
                                        @csrf @method('DELETE')
                                        <button type="button" data-confirm-delete
                                                class="btn btn-sm btn-outline-danger rounded-pill px-3" style="font-size:.75rem;">
                                            {{ __('Delete') }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">{{ __('No records found') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($staffMembers->hasPages())
        <div class="card-footer bg-white border-0 px-4 py-3" style="border-radius:0 0 1rem 1rem;">
            {{ $staffMembers->links() }}
        </div>
    @endif
</div>
@endsection
