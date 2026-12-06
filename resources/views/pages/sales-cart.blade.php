@extends('layouts.app')

@section('title', 'Корзина — Продажи')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/sales-cart.css') }}">
@endsection

@section('content')

<div class="cart-header">
    <a href="{{ route('sales.cars') }}" class="cart-back-link">&larr; К машинам</a>
    <div class="cart-title">Корзина</div>
    <div></div>
</div>

    @if (session('success'))
        <div class="alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert-error">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @if (empty($items))
        <p class="inline-sales-cart-font-size-c3dc65d2">Корзина пуста. Выберите машину и добавьте запчасти.</p>
    @else

        {{-- Отдельные формы удаления — вне формы оформления, чтобы не вкладывать <form> в <form> --}}
        @foreach ($items as $item)
            <form id="remove-form-{{ $item['key'] }}" method="POST" action="{{ route('sales.cart.remove', $item['key']) }}" class="inline-sales-cart-display-6b99de8b">
                @csrf
                @method('DELETE')
            </form>
        @endforeach

        <form method="POST" action="{{ route('sales.checkout') }}" class="checkout-form">
            @csrf

            <div class="cart-table">
                <div class="cart-row cart-header-row">
                    <div class="cart-cell">Товар</div>
                    <div class="cart-cell">Склад</div>
                    <div class="cart-cell">Себестоимость</div>
                    <div class="cart-cell">Кол-во</div>
                    <div class="cart-cell">Цена за шт</div>
                    <div class="cart-cell">Сумма</div>
                    <div class="cart-cell"></div>
                </div>

                @foreach ($items as $item)
                    <div class="cart-row cart-body-row">
                        <div class="cart-cell">
                            <span class="cart-cell-label">Товар</span>
                            {{ $item['product']->title }}
                        </div>
                        <div class="cart-cell">
                            <span class="cart-cell-label">Склад</span>
                            {{ $item['warehouse']->title ?? '—' }}
                        </div>
                        <div class="cart-cell cart-cell--muted">
                            <span class="cart-cell-label">Себестоимость</span>
                            {{ number_format($item['product']->cost_price, 0, ',', ' ') }} сум
                        </div>
                        <div class="cart-cell">
                            <span class="cart-cell-label">Кол-во</span>
                            {{ $item['quantity'] }}
                        </div>
                        <div class="cart-cell cart-cell--price">
                            <span class="cart-cell-label">Цена за шт</span>
                            <input type="text" inputmode="numeric"
                                name="prices[{{ $item['key'] }}]"
                                value="{{ old('prices.' . $item['key'], number_format($item['price_per_unit'], 0, '', ' ')) }}"
                                class="number-spaced price-input"
                                data-key="{{ $item['key'] }}">
                            @error('prices.' . $item['key'])
                                <div class="price-error">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="cart-cell cart-cell--total" id="line-total-{{ $item['key'] }}">
                            <span class="cart-cell-label">Сумма</span>
                            {{ number_format($item['line_total'], 0, ',', ' ') }} сум
                        </div>
                        <div class="cart-cell cart-cell--remove">
                            <button type="submit" form="remove-form-{{ $item['key'] }}" class="remove-btn">Убрать</button>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="cart-total-row">
                Итого: <span id="cart-total">{{ number_format($total, 0, ',', ' ') }}</span> сум
            </div>

            {{-- Оформление продажи --}}
            <div class="checkout-box">
                <div class="checkout-box-title">Оформить продажу</div>

                <div class="inline-sales-cart-display-c38b7b92">
                    <div>
                        <label class="inline-sales-cart-margin-bottom-761d3add">Статус оплаты</label>
                        <div class="status-radio-group">
                            <label class="status-radio-label">
                                <input type="radio" name="status" value="оплачено" checked onchange="toggleDebtorFields()">
                                Оплачено
                            </label>
                            <label class="status-radio-label">
                                <input type="radio" name="status" value="долг" onchange="toggleDebtorFields()">
                                В долг
                            </label>
                        </div>
                    </div>

                    <div id="debtor-fields" class="inline-sales-cart-display-6b99de8b">
                        <div>
                            <label for="customer_name">Имя клиента</label>
                            <input type="text" id="customer_name" name="customer_name" placeholder="Например, Бен">
                        </div>
                        <div>
                            <label for="customer_phone">Телефон</label>
                            <input type="text" id="customer_phone" name="customer_phone" placeholder="+998 90 123 45 67">
                        </div>
                    </div>

                    <button type="submit" class="btn-primary">Оформить продажу</button>
                </div>
            </div>
        </form>
    @endif

<script>
    function toggleDebtorFields() {
        const isDebt = document.querySelector('input[name="status"]:checked').value === 'долг';
        const fields = document.getElementById('debtor-fields');
        fields.style.display = isDebt ? 'grid' : 'none';
        document.getElementById('customer_name').required = isDebt;
    }
    toggleDebtorFields();

    function formatSpaced(value) {
        if (!value) return '0';
        return String(value).replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }

    const cartQuantities = {
        @foreach ($items as $item)
            '{{ $item['key'] }}': {{ $item['quantity'] }},
        @endforeach
    };

    function recalcCartTotal() {
        let total = 0;

        document.querySelectorAll('.price-input').forEach(function (input) {
            const key = input.dataset.key;
            const price = parseInt(input.value.replace(/\s/g, ''), 10) || 0;
            const qty = cartQuantities[key] || 0;
            const lineTotal = price * qty;
            total += lineTotal;

            const lineEl = document.getElementById('line-total-' + key);
            if (lineEl) {
                const labelEl = lineEl.querySelector('.cart-cell-label');
                lineEl.textContent = '';
                if (labelEl) lineEl.appendChild(labelEl);
                lineEl.append(formatSpaced(lineTotal) + ' сум');
            }
        });

        const totalEl = document.getElementById('cart-total');
        if (totalEl) {
            totalEl.textContent = formatSpaced(total);
        }
    }

    // Форматирование цены пробелами при вводе + пересчёт суммы на лету (без запросов к серверу)
    document.querySelectorAll('.price-input').forEach(function (input) {
        input.addEventListener('input', function () {
            const raw = input.value.replace(/\D/g, '');
            input.value = formatSpaced(raw);
            recalcCartTotal();
        });
    });
</script>

@endsection