@extends('layouts.app')

@section('title', 'Склад — Автозапчасти')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/stock.css') }}">
@endsection

@section('content')

<div class="stock-layout">

    {{-- Левая колонка: Склады + Категории --}}
    <div class="stock-sidebar">

        {{-- Склады --}}
        <div class="sidebar-section-title">Склады</div>

        <div class="stock-sidebar-row">
            @forelse ($warehouses as $warehouse)
                <a href="{{ route('stock', ['warehouse' => $warehouse->id]) }}"
                   class="sidebar-link {{ (string) $selectedWarehouseId === (string) $warehouse->id ? 'active' : '' }}">
                    {{ $warehouse->title }}
                </a>
            @empty
                <div class="sidebar-empty">Складов пока нет</div>
            @endforelse
        </div>

        {{-- Категории (ниже складов) --}}
        <div class="sidebar-section-title sidebar-section-title--categories">Категории</div>

        <div class="stock-sidebar-row">
            <a href="{{ route('stock', ['warehouse' => $selectedWarehouseId]) }}"
               class="sidebar-link {{ !$selectedCategoryId ? 'active' : '' }}">
                Все категории
            </a>

            @foreach ($categories as $category)
                <a href="{{ route('stock', ['warehouse' => $selectedWarehouseId, 'category' => $category->id]) }}"
                   class="sidebar-link {{ (string) $selectedCategoryId === (string) $category->id ? 'active' : '' }}">
                    {{ $category->title }}
                </a>
            @endforeach
        </div>
    </div>

    {{-- Правая колонка: Товары склада --}}
    <div class="stock-content">

        @php
            $currentWarehouse = $warehouses->firstWhere('id', (int) $selectedWarehouseId);
        @endphp

        <div class="stock-content-header">
            <div class="stock-content-title">
                {{ $currentWarehouse->title ?? 'Склад' }} — товары
            </div>
        </div>

        {{-- Поисковик --}}
        <input type="text" id="stock-search-input" class="stock-search-input"
               placeholder="Поиск товаров на складе..."
               autocomplete="off">

        @if ($stockItems->isEmpty())
            <p id="stock-empty-message" class="inline-stock-font-size-c3dc65d2">На этом складе пока нет товаров.</p>
        @else
            <div id="stock-items-container">
                <div class="stock-table">
                    <div class="stock-table-head">Товар</div>
                    <div class="stock-table-head">Кол-во</div>
                    <div class="stock-table-head">Действия</div>

                    @foreach ($stockItems as $item)
                        <div class="stock-row" data-search="{{ Str::lower($item->product->title) }}">
                            <div class="stock-cell stock-cell--product stock-item">
                                <span class="stock-cell-label">Товар</span>
                                <div>
                                    {{ $item->product->title }}
                                    <div class="stock-product-meta">
                                        @if ($item->product->car)
                                            <span class="stock-meta-car">{{ $item->product->car->title }}</span>
                                        @endif
                                        @if ($item->product->position)
                                            <span class="stock-meta-badge">
                                                {{ $item->product->position->title }}
                                            </span>
                                        @endif
                                        @if ($item->product->color)
                                            <span class="stock-meta-badge">
                                                {{ $item->product->color->title }}
                                            </span>
                                        @endif
                                        <span class="stock-meta-category">{{ $item->product->category->title ?? 'Без категории' }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="stock-cell stock-cell--qty stock-item">
                                <span class="stock-cell-label">Кол-во</span>
                                {{ $item->quantity }} шт
                            </div>
                            <div class="stock-cell stock-cell--actions stock-item">
                                <span class="stock-cell-label">Действия</span>
                                <div class="stock-actions">
                                    <button type="button"
                                        class="icon-btn icon-btn--edit"
                                        title="Изменить количество"
                                        aria-label="Изменить количество"
                                        onclick="openEditStockModal(this)"
                                        data-update-url="{{ route('stock.update', $item) }}"
                                        data-title="{{ $item->product->title }}"
                                        data-quantity="{{ $item->quantity }}">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="inline-stock-width-c1cb42e7">
                                            <path d="M12 20h9"></path>
                                            <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                                        </svg>
                                    </button>

                                    <form method="POST" action="{{ route('stock.destroy', $item) }}" class="delete-stock-form inline-stock-margin-11696618" data-title="{{ $item->product->title }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="icon-btn icon-btn--delete" title="Удалить" aria-label="Удалить товар со склада">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="inline-stock-width-c1cb42e7">
                                                <path d="M3 6h18"></path>
                                                <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                                <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
                                                <path d="M10 11v6"></path>
                                                <path d="M14 11v6"></path>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <p id="stock-empty-search-message" class="inline-stock-display-ff95b8c9">Ничего не найдено.</p>
            </div>
        @endif
    </div>

</div>

{{-- Модальное окно для изменения количества --}}
<div id="edit-stock-modal" class="inline-stock-display-2ae070d8">
    <div class="inline-stock-background-6b25482d">
        <div class="inline-stock-display-e646592f">
            <div class="inline-stock-font-size-5a77046c">Изменить количество</div>
            <button type="button" onclick="closeEditStockModal()" aria-label="Закрыть" class="inline-stock-border-a5c9c30a">&times;</button>
        </div>

        <div id="edit-stock-product-title" class="inline-stock-font-size-167c80f1"></div>

        <form id="edit-stock-form" method="POST" action="" class="inline-stock-display-c38b7b92">
            @csrf
            @method('PUT')

            <div>
                <label for="edit-stock-quantity">Количество</label>
                <input type="text" inputmode="numeric" id="edit-stock-quantity" name="quantity" class="number-spaced inline-stock-width-b243cf10" required>
            </div>

            <button type="submit" class="btn-primary">Сохранить</button>
        </form>
    </div>
</div>



<script>
    // Функции для модального окна (глобальные)
    function openEditStockModal(btn) {
        const form = document.getElementById('edit-stock-form');
        form.action = btn.dataset.updateUrl;
        document.getElementById('edit-stock-product-title').textContent = btn.dataset.title;
        document.getElementById('edit-stock-quantity').value = formatSpaced(btn.dataset.quantity);
        document.getElementById('edit-stock-modal').style.display = 'flex';
    }

    function closeEditStockModal() {
        document.getElementById('edit-stock-modal').style.display = 'none';
    }

    function formatSpaced(value) {
        if (!value) return '';
        return String(value).replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }

    document.addEventListener('DOMContentLoaded', function() {
        const modal = document.getElementById('edit-stock-modal');
        if (modal) {
            modal.addEventListener('click', function(e) {
                if (e.target === this) closeEditStockModal();
            });
        }

        document.querySelectorAll('#edit-stock-form .number-spaced').forEach(function(input) {
            input.addEventListener('input', function() {
                const raw = input.value.replace(/\D/g, '');
                input.value = formatSpaced(raw);
            });
        });

        document.getElementById('edit-stock-form').addEventListener('submit', function() {
            const el = document.getElementById('edit-stock-quantity');
            el.value = el.value.replace(/\s/g, '');
        });

        document.querySelectorAll('.delete-stock-form').forEach(function(form) {
            form.addEventListener('submit', function(e) {
                const title = form.dataset.title || 'этот товар';
                if (!confirm('Убрать «' + title + '» с этого склада? Это действие нельзя отменить.')) {
                    e.preventDefault();
                }
            });
        });

        // Живой поиск на складе
        const searchInput = document.getElementById('stock-search-input');
        if (searchInput) {
            const rows = document.querySelectorAll('.stock-row');
            const emptyMessage = document.getElementById('stock-empty-search-message');
            const emptyMainMessage = document.getElementById('stock-empty-message');

            searchInput.addEventListener('input', function() {
                const query = searchInput.value.trim().toLowerCase();
                let visibleCount = 0;

                rows.forEach(function(row) {
                    const searchData = row.dataset.search || '';
                    const isMatch = searchData.includes(query);
                    row.style.display = isMatch ? '' : 'none';
                    if (isMatch) visibleCount++;
                });

                if (emptyMessage) {
                    emptyMessage.style.display = visibleCount === 0 && rows.length > 0 ? 'block' : 'none';
                }

                if (emptyMainMessage) {
                    emptyMainMessage.style.display = rows.length === 0 ? 'block' : 'none';
                }
            });
        }
    });
</script>

@endsection