@extends('layouts.app')

@section('title', 'Корзина — Продажи')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/sales.css') }}">
@endsection

@section('content')

<div class="inline-sales-display-af5526df">
<a href="{{ route('sales.cars') }}" class="inline-sales-font-size-56cccabf">&larr; К машинам</a>
<div class="inline-sales-font-size-ba1f8d7d">Корзина</div>
<div></div>
</div>

    @if (session('success'))
<div class="inline-sales-padding-bb7c0605">
            {{ session('success') }}
</div>
    @endif

    @if ($errors->any())
<div class="inline-sales-padding-3614b0a9">
            @foreach ($errors->all() as $error)
<div>{{ $error }}</div>
            @endforeach
</div>
    @endif

    @if (empty($items))
<p class="inline-sales-font-size-c3dc65d2">Корзина пуста. Выберите машину и добавьте запчасти.</p>
    @else

        {{-- Отдельные формы удаления — вне формы оформления, чтобы не вкладывать <form> в <form> --}}
        @foreach ($items as $item)
<form id="remove-form-{{ $item['key'] }}" method="POST" action="{{ route('sales.cart.remove', $item['key']) }}" class="inline-sales-display-6b99de8b">
                @csrf
                @method('DELETE')
</form>
        @endforeach

<form method="POST" action="{{ route('sales.checkout') }}" class="inline-sales-display-b25ef247">
            @csrf

<div class="inline-sales-border-048204fb">
<div class="inline-sales-display-365ac360">
<div class="inline-sales-padding-9efd0dd5">Товар</div>
<div class="inline-sales-padding-9efd0dd5">Склад</div>
<div class="inline-sales-padding-9efd0dd5">Себестоимость</div>
<div class="inline-sales-padding-9efd0dd5">Кол-во</div>
<div class="inline-sales-padding-9efd0dd5">Цена за шт</div>
<div class="inline-sales-padding-9efd0dd5">Сумма</div>
<div class="inline-sales-padding-62a83b36"></div>
</div>

                @foreach ($items as $item)
<div class="inline-sales-display-f591ca4f">
<div class="inline-sales-padding-97c954ce">{{ $item['product']->title }}</div>
<div class="inline-sales-padding-97c954ce">{{ $item['warehouse']->title ?? '—' }}</div>
<div class="inline-sales-padding-1cfd030e">{{ number_format($item['product']->cost_price, 0, ',', ' ') }} сум</div>
<div class="inline-sales-padding-97c954ce">{{ $item['quantity'] }}</div>
<div class="inline-sales-padding-62a83b36">
<input type="text" inputmode="numeric"
name="prices[{{ $item['key'] }}]"
value="{{ old('prices.' . $item['key'], number_format($item['price_per_unit'], 0, '', ' ')) }}"
class="number-spaced price-input inline-sales-width-342ec55a"
data-key="{{ $item['key'] }}">
                            @error('prices.' . $item['key'])
<div class="inline-sales-color-e18e1480">{{ $message }}</div>
                            @enderror
</div>
<div id="line-total-{{ $item['key'] }}" class="inline-sales-padding-183a0e26">
                            {{ number_format($item['line_total'], 0, ',', ' ') }} сум
</div>
<div class="inline-sales-padding-e2a739bb">
<button type="submit" form="remove-form-{{ $item['key'] }}" class="inline-sales-padding-771ca9a0">Убрать</button>
</div>
</div>
                @endforeach
</div>

<div class="inline-sales-font-size-fb3b3b0b">
                Итого: <span id="cart-total">{{ number_format($total, 0, ',', ' ') }}</span> сум
</div>

            {{-- Оформление продажи --}}
<div class="inline-sales-border-7dc29e26">
<div class="inline-sales-font-size-9609a091">Оформить продажу</div>

<div class="inline-sales-display-c38b7b92">
<div>
<label class="inline-sales-margin-bottom-761d3add">Статус оплаты</label>
<div class="inline-sales-display-dc08d07e">
<label class="inline-sales-display-287cf5d8">
<input type="radio" name="status" value="оплачено" checked onchange="toggleDebtorFields()" class="inline-sales-width-1df80752">
                                Оплачено
</label>
<label class="inline-sales-display-287cf5d8">
<input type="radio" name="status" value="долг" onchange="toggleDebtorFields()" class="inline-sales-width-1df80752">
                                В долг
</label>
</div>
</div>

<div id="debtor-fields" class="inline-sales-display-21d86eb2">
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
                lineEl.textContent = formatSpaced(lineTotal) + ' сум';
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