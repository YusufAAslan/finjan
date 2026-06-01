@extends('layouts.admin')

@section('title', __('Dashboard'))
@section('page_title', __('Dashboard'))

@section('content')

{{-- ── Stat Cards ─────────────────────────────────────────────────────── --}}
<div class="row g-4 mb-4">
    @php
    $cards = [
        ['icon'=>'👥','label'=>__('Total Members'),  'value'=>$stats['total_members'],  'color'=>'rgba(30,58,138,.1)',  'ic_color'=>'var(--fg-blue)'],
        ['icon'=>'🎁','label'=>__('Active Rewards'),  'value'=>$stats['active_rewards'],  'color'=>'rgba(201,168,76,.12)','ic_color'=>'var(--fg-gold)'],
        ['icon'=>'☕','label'=>__('Total Products'),  'value'=>$stats['total_products'],  'color'=>'rgba(22,163,74,.1)',  'ic_color'=>'#16a34a'],
        ['icon'=>'⭐','label'=>__('Points Issued'),   'value'=>number_format($stats['total_points']),'color'=>'rgba(239,68,68,.08)','ic_color'=>'#dc2626'],
    ];
    @endphp

    @foreach($cards as $card)
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:{{ $card['color'] }};color:{{ $card['ic_color'] }};">
                {{ $card['icon'] }}
            </div>
            <div>
                <div class="stat-value" data-count="{{ is_numeric($card['value']) ? $card['value'] : 0 }}">
                    {{ $card['value'] }}
                </div>
                <div class="stat-label">{{ $card['label'] }}</div>
            </div>
        </div>
    </div>
    @endforeach
</div>

{{-- ── Recent Members ───────────────────────────────────────────────────── --}}
<div class="card border-0 shadow-sm" style="border-radius:1rem;">
    <div class="card-header bg-white border-0 d-flex align-items-center justify-content-between py-3 px-4"
         style="border-radius:1rem 1rem 0 0;">
        <h6 class="fw-700 mb-0" style="color:var(--fg-blue);">
            👥 {{ __('Recent Members') }}
        </h6>
        <a href="{{ route('admin.members.index') }}" class="btn btn-sm btn-brand rounded-pill px-4">
            {{ __('View') }} {{ __('Members') }}
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-fingan mb-0">
                <thead>
                    <tr>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Email') }}</th>
                        <th>{{ __('Points Balance') }}</th>
                        <th>{{ __('Member Card') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recent_members as $member)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div style="width:32px;height:32px;border-radius:50%;
                                            background:var(--fg-blue);color:var(--fg-cream);
                                            display:flex;align-items:center;justify-content:center;
                                            font-size:.8rem;font-weight:700;flex-shrink:0;">
                                    {{ mb_substr($member->name, 0, 1) }}
                                </div>
                                <span class="fw-500">{{ $member->name }}</span>
                            </div>
                        </td>
                        <td class="text-muted" style="font-size:.85rem;">{{ $member->email }}</td>
                        <td>
                            <span style="font-weight:700;color:var(--fg-blue);">
                                {{ number_format($member->points_balance) }}
                            </span>
                            <small class="text-muted">{{ __('points') }}</small>
                        </td>
                        <td>
                            <code style="font-size:.78rem;color:var(--fg-blue);">{{ $member->member_card_number ?? '—' }}</code>
                        </td>
                        <td>
                            @if($member->is_active)
                                <span class="badge bg-success-subtle text-success rounded-pill" style="font-size:.72rem;">{{ __('Active') }}</span>
                            @else
                                <span class="badge bg-danger-subtle text-danger rounded-pill" style="font-size:.72rem;">{{ __('Inactive') }}</span>
                            @endif
                        </td>
                        <td>
                            @can('manage-members')
                            <a href="{{ route('admin.members.edit', $member) }}"
                               class="btn btn-sm btn-outline-secondary rounded-pill px-3" style="font-size:.75rem;">
                                {{ __('Edit') }}
                            </a>
                            @endcan
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="text-center py-4 text-muted">{{ __('No records found') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection
