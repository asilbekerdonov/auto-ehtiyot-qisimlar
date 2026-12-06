@extends('layouts.app')

@section('title', $car->title . ' — Продажи')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/sales-parts.css') }}">
@endsection

@section('content')

    @php
        $placeholder = 'https://placehold.co/500x300/e8f0f7/024989?text=Фото+товара';
    @endphp

    <div class="parts-header">
        <a href="{{ route('sales.cars') }}" class="parts-back-link">&larr; Назад к машинам</a>
        <div class="parts-title">{{ $car->title }}</div>
        <a href="{{ route('sales.cart') }}" class="tile parts-cart-btn">Корзина</a>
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

    <div class="parts-layout">

        {{-- Категории --}}
        <div class="parts-categories">
            <div class="parts-categories-title">Категории</div>
            <a href="{{ route('sales.parts', $car) }}" class="parts-cat-link {{ !$selectedCategoryId ? 'active' : '' }}">
                Все категории
            </a>
            @foreach ($categories as $category)
                <a href="{{ route('sales.parts', [$car, 'category' => $category->id]) }}"
                   class="parts-cat-link {{ (string) $selectedCategoryId === (string) $category->id ? 'active' : '' }}">
                    {{ $category->title }}
                </a>
            @endforeach
        </div>

        {{-- Запчасти --}}
        <div class="parts-content">

            <input type="text" id="parts-search-input" class="parts-search-input" placeholder="Поиск запчасти" autocomplete="off">

            @if ($products->isEmpty())
                <p class="inline-sales-parts-font-size-c3dc65d2">Для этой машины пока нет запчастей.</p>
            @else
                <div id="parts-list" class="parts-list">
                    @foreach ($products as $product)
                        <div class="part-card" data-search="{{ Str::lower($product->title) }}">

                            <img src="{{ $product->image ? asset('storage/' . $product->image) : $placeholder }}" alt="{{ $product->title }}">

                            <div>
                                <div class="part-title-row">
                                    <span class="part-title">{{ $product->title }}</span>
                                    @if ($product->position)
                                        <span class="part-position-badge">
                                            {{ $product->position->title }}
                                        </span>
                                    @endif
                                    @if ($product->color)
                                        <span class="part-color-badge">
                                            {{ $product->color->title }}
                                        </span>
                                    @endif
                                </div>
                                <div class="part-category">{{ $product->category->title ?? '—' }}</div>

                                <div class="part-stock">
                                    Наличие:
                                    @forelse ($product->quantities as $q)
                                        @if ($q->quantity > 0)
                                            <span class="part-stock-item">{{ $q->warehouse->title }}: <strong>{{ $q->quantity }} шт</strong></span>
                                        @endif
                                    @empty
                                        нет в наличии
                                    @endforelse
                                </div>

                                <form method="POST" action="{{ route('sales.cart.add') }}" class="add-to-cart-form">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                                    <input type="hidden" name="car_id" value="{{ $car->id }}">

                                    <div>
                                        <label>Склад</label>
                                        <select name="warehouse_id" required>
                                            @foreach ($product->quantities as $q)
                                                @if ($q->quantity > 0)
                                                    <option value="{{ $q->warehouse_id }}">{{ $q->warehouse->title }} ({{ $q->quantity }} шт)</option>
                                                @endif
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <label>Кол-во</label>
                                        <input type="number" name="quantity" value="1" min="1" required class="qty-input">
                                    </div>

                                    <div>
                                        <label>Цена с торгом (за 1 шт)</label>
                                        <input type="text" inputmode="numeric" name="price_per_unit" class="number-spaced price-input"
                                               value="{{ (int) $product->selling_price }}" required>
                                    </div>

                                    <button type="submit" class="btn-primary add-to-cart-btn">Добавить в корзину</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
                <p id="parts-empty-message" class="inline-sales-parts-display-ff95b8c9">Ничего не найдено.</p>
            @endif
        </div>
    </div>

    <script>
        // Живой клиентский поиск по запчастям
        const partsSearchInput = document.getElementById('parts-search-input');
        if (partsSearchInput) {
            const partCards = document.querySelectorAll('.part-card');
            const emptyMessage = document.getElementById('parts-empty-message');

            partsSearchInput.addEventListener('input', function () {
                const query = partsSearchInput.value.trim().toLowerCase();
                let visibleCount = 0;

                partCards.forEach(function (card) {
                    const isMatch = card.dataset.search.includes(query);
                    card.style.display = isMatch ? '' : 'none';
                    if (isMatch) visibleCount++;
                });

                if (emptyMessage) {
                    emptyMessage.style.display = visibleCount === 0 ? 'block' : 'none';
                }
            });
        }

        // Форматирование цены с торгом пробелами
        document.querySelectorAll('.number-spaced').forEach(function (input) {
            input.addEventListener('input', function () {
                const raw = input.value.replace(/\D/g, '');
                input.value = raw.replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
            });
            input.closest('form').addEventListener('submit', function () {
                input.value = input.value.replace(/\s/g, '');
            });
        });
    </script>

@endsection