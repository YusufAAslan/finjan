@extends('layouts.admin')

@section('title', __('checkout.title'))
@section('page_title', __('checkout.title'))

@section('content')
@php
    $checkoutProducts = $products->mapWithKeys(fn ($product) => [
        $product->id => [
            'id' => $product->id,
            'name' => $product->name,
            'price' => (float) $product->price,
        ],
    ]);
@endphp
<div class="mb-4">
    <p class="text-muted mb-0">{{ __('checkout.subtitle') }}</p>
</div>

@if(session('completed_sale'))
    @php($sale = session('completed_sale'))
    <div class="alert alert-success checkout-receipt mb-4">
        <div>
            <strong>{{ __('checkout.receipt') }}</strong>
            <span>{{ __('checkout.order_number', ['number' => $sale['order_id']]) }}</span>
        </div>
        <div>
            <span>{{ __('checkout.total') }}: {{ number_format($sale['total'], 2) }} {{ __('SYP') }}</span>
            <span>{{ __('checkout.cash_received') }}: {{ number_format($sale['cash_received'], 2) }} {{ __('SYP') }}</span>
            <span>{{ __('checkout.change') }}: {{ number_format($sale['change_given'], 2) }} {{ __('SYP') }}</span>
            <a href="{{ route('admin.refunds.show', $sale['order_id']) }}" class="btn btn-sm btn-outline-light rounded-pill ms-auto">
                {{ __('refunds.view') }}
            </a>
        </div>
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger mb-4" role="alert">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ route('admin.checkout.store') }}" id="checkoutForm">
    @csrf
    <div id="cartInputs"></div>

    <div class="row g-4 checkout-layout">
        <div class="col-lg-7 order-lg-1 order-2">
            <section class="checkout-panel checkout-products-panel">
                <div class="checkout-panel-header">
                    <h2>{{ __('checkout.products') }}</h2>
                </div>
                <div class="checkout-panel-scroll">
                    <div class="checkout-products">
                        @foreach($products as $product)
                            <article class="checkout-product">
                                <div class="checkout-product-info">
                                    <strong>{{ $product->name }}</strong>
                                    <small>{{ $product->category?->name }}</small>
                                </div>
                                <div class="checkout-product-action">
                                    <span>{{ number_format($product->price, 2) }} {{ __('SYP') }}</span>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-brand checkout-add"
                                            data-id="{{ $product->id }}"
                                            data-name="{{ $product->name }}"
                                            data-price="{{ $product->price }}">
                                        {{ __('checkout.add') }}
                                    </button>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        </div>

        <div class="col-lg-5 order-lg-2 order-1">
            <section class="checkout-panel checkout-cart-panel">
                <div class="checkout-panel-header">
                    <h2>{{ __('checkout.cart') }}</h2>
                </div>
                <div class="checkout-panel-scroll">
                    <div class="checkout-empty" id="checkoutEmpty">{{ __('checkout.empty_cart') }}</div>
                    <div class="table-responsive d-none" id="checkoutCart">
                        <table class="table table-fingan mb-0">
                            <thead><tr>
                                <th>{{ __('checkout.product') }}</th>
                                <th>{{ __('checkout.quantity') }}</th>
                                <th>{{ __('checkout.line_total') }}</th>
                                <th></th>
                            </tr></thead>
                            <tbody id="checkoutCartBody"></tbody>
                        </table>
                    </div>

                    <div class="checkout-fields">
                        <div>
                            <label class="form-label" for="memberScan">{{ __('checkout.scan.label') }}</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="memberScan" inputmode="numeric"
                                       autocomplete="off" placeholder="{{ __('checkout.scan.placeholder') }}">
                                <button type="button" class="btn btn-outline-brand d-none" id="memberScanCamera">
                                    📷 {{ __('checkout.scan.camera') }}
                                </button>
                            </div>
                            <video id="memberScanVideo" class="d-none w-100 mt-2 rounded" playsinline muted></video>
                            <div id="memberScanStatus" class="small mt-1" role="status" aria-live="polite"></div>
                        </div>
                        <div>
                            <label class="form-label" for="customerSearch">{{ __('checkout.customer') }}</label>
                            <input type="hidden" name="customer_id" id="customerId" value="{{ $selectedMember?->id }}">
                            <input type="search" class="form-control" id="customerSearch" list="customerResults"
                                   autocomplete="off" placeholder="{{ __('checkout.walk_in') }}"
                                   value="{{ $selectedMember ? $selectedMember->name.($selectedMember->member_card_number ? " — {$selectedMember->member_card_number}" : '') : '' }}">
                            <datalist id="customerResults"></datalist>
                        </div>
                        <div>
                            <label class="form-label" for="discountAmount">{{ __('checkout.discount') }}</label>
                            <input type="number" min="0" step="0.01" class="form-control"
                                   id="discountAmount" name="discount_amount" value="{{ old('discount_amount', 0) }}">
                        </div>
                        <div>
                            <span class="form-label d-block">{{ __('checkout.payment_method') }}</span>
                            <div class="checkout-payment-method" aria-readonly="true">{{ __('checkout.cash') }}</div>
                        </div>
                        <div>
                            <label class="form-label" for="cashReceived">{{ __('checkout.cash_received') }}</label>
                            <input type="number" min="0.01" step="0.01" class="form-control"
                                   id="cashReceived" name="cash_received" value="{{ old('cash_received') }}" required>
                        </div>
                    </div>
                </div>

                <div class="checkout-panel-footer">
                    <dl class="checkout-totals">
                        <div><dt>{{ __('checkout.subtotal') }}</dt><dd id="checkoutSubtotal">0</dd></div>
                        <div><dt>{{ __('checkout.discount') }}</dt><dd id="checkoutDiscount">0</dd></div>
                        <div class="checkout-total"><dt>{{ __('checkout.total') }}</dt><dd id="checkoutTotal">0</dd></div>
                        <div><dt>{{ __('checkout.change') }}</dt><dd id="checkoutChange">0</dd></div>
                    </dl>

                    <button type="submit" class="btn btn-success w-100 py-3" id="checkoutSubmit"
                            data-processing="{{ __('checkout.processing') }}" disabled>
                        {{ __('checkout.confirm') }}
                    </button>
                </div>
            </section>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
(() => {
    const locale = @json(app()->getLocale());
    const currency = @json(config('business.currency', 'SYP'));
    const money = new Intl.NumberFormat(locale, { style: 'currency', currency, maximumFractionDigits: 2 });
    const cart = new Map();
    const oldItems = @json(old('items', []));
    const products = @json($checkoutProducts);

    const escapeHtml = value => String(value).replace(/[&<>"']/g, character => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    })[character]);

    oldItems.forEach(item => {
        if (products[item.product_id]) {
            cart.set(Number(item.product_id), { ...products[item.product_id], quantity: Number(item.quantity) });
        }
    });

    function render() {
        const rows = [...cart.values()];
        document.getElementById('checkoutEmpty').classList.toggle('d-none', rows.length > 0);
        document.getElementById('checkoutCart').classList.toggle('d-none', rows.length === 0);
        document.getElementById('checkoutSubmit').disabled = rows.length === 0;
        document.getElementById('checkoutCartBody').innerHTML = rows.map(item => `
            <tr>
                <td>${escapeHtml(item.name)}</td>
                <td><input type="number" min="1" max="1000" value="${item.quantity}"
                    class="form-control form-control-sm checkout-quantity" data-id="${item.id}"></td>
                <td class="checkout-line-total">${money.format(item.price * item.quantity)}</td>
                <td><button type="button" class="btn btn-sm btn-outline-danger checkout-remove"
                    data-id="${item.id}" aria-label="{{ __('checkout.remove') }}">×</button></td>
            </tr>`).join('');
        document.getElementById('cartInputs').innerHTML = rows.map((item, index) => `
            <input type="hidden" name="items[${index}][product_id]" value="${item.id}">
            <input type="hidden" name="items[${index}][quantity]" value="${item.quantity}"
                data-quantity-for="${item.id}">`).join('');
        updateTotals();
    }

    function updateTotals() {
        const subtotal = [...cart.values()].reduce((sum, item) => sum + item.price * item.quantity, 0);
        const discount = Math.max(0, Number(document.getElementById('discountAmount').value || 0));
        const total = Math.max(0, subtotal - discount);
        const received = Math.max(0, Number(document.getElementById('cashReceived').value || 0));
        document.getElementById('checkoutSubtotal').textContent = money.format(subtotal);
        document.getElementById('checkoutDiscount').textContent = money.format(discount);
        document.getElementById('checkoutTotal').textContent = money.format(total);
        document.getElementById('checkoutChange').textContent = money.format(Math.max(0, received - total));
        document.getElementById('checkoutSubmit').disabled =
            cart.size === 0 || total <= 0 || received < total;
    }

    document.querySelectorAll('.checkout-add').forEach(button => button.addEventListener('click', () => {
        const id = Number(button.dataset.id);
        const current = cart.get(id);
        cart.set(id, {
            id,
            name: button.dataset.name,
            price: Number(button.dataset.price),
            quantity: current ? current.quantity + 1 : 1,
        });
        render();
    }));

    document.getElementById('checkoutCartBody').addEventListener('input', event => {
        if (!event.target.classList.contains('checkout-quantity')) return;
        const item = cart.get(Number(event.target.dataset.id));
        item.quantity = Math.max(1, Math.min(1000, Number(event.target.value || 1)));
        document.querySelector(`[data-quantity-for="${item.id}"]`).value = item.quantity;
        event.target.closest('tr').querySelector('.checkout-line-total').textContent =
            money.format(item.price * item.quantity);
        updateTotals();
    });
    document.getElementById('checkoutCartBody').addEventListener('click', event => {
        const button = event.target.closest('.checkout-remove');
        if (!button) return;
        cart.delete(Number(button.dataset.id));
        render();
    });
    document.getElementById('discountAmount').addEventListener('input', updateTotals);
    document.getElementById('cashReceived').addEventListener('input', updateTotals);
    document.getElementById('checkoutForm').addEventListener('submit', () => {
        const button = document.getElementById('checkoutSubmit');
        button.disabled = true;
        button.textContent = button.dataset.processing;
    });

    render();

    const scanInput = document.getElementById('memberScan');
    const scanStatus = document.getElementById('memberScanStatus');
    const customerId = document.getElementById('customerId');
    const customerSearch = document.getElementById('customerSearch');
    const customerResults = document.getElementById('customerResults');
    let searchTimer;

    // Typeahead: picking a suggestion stores its id; any other text means a walk-in customer.
    customerSearch.addEventListener('input', () => {
        const term = customerSearch.value.trim();
        const match = [...customerResults.options].find(option => option.value === customerSearch.value);
        customerId.value = match ? match.dataset.id : '';
        clearTimeout(searchTimer);
        if (match || term.length < 2) return;

        searchTimer = setTimeout(async () => {
            const response = await fetch(@json(route('admin.members.search')) + '?q=' + encodeURIComponent(term), {
                headers: { 'Accept': 'application/json' },
            }).catch(() => null);
            const rows = response?.ok ? await response.json().catch(() => []) : [];
            customerResults.replaceChildren(...rows.map(row => {
                const option = new Option('', row.label);
                option.dataset.id = row.id;
                return option;
            }));
        }, 250);
    });

    async function lookupMember(token) {
        scanInput.value = '';
        const response = await fetch(@json(route('admin.checkout.scan')), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify({ token }),
        }).catch(() => null);
        const data = response ? await response.json().catch(() => ({})) : {};

        const selected = !!response?.ok;
        if (selected) {
            customerId.value = String(data.id);
            customerSearch.value = data.name;
        }
        scanStatus.className = `small mt-1 fw-semibold ${selected ? 'text-success' : 'text-danger'}`;
        scanStatus.textContent = selected
            ? @json(__('checkout.scan.selected')).replace(':name', data.name).replace(':points', data.points_balance)
            : (data.message || @json(__('checkout.scan.invalid')));
    }

    // Keyboard-wedge scanners type the code then press Enter; never submit the sale here.
    scanInput.addEventListener('keydown', event => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        if (scanInput.value.trim()) lookupMember(scanInput.value.trim());
    });

    const cameraButton = document.getElementById('memberScanCamera');
    const video = document.getElementById('memberScanVideo');
    if ('BarcodeDetector' in window && navigator.mediaDevices) {
        cameraButton.classList.remove('d-none');
        cameraButton.addEventListener('click', async () => {
            cameraButton.disabled = true;
            let stream;
            const stop = () => {
                stream?.getTracks().forEach(track => track.stop());
                video.classList.add('d-none');
                cameraButton.disabled = false;
            };
            try {
                const detector = new BarcodeDetector({ formats: ['qr_code'] });
                stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                video.srcObject = stream;
                video.classList.remove('d-none');
                await video.play();
                const deadline = Date.now() + 30000;
                const tick = async () => {
                    const [code] = await detector.detect(video).catch(() => []);
                    if (code) {
                        stop();
                        lookupMember(code.rawValue);
                    } else if (Date.now() < deadline) {
                        setTimeout(tick, 250);
                    } else {
                        stop();
                    }
                };
                tick();
            } catch (error) {
                stop();
            }
        });
    }
})();
</script>
@endpush
