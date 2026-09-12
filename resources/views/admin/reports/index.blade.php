@extends('layouts.admin')

@section('title', __('reports.title'))
@section('page_title', __('reports.title'))

@section('content')
@php
    $today = now(config('app.timezone'))->toImmutable();
    $ranges = [
        'today' => [$today, $today],
        'yesterday' => [$today->subDay(), $today->subDay()],
        'last_7_days' => [$today->subDays(6), $today],
        'this_month' => [$today->startOfMonth(), $today],
        'last_month' => [$today->subMonthNoOverflow()->startOfMonth(), $today->subMonthNoOverflow()->endOfMonth()],
    ];
    $reportLabels = [
        'gross_sales' => __('reports.summary.gross_sales'),
        'net_sales' => __('reports.summary.net_sales'),
        'total_orders' => __('reports.summary.total_orders'),
        'average_order_value' => __('reports.summary.average_order'),
        'discounts' => __('reports.summary.discounts'),
        'refunds' => __('reports.summary.refunds'),
        'total' => __('reports.order_statistics.total'),
        'completed' => __('reports.order_statistics.completed'),
        'cancelled' => __('reports.order_statistics.cancelled'),
        'refunded' => __('reports.order_statistics.refunded'),
        'pending' => __('reports.order_statistics.pending'),
        'generating' => __('reports.export.generating'),
        'export' => __('reports.export.button'),
        'empty' => __('reports.common.empty'),
    ];
@endphp

<section class="reports-dashboard"
         id="reportsDashboard"
         data-endpoint="{{ route('admin.reports.data') }}"
         data-locale="{{ app()->getLocale() }}"
         data-currency="{{ config('business.currency', 'SYP') }}">
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
        <div>
            <p class="text-muted mb-0">{{ __('reports.subtitle') }}</p>
        </div>
        <button type="button" class="btn btn-outline-brand reports-refresh" id="reportRefresh">
            <span aria-hidden="true">↻</span> {{ __('reports.common.refresh') }}
        </button>
    </div>

    <div class="report-filter-card mb-4">
        <div class="report-quick-filters mb-3" aria-label="{{ __('reports.filters.custom') }}">
            @foreach($ranges as $key => [$rangeStart, $rangeEnd])
                <button type="button"
                        class="btn btn-sm btn-light report-range-button"
                        data-start="{{ $rangeStart->toDateString() }}"
                        data-end="{{ $rangeEnd->toDateString() }}">
                    {{ __("reports.filters.$key") }}
                </button>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.reports.index') }}" class="row g-3 align-items-end" id="reportFilters">
            <input type="hidden" name="report" id="filterReport" value="{{ $report }}">
            <div class="col-sm-6 col-lg-3">
                <label class="form-label" for="startDate">{{ __('reports.filters.start_date') }}</label>
                <input type="date" class="form-control @error('start_date') is-invalid @enderror"
                       id="startDate" name="start_date" value="{{ old('start_date', $startDate) }}" required>
                @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-6 col-lg-3">
                <label class="form-label" for="endDate">{{ __('reports.filters.end_date') }}</label>
                <input type="date" class="form-control @error('end_date') is-invalid @enderror"
                       id="endDate" name="end_date" value="{{ old('end_date', $endDate) }}" required>
                @error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-6 col-lg-2">
                <label class="form-label" for="productSort">{{ __('reports.filters.product_sort') }}</label>
                <select class="form-select report-select" id="productSort" name="product_sort">
                    <option value="revenue" @selected($productSort === 'revenue')>{{ __('reports.filters.by_revenue') }}</option>
                    <option value="quantity" @selected($productSort === 'quantity')>{{ __('reports.filters.by_quantity') }}</option>
                </select>
            </div>
            <div class="col-sm-6 col-lg-2">
                <button type="submit" class="btn btn-brand w-100">{{ __('reports.filters.apply') }}</button>
            </div>
        </form>

        <form action="{{ route('admin.reports.export') }}" method="GET"
              class="row g-2 align-items-end mt-2" id="reportExport">
            <input type="hidden" name="start_date" value="{{ $startDate }}">
            <input type="hidden" name="end_date" value="{{ $endDate }}">
            <input type="hidden" name="product_sort" value="{{ $productSort }}">
            <div class="col-sm-6 col-lg-3">
                <label class="form-label" for="exportReport">{{ __('reports.export.report') }}</label>
                <select class="form-select report-select" id="exportReport" name="report">
                    @foreach(['employee', 'products', 'categories', 'payment_methods', 'summary'] as $reportType)
                        <option value="{{ $reportType }}" @selected($report === $reportType)>{{ __("reports.export.$reportType") }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-lg-3">
                <button type="submit" class="btn btn-success w-100" id="exportButton">
                    <span aria-hidden="true">↧</span>
                    <span class="export-label">{{ __('reports.export.button') }}</span>
                </button>
            </div>
            <div class="col-12">
                <div class="text-danger small d-none" id="exportError" role="alert">{{ __('reports.common.error') }}</div>
            </div>
        </form>
    </div>

    <div class="report-state report-loading" id="reportLoading" role="status">
        <div class="spinner-border text-primary" aria-hidden="true"></div>
        <span>{{ __('reports.common.loading') }}</span>
    </div>
    <div class="report-state report-error d-none" id="reportError" role="alert">
        <span>{{ __('reports.common.error') }}</span>
        <button type="button" class="btn btn-sm btn-outline-danger" id="reportRetry">{{ __('reports.common.retry') }}</button>
    </div>
    <div class="report-state report-empty d-none" id="reportEmpty">
        <span aria-hidden="true">☕</span>
        <strong>{{ __('reports.common.empty') }}</strong>
    </div>

    <div id="reportContent" class="d-none">
        <div class="row g-3 mb-4" id="summaryCards"></div>

        <div class="row g-4 mb-4">
            <div class="col-xl-8">
                <div class="report-panel h-100">
                    <div class="report-panel-header">
                        <h2>{{ __('reports.sales_over_time.title') }}</h2>
                    </div>
                    <div class="report-chart-wrap">
                        <canvas id="salesChart" role="img" aria-label="{{ __('reports.sales_over_time.title') }}"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="report-panel h-100">
                    <div class="report-panel-header">
                        <h2>{{ __('reports.order_statistics.title') }}</h2>
                    </div>
                    <div class="order-stats" id="orderStatistics"></div>
                </div>
            </div>
        </div>

        <div class="report-panel mb-4">
            <div class="report-panel-header">
                <h2>{{ __('reports.employee_sales.title') }}</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-fingan report-table mb-0">
                    <thead><tr>
                        <th>{{ __('reports.employee_sales.employee') }}</th>
                        <th>{{ __('reports.employee_sales.orders') }}</th>
                        <th>{{ __('reports.employee_sales.gross_sales') }}</th>
                        <th>{{ __('reports.employee_sales.discounts') }}</th>
                        <th>{{ __('reports.employee_sales.refunds') }}</th>
                        <th>{{ __('reports.employee_sales.net_sales') }}</th>
                        <th>{{ __('reports.employee_sales.average_order') }}</th>
                    </tr></thead>
                    <tbody id="employeeSalesBody"></tbody>
                </table>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-xl-7">
                <div class="report-panel h-100">
                    <div class="report-panel-header">
                        <h2>{{ __('reports.top_products.title') }}</h2>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-fingan report-table mb-0">
                            <thead><tr>
                                <th>{{ __('reports.top_products.product') }}</th>
                                <th>{{ __('reports.top_products.quantity') }}</th>
                                <th>{{ __('reports.top_products.revenue') }}</th>
                                <th>{{ __('reports.common.percentage') }}</th>
                            </tr></thead>
                            <tbody id="topProductsBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-xl-5">
                <div class="report-panel h-100">
                    <div class="report-panel-header">
                        <h2>{{ __('reports.sales_by_category.title') }}</h2>
                    </div>
                    <div class="breakdown-list" id="categoryBreakdown"></div>
                </div>
            </div>
        </div>

        <div class="report-panel mb-4">
            <div class="report-panel-header">
                <h2>{{ __('reports.payment_methods.title') }}</h2>
            </div>
            <div class="row g-3 p-3" id="paymentMethods"></div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(() => {
    const root = document.getElementById('reportsDashboard');
    const locale = root.dataset.locale;
    const currency = root.dataset.currency;
    const money = new Intl.NumberFormat(locale, { style: 'currency', currency, maximumFractionDigits: 2 });
    const number = new Intl.NumberFormat(locale);
    const percent = new Intl.NumberFormat(locale, { style: 'percent', maximumFractionDigits: 1 });
    const labels = @json($reportLabels);
    let chartData = [];

    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    })[char]);

    const query = () => new URLSearchParams({
        start_date: document.getElementById('startDate').value,
        end_date: document.getElementById('endDate').value,
        product_sort: document.getElementById('productSort').value,
        report: document.getElementById('exportReport').value,
    });

    async function loadReport() {
        if (!document.getElementById('reportFilters').checkValidity()) {
            document.getElementById('reportFilters').reportValidity();
            return;
        }
        document.getElementById('reportLoading').classList.remove('d-none');
        document.getElementById('reportError').classList.add('d-none');
        document.getElementById('reportEmpty').classList.add('d-none');
        document.getElementById('reportContent').classList.add('d-none');

        try {
            const response = await fetch(`${root.dataset.endpoint}?${query()}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) throw new Error('report');
            const { data } = await response.json();
            render(data);
        } catch {
            document.getElementById('reportError').classList.remove('d-none');
        } finally {
            document.getElementById('reportLoading').classList.add('d-none');
        }
    }

    function render(data) {
        if (data.summary.total_orders === 0) {
            document.getElementById('reportEmpty').classList.remove('d-none');
            return;
        }

        const metrics = ['gross_sales', 'net_sales', 'total_orders', 'average_order_value', 'discounts', 'refunds'];
        document.getElementById('summaryCards').innerHTML = metrics.map((key, index) => `
            <div class="col-sm-6 col-xl-4">
                <article class="report-metric report-metric-${index + 1}">
                    <span>${escapeHtml(labels[key])}</span>
                    <strong>${key === 'total_orders' ? number.format(data.summary[key]) : money.format(data.summary[key])}</strong>
                </article>
            </div>`).join('');

        document.getElementById('employeeSalesBody').innerHTML = data.employee_sales.length
            ? data.employee_sales.map(row => `<tr>
                <td class="fw-semibold">${escapeHtml(row.employee_name)}</td>
                <td>${number.format(row.orders)}</td>
                <td>${money.format(row.gross_sales)}</td>
                <td>${money.format(row.discounts)}</td>
                <td>${money.format(row.refunds)}</td>
                <td class="report-net">${money.format(row.net_sales)}</td>
                <td>${money.format(row.average_order_value)}</td>
            </tr>`).join('')
            : `<tr><td colspan="7" class="text-center text-muted py-4">${escapeHtml(labels.empty)}</td></tr>`;

        document.getElementById('topProductsBody').innerHTML = data.top_products.length
            ? data.top_products.map(row => `<tr>
                <td class="fw-semibold">${escapeHtml(row.product_name)}</td>
                <td>${number.format(row.quantity)}</td>
                <td>${money.format(row.revenue)}</td>
                <td>${percent.format(row.percentage / 100)}</td>
            </tr>`).join('')
            : `<tr><td colspan="4" class="text-center text-muted py-4">${escapeHtml(labels.empty)}</td></tr>`;

        document.getElementById('categoryBreakdown').innerHTML = data.sales_by_category.length
            ? data.sales_by_category.map(row => `<div class="breakdown-item">
                <div class="d-flex justify-content-between gap-3">
                    <strong>${escapeHtml(row.category_name)}</strong>
                    <span>${money.format(row.revenue)}</span>
                </div>
                <div class="progress" role="progressbar" aria-valuenow="${row.percentage}" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar" style="width:${Math.min(row.percentage, 100)}%"></div>
                </div>
                <small>${number.format(row.quantity)} · ${percent.format(row.percentage / 100)}</small>
            </div>`).join('')
            : `<div class="text-center text-muted py-4">${escapeHtml(labels.empty)}</div>`;

        document.getElementById('paymentMethods').innerHTML = data.payment_methods.length
            ? data.payment_methods.map(row => `<div class="col-md-6">
                <article class="payment-method-card">
                    <span>${escapeHtml(row.label)}</span>
                    <strong>${money.format(row.amount)}</strong>
                    <small>${number.format(row.transactions)} · ${percent.format(row.percentage / 100)}</small>
                </article>
            </div>`).join('')
            : `<div class="col-12 text-center text-muted py-4">${escapeHtml(labels.empty)}</div>`;

        const stats = ['total', 'completed', 'pending', 'cancelled', 'refunded'];
        document.getElementById('orderStatistics').innerHTML = stats.map(key => `
            <div><span>${escapeHtml(labels[key])}</span><strong>${number.format(data.order_statistics[key])}</strong></div>
        `).join('');

        chartData = data.sales_over_time;
        document.getElementById('reportContent').classList.remove('d-none');
        requestAnimationFrame(drawChart);
    }

    function drawChart() {
        const canvas = document.getElementById('salesChart');
        const rect = canvas.parentElement.getBoundingClientRect();
        const ratio = window.devicePixelRatio || 1;
        canvas.width = Math.max(rect.width, 320) * ratio;
        canvas.height = 300 * ratio;
        canvas.style.width = `${Math.max(rect.width, 320)}px`;
        canvas.style.height = '300px';
        const ctx = canvas.getContext('2d');
        ctx.scale(ratio, ratio);
        const width = canvas.width / ratio;
        const height = 300;
        const pad = { top: 20, right: 20, bottom: 48, left: 64 };
        ctx.clearRect(0, 0, width, height);
        if (!chartData.length) return;

        const max = Math.max(...chartData.map(point => point.sales), 1);
        const plotWidth = width - pad.left - pad.right;
        const plotHeight = height - pad.top - pad.bottom;
        ctx.font = '12px Cairo, sans-serif';
        ctx.strokeStyle = '#dce2ef';
        ctx.fillStyle = '#6b7280';
        ctx.textAlign = 'right';
        for (let i = 0; i <= 4; i++) {
            const y = pad.top + plotHeight * i / 4;
            ctx.beginPath(); ctx.moveTo(pad.left, y); ctx.lineTo(width - pad.right, y); ctx.stroke();
            ctx.fillText(number.format(max * (4 - i) / 4), pad.left - 8, y + 4);
        }

        const x = index => pad.left + (chartData.length === 1 ? plotWidth / 2 : plotWidth * index / (chartData.length - 1));
        const y = value => pad.top + plotHeight - (value / max * plotHeight);
        const gradient = ctx.createLinearGradient(0, pad.top, 0, height - pad.bottom);
        gradient.addColorStop(0, 'rgba(30,58,138,.28)');
        gradient.addColorStop(1, 'rgba(30,58,138,.02)');
        ctx.beginPath();
        chartData.forEach((point, index) => index ? ctx.lineTo(x(index), y(point.sales)) : ctx.moveTo(x(index), y(point.sales)));
        ctx.lineTo(x(chartData.length - 1), height - pad.bottom);
        ctx.lineTo(x(0), height - pad.bottom);
        ctx.closePath(); ctx.fillStyle = gradient; ctx.fill();
        ctx.beginPath();
        chartData.forEach((point, index) => index ? ctx.lineTo(x(index), y(point.sales)) : ctx.moveTo(x(index), y(point.sales)));
        ctx.strokeStyle = '#1E3A8A'; ctx.lineWidth = 3; ctx.stroke();

        const labelStep = Math.max(1, Math.ceil(chartData.length / 7));
        ctx.fillStyle = '#6b7280'; ctx.textAlign = 'center';
        chartData.forEach((point, index) => {
            if (index % labelStep === 0 || index === chartData.length - 1) {
                ctx.fillText(point.period, x(index), height - 22);
            }
        });
    }

    document.querySelectorAll('.report-range-button').forEach(button => button.addEventListener('click', () => {
        document.getElementById('startDate').value = button.dataset.start;
        document.getElementById('endDate').value = button.dataset.end;
        syncDateBounds();
        history.replaceState(null, '', `${window.location.pathname}?${query()}`);
        loadReport();
    }));
    function syncDateBounds() {
        document.getElementById('startDate').max = document.getElementById('endDate').value;
        document.getElementById('endDate').min = document.getElementById('startDate').value;
    }
    document.getElementById('startDate').addEventListener('change', syncDateBounds);
    document.getElementById('endDate').addEventListener('change', syncDateBounds);
    document.getElementById('exportReport').addEventListener('change', () => {
        document.getElementById('filterReport').value = document.getElementById('exportReport').value;
        history.replaceState(null, '', `${window.location.pathname}?${query()}`);
    });
    document.getElementById('reportRefresh').addEventListener('click', loadReport);
    document.getElementById('reportRetry').addEventListener('click', loadReport);
    window.addEventListener('resize', () => chartData.length && drawChart());

    document.getElementById('reportExport').addEventListener('submit', async event => {
        event.preventDefault();
        const form = event.currentTarget;
        form.elements.start_date.value = document.getElementById('startDate').value;
        form.elements.end_date.value = document.getElementById('endDate').value;
        form.elements.product_sort.value = document.getElementById('productSort').value;
        form.elements.report.value = document.getElementById('exportReport').value;
        document.getElementById('filterReport').value = form.elements.report.value;
        const button = document.getElementById('exportButton');
        const label = button.querySelector('.export-label');
        const error = document.getElementById('exportError');
        button.disabled = true; label.textContent = labels.generating; error.classList.add('d-none');
        try {
            const response = await fetch(`${form.action}?${query()}`, {
                headers: { 'Accept': 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' },
            });
            if (!response.ok) throw new Error('export');
            const blob = await response.blob();
            const disposition = response.headers.get('Content-Disposition') || '';
            const match = disposition.match(/filename="?([^";]+)"?/);
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = match ? match[1] : 'sales-report.xlsx';
            link.click();
            URL.revokeObjectURL(link.href);
        } catch {
            error.classList.remove('d-none');
        } finally {
            button.disabled = false; label.textContent = labels.export;
        }
    });

    syncDateBounds();
    loadReport();
})();
</script>
@endpush
