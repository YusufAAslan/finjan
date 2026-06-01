@extends('layouts.admin')

@section('title', __('Members'))
@section('page_title', __('Members'))

@section('content')

{{-- Search bar --}}
<div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('admin.members.index') }}" class="d-flex gap-2 flex-wrap">
            <input type="text" name="search" class="form-control" style="max-width:320px;"
                   value="{{ request('search') }}"
                   placeholder="{{ __('search.members_placeholder') }}">
            <button type="submit" class="btn btn-brand rounded-pill px-4">{{ __('Search') }}</button>
            @if(request('search'))
                <a href="{{ route('admin.members.index') }}" class="btn btn-outline-secondary rounded-pill px-4">
                    {{ __('Cancel') }}
                </a>
            @endif
        </form>
    </div>
</div>

{{-- Members table --}}
<div class="card border-0 shadow-sm" style="border-radius:1rem;">
    <div class="card-header bg-white border-0 d-flex align-items-center justify-content-between py-3 px-4"
         style="border-radius:1rem 1rem 0 0;">
        <h6 class="fw-700 mb-0" style="color:var(--fg-blue);">
            👥 {{ __('Members') }}
            <span class="badge ms-2" style="background:rgba(30,58,138,.1);color:var(--fg-blue);font-size:.7rem;">
                {{ $members->total() }}
            </span>
        </h6>
        @can('manage-users')
        <a href="{{ route('admin.members.create') }}" class="btn btn-brand rounded-pill px-4" style="font-size:.82rem;">
            + {{ __('Add Member') }}
        </a>
        @endcan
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
                        <th>{{ __('Points Balance') }}</th>
                        <th>{{ __('Member Card') }}</th>
                        <th>{{ __('Role') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($members as $member)
                    <tr>
                        <td class="text-muted" style="font-size:.8rem;">{{ $loop->iteration + ($members->currentPage() - 1) * $members->perPage() }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div style="width:34px;height:34px;border-radius:50%;
                                            background:var(--fg-blue);color:var(--fg-cream);
                                            display:flex;align-items:center;justify-content:center;
                                            font-size:.82rem;font-weight:700;flex-shrink:0;">
                                    {{ mb_substr($member->name, 0, 1) }}
                                </div>
                                <div>
                                    <div class="fw-600" style="font-size:.88rem;">{{ $member->name }}</div>
                                    <div style="font-size:.73rem;color:#9ca3af;">
                                        {{ $member->created_at->diffForHumans() }}
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="text-muted" style="font-size:.85rem;">{{ $member->email }}</td>
                        <td class="text-muted" style="font-size:.85rem;">{{ $member->phone ?? '—' }}</td>
                        <td>
                            <span style="font-weight:700;color:var(--fg-blue);font-size:.95rem;">
                                {{ number_format($member->points_balance) }}
                            </span>
                        </td>
                        <td>
                            <code style="font-size:.75rem;color:var(--fg-blue);">{{ $member->member_card_number ?? '—' }}</code>
                        </td>
                        {{-- Role badge ─────────────────────────────────────── --}}
                        <td>
                            @php $roleName = $member->getRoleNames()->first(); @endphp
                            @if($roleName === 'admin')
                                <span class="badge rounded-pill px-3"
                                      style="font-size:.72rem;background:#dc2626;color:#fff;">
                                    {{ __(ucfirst($roleName)) }}
                                </span>
                            @elseif($roleName === 'staff')
                                <span class="badge rounded-pill px-3"
                                      style="font-size:.72rem;background:#d97706;color:#fff;">
                                    {{ __(ucfirst($roleName)) }}
                                </span>
                            @elseif($roleName === 'member')
                                <span class="badge rounded-pill px-3"
                                      style="font-size:.72rem;background:var(--fg-blue);color:#fff;">
                                    {{ __(ucfirst($roleName)) }}
                                </span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3"
                                      style="font-size:.72rem;">—</span>
                            @endif
                        </td>
                        <td>
                            @if($member->is_active)
                                <span class="badge bg-success-subtle text-success rounded-pill px-3" style="font-size:.72rem;">{{ __('Active') }}</span>
                            @else
                                <span class="badge bg-danger-subtle text-danger rounded-pill px-3" style="font-size:.72rem;">{{ __('Inactive') }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                @can('manage-members')
                                <a href="{{ route('admin.members.edit', $member) }}"
                                   class="btn btn-sm btn-outline-secondary rounded-pill px-3" style="font-size:.75rem;">
                                    {{ __('Edit') }}
                                </a>
                                @endcan
                                @can('manage-users')
                                <form method="POST" action="{{ route('admin.members.destroy', $member) }}">
                                    @csrf @method('DELETE')
                                    <button type="button" data-confirm-delete
                                            class="btn btn-sm btn-outline-danger rounded-pill px-3" style="font-size:.75rem;">
                                        {{ __('Delete') }}
                                    </button>
                                </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="9" class="text-center py-5 text-muted">{{ __('No records found') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($members->hasPages())
    <div class="card-footer bg-white border-0 px-4 py-3" style="border-radius:0 0 1rem 1rem;">
        {{ $members->links() }}
    </div>
    @endif
</div>

@endsection
