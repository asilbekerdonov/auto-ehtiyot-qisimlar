@extends('layouts.app')

@section('title', $car->title . ' — Поступление')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/receipts-parts.css') }}">
@endsection

@section('content')

    @php
        $placeholder = 'https://placehold.co/500x300/e8f0f7/024989?text=Фото+товара';
    @endphp

    <div class="receipt-header">
        <a href="{{ route('receipts.cars') }}" class="receipt-back-link">&larr; Назад к машинам</a>
        <div class="receipt-title">{{ $car->title }}</div>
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

    <div class="receipt-layout">

        {{-- Категории --}}
        <div class="receipt-categories">
            <div class="receipt-categories-title">Категории</div>
            <a href="{{ route('receipts.parts', $car) }}" class="receipt-cat-link {{ !$selectedCategoryId ? 'active' : '' }}">
                Все категории
            </a>
            @foreach ($categories as $category)
                <a href="{{ route('receipts.parts', [$car, 'category' => $category->id]) }}"
                   class="receipt-cat-link {{ (string) $selectedCategoryId === (string) $category->id ? 'active' : '' }}">
                    {{ $category->title }}
                </a>
            @endforeach
        </div>

        {{-- Запчасти --}}
        <div class="receipt-content">

            <input type="text" id="parts-search-input" class="parts-search-input" placeholder="Поиск запчасти" autocomplete="off">

            @if ($products->isEmpty())
                <p class="inline-receipts-parts-font-size-c3dc65d2">Для этой машины пока нет запчастей.</p>
            @else
                <div id="parts-list" class="parts-list">
                    @foreach ($products as $product)
                        <div class="part-card" data-search="{{ Str::lower($product->title) }}">

                            <img src="{{ $product->image ? asset('storage/' . $product->image) : $placeholder }}" alt="{{ $product->title }}">

                            <div>
                                <div class="part-title">{{ $product->title }}</div>
                                <div class="part-category">{{ $product->category->title ?? '—' }}</div>

                                <div class="warehouse-rows">
                                    @foreach ($warehouses as $warehouse)
                                        @php
                                            $qtyRow = $product->quantities->firstWhere('warehouse_id', $warehouse->id);
                                            $qtyValue = $qtyRow->quantity ?? 0;
                                        @endphp
                                        <div class="warehouse-row">
                                            <div class="warehouse-name">{{ $warehouse->title }}</div>

                                            <div class="warehouse-right">
                                                <div class="warehouse-qty">{{ $qtyValue }} шт</div>

                                                <div class="warehouse-actions">
                                                    @if ($qtyRow)
                                                        <button type="button"
                                                            class="icon-btn icon-btn--edit"
                                                            title="Изменить количество"
                                                            aria-label="Изменить количество"
                                                            onclick="openEditQtyModal(this)"
                                                            data-update-url="{{ route('stock.update', $qtyRow) }}"
                                                            data-title="{{ $product->title }} — {{ $warehouse->title }}"
                                                            data-quantity="{{ $qtyRow->quantity }}">
                                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="inline-receipts-parts-width-c1cb42e7">
                                                                <path d="M12 20h9"></path>
                                                                <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                                                            </svg>
                                                        </button>
                                                    @endif

                                                    <button type="button"
                                                        class="icon-btn icon-btn--add"
                                                        title="Добавить поступление"
                                                        aria-label="Добавить поступление"
                                                        onclick="openAddQtyModal(this)"
                                                        data-product-id="{{ $product->id }}"
                                                        data-warehouse-id="{{ $warehouse->id }}"
                                                        data-title="{{ $product->title }} — {{ $warehouse->title }}">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="inline-receipts-parts-width-c1cb42e7">
                                                            <path d="M12 5v14"></path>
                                                            <path d="M5 12h14"></path>
                                                        </svg>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <p id="parts-empty-message" class="inline-receipts-parts-display-ff95b8c9">Ничего не найдено.</p>
            @endif
        </div>
    </div>

    {{-- Модалка "Изменить количество" (карандаш) --}}
    <div id="edit-qty-modal" class="inline-receipts-parts-display-2ae070d8">
        <div class="inline-receipts-parts-background-6b25482d">
            <div class="inline-receipts-parts-display-2865149f">
                <div class="inline-receipts-parts-font-size-57df0c8e">Изменить количество</div>
                <button type="button" onclick="closeEditQtyModal()" aria-label="Закрыть" class="inline-receipts-parts-border-6f1c5a6f">&times;</button>
            </div>
            <div id="edit-qty-item-name" class="inline-receipts-parts-font-size-a2b97693"></div>

            <form id="edit-qty-form" method="POST" action="" class="inline-receipts-parts-display-feaa0aa9">
                @csrf
                @method('PUT')
                <div>
                    <label for="edit-qty-value">Новое количество (шт)</label>
                    <input type="text" inputmode="numeric" id="edit-qty-value" name="quantity" class="number-spaced" required>
                </div>
                <button type="submit" class="btn-primary">Сохранить</button>
            </form>
        </div>
    </div>

    {{-- Модалка "Добавить поступление" (плюсик) --}}
    <div id="add-qty-modal" class="inline-receipts-parts-display-2ae070d8">
        <div class="inline-receipts-parts-background-10aab53c">
            <div class="inline-receipts-parts-display-2865149f">
                <div class="inline-receipts-parts-font-size-e41f1610">Добавить поступление</div>
                <button type="button" onclick="closeAddQtyModal()" aria-label="Закрыть" class="inline-receipts-parts-border-33ca593a">&times;</button>
            </div>
            <div id="add-qty-item-name" class="inline-receipts-parts-font-size-a2b97693"></div>

            <form id="add-qty-form" method="POST" action="{{ route('receipts.add') }}" class="inline-receipts-parts-display-feaa0aa9">
                @csrf
                <input type="hidden" id="add-qty-product-id" name="product_id" value="">
                <input type="hidden" id="add-qty-warehouse-id" name="warehouse_id" value="">
                <div>
                    <label for="add-qty-value">Сколько добавить (шт)</label>
                    <input type="text" inputmode="numeric" id="add-qty-value" name="quantity" class="number-spaced" placeholder="10" required>
                </div>
                <button type="submit" class="btn-primary inline-receipts-parts-background-7c48d376">Добавить</button>
            </form>
        </div>
    </div>


    <script>
        function formatSpaced(value) {
            if (!value) return '';
            return String(value).replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
        }

        // --- Модалка "Изменить количество" ---
        function openEditQtyModal(btn) {
            document.getElementById('edit-qty-form').action = btn.dataset.updateUrl;
            document.getElementById('edit-qty-item-name').textContent = btn.dataset.title;
            document.getElementById('edit-qty-value').value = formatSpaced(btn.dataset.quantity);
            document.getElementById('edit-qty-modal').style.display = 'flex';
        }
        function closeEditQtyModal() {
            document.getElementById('edit-qty-modal').style.display = 'none';
        }
        document.getElementById('edit-qty-modal').addEventListener('click', function (e) {
            if (e.target === this) closeEditQtyModal();
        });

        // --- Модалка "Добавить поступление" ---
        function openAddQtyModal(btn) {
            document.getElementById('add-qty-product-id').value = btn.dataset.productId;
            document.getElementById('add-qty-warehouse-id').value = btn.dataset.warehouseId;
            document.getElementById('add-qty-item-name').textContent = btn.dataset.title;
            document.getElementById('add-qty-value').value = '';
            document.getElementById('add-qty-modal').style.display = 'flex';
        }
        function closeAddQtyModal() {
            document.getElementById('add-qty-modal').style.display = 'none';
        }
        document.getElementById('add-qty-modal').addEventListener('click', function (e) {
            if (e.target === this) closeAddQtyModal();
        });

        // Форматирование чисел пробелами + очистка перед отправкой
        document.querySelectorAll('.number-spaced').forEach(function (input) {
            input.addEventListener('input', function () {
                const raw = input.value.replace(/\D/g, '');
                input.value = formatSpaced(raw);
            });
            input.closest('form').addEventListener('submit', function () {
                input.value = input.value.replace(/\s/g, '');
            });
        });

        // --- Живой клиентский поиск по запчастям ---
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
    </script>

@endsection