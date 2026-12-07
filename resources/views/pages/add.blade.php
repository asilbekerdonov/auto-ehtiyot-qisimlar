@extends('layouts.app')

@section('title', 'Добавить — Автозапчасти')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/add.css') }}?v={{ filemtime(public_path('css/pages/add.css')) }}">
@endsection

@section('content')

    @if (session('success'))
        <div class="inline-add-padding-bb7c0605">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="inline-add-padding-3614b0a9">
            <div class="inline-add-font-weight-a618cbf4">Проверьте форму:</div>
            <ul class="inline-add-padding-left-d967c90f">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Активная вкладка: сохраняем её в URL, чтобы после сохранения/ошибки вернуться туда же --}}
    @php
        $activeTab = in_array(request('tab'), ['product', 'category', 'warehouse', 'car', 'color'], true)
            ? request('tab')
            : 'product';
    @endphp

    {{-- Быстрые вкладки --}}
    <div class="add-tabs">
        <button type="button" data-tab="product" class="tile tab-btn add-tab-btn">+ Товар</button>
        <button type="button" data-tab="category" class="tile tab-btn add-tab-btn">+ Категория</button>
        <button type="button" data-tab="warehouse" class="tile tab-btn add-tab-btn">+ Склад</button>
        <button type="button" data-tab="car" class="tile tab-btn add-tab-btn">+ Марка авто</button>
        <button type="button" data-tab="color" class="tile tab-btn add-tab-btn">+ Цвет</button>
    </div>

    {{-- Товар --}}
    <div data-panel="product" class="add-panel">
        <div class="add-panel-title">Добавить товар</div>

        <form id="product-form" method="POST" action="{{ route('products.store') }}" enctype="multipart/form-data" class="add-form">
            @csrf

            <div>
                <label for="image">Фото товара</label>
                <input type="file" id="image" name="image" accept="image/*" class="inline-add-width-c08b5e06">
            </div>

            <div>
                <label for="title">Название</label>
                <input type="text" id="title" name="title" value="{{ old('title') }}" placeholder="Поиск" required>
            </div>

            <div>
                <label for="category_id">Категория</label>
                <select id="category_id" name="category_id" required>
                    @forelse ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->title }}</option>
                    @empty
                        <option value="" disabled selected>Сначала добавьте категорию</option>
                    @endforelse
                </select>
            </div>

            <div>
                <label for="car_id">Марка авто (необязательно)</label>
                <select id="car_id" name="car_id">
                    <option value="">Без привязки</option>
                    @foreach ($cars as $car)
                        <option value="{{ $car->id }}" @selected(old('car_id') == $car->id)>{{ $car->title }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="position_id">Позиция (необязательно)</label>
                <select id="position_id" name="position_id">
                    <option value="">Не указано</option>
                    @foreach ($positions as $position)
                        <option value="{{ $position->id }}" @selected(old('position_id') == $position->id)>{{ $position->title }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="color_id">Цвет (необязательно)</label>
                <select id="color_id" name="color_id">
                    <option value="">Не указано</option>
                    @foreach ($colors as $color)
                        <option value="{{ $color->id }}" @selected(old('color_id') == $color->id)>{{ $color->title }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="cost_price">Себестоимость</label>
                <input type="text" inputmode="numeric" id="cost_price" name="cost_price" value="{{ old('cost_price') }}" class="number-spaced" placeholder="45 000" required>
            </div>

            <div>
                <label for="markup">Нацппенка</label>
                <input type="text" inputmode="numeric" id="markup" name="markup" value="{{ old('markup') }}" class="number-spaced" placeholder="15 000" >
            </div>

            <div>
                <label for="unit_id">Единица измерения</label>
                <select id="unit_id" name="unit_id">
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}" @selected(old('unit_id') == $unit->id)>{{ $unit->title }}</option>
                    @endforeach
                </select>
            </div>

            <hr class="inline-add-border-dd9a1266">

            <div>
                <label for="warehouse_id">Склад</label>
                <select id="warehouse_id" name="warehouse_id" required>
                    @forelse ($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected(old('warehouse_id') == $warehouse->id)>{{ $warehouse->title }}</option>
                    @empty
                        <option value="" disabled selected>Сначала добавьте склад</option>
                    @endforelse
                </select>
            </div>

            <div>
                <label for="quantity">Количество на складе</label>
                <input type="text" inputmode="numeric" id="quantity" name="quantity" value="{{ old('quantity') }}" class="number-spaced" placeholder="10" required>
            </div>

            <button type="submit" class="btn-primary">Сохранить</button>
        </form>
    </div>

    {{-- Категория --}}
    <div data-panel="category" class="add-panel inline-add-display-6b99de8b">
        <div class="add-panel-title">Категории</div>

        <form method="POST" action="{{ route('categories.store') }}" class="inline-add-form">
            @csrf
            <input type="text" name="title" placeholder="Название категории" required>
            <button type="submit" class="btn-primary inline-add-padding-cfc669f7">Добавить</button>
        </form>

        <div>
            @forelse ($categories as $category)
                <div class="list-row">
                    <span>{{ $category->title }}</span>
                    <form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm('Удалить категорию «{{ $category->title }}»?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="list-row-delete-btn">Удалить</button>
                    </form>
                </div>
            @empty
                <p class="inline-add-font-size-87d5f0b1">Категорий пока нет.</p>
            @endforelse
        </div>
    </div>

    {{-- Склад --}}
    <div data-panel="warehouse" class="add-panel inline-add-display-6b99de8b">
        <div class="add-panel-title">Склады</div>

        <form method="POST" action="{{ route('warehouses.store') }}" class="inline-add-form">
            @csrf
            <input type="text" name="title" placeholder="Название склада" required>
            <button type="submit" class="btn-primary inline-add-padding-cfc669f7">Добавить</button>
        </form>

        <div>
            @forelse ($warehouses as $warehouse)
                <div class="list-row">
                    <span>{{ $warehouse->title }}</span>
                    <form method="POST" action="{{ route('warehouses.destroy', $warehouse) }}" onsubmit="return confirm('Удалить склад «{{ $warehouse->title }}»?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="list-row-delete-btn">Удалить</button>
                    </form>
                </div>
            @empty
                <p class="inline-add-font-size-87d5f0b1">Складов пока нет.</p>
            @endforelse
        </div>
    </div>


{{-- Марка авто --}}
<div data-panel="car" class="add-panel inline-add-display-6b99de8b">
    <div class="add-panel-title">Марки авто</div>

    <form method="POST" action="{{ route('cars.store') }}" enctype="multipart/form-data" class="inline-add-display-86880e0d">
        @csrf
        <div>
            <label for="car_image">Фото марки авто</label>
            <input type="file" id="car_image" name="image" accept="image/*" class="inline-add-width-c08b5e06">
        </div>

        <div class="inline-add-display-c79bb030">
            <input type="text" name="title" placeholder="Например, Chevrolet Cobalt" required class="inline-add-flex-effb74fb">
            <button type="submit" class="btn-primary inline-add-padding-cfc669f7">Добавить</button>
        </div>
    </form>

    <div class="cars-grid">
        @forelse ($cars as $car)
            <div class="car-item-card">
                <img src="{{ $car->image ? asset('storage/' . $car->image) : 'https://placehold.co/200x150/e8f0f7/024989?text=Фото+авто' }}"
                     alt="{{ $car->title }}"
                     onerror="this.onerror=null;this.src='https://placehold.co/200x150/e8f0f7/024989?text=Фото+авто';">
                <div class="car-item-body">
                    <span class="car-item-title">{{ $car->title }}</span>
                    <div class="car-item-actions">
                        <button type="button" class="car-item-edit-btn"
                                onclick="openCarEditModal(this)"
                                data-update-url="{{ route('cars.update', $car) }}"
                                data-title="{{ $car->title }}"
                                data-image="{{ $car->image ? asset('storage/' . $car->image) : '' }}">
                            Изменить
                        </button>
                        <form method="POST" action="{{ route('cars.destroy', $car) }}" onsubmit="return confirm('Удалить марку «{{ $car->title }}»?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="car-item-delete-btn">Удалить</button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <p class="inline-add-font-size-6848cec1">Марок пока нет.</p>
        @endforelse
    </div>
</div>

{{-- Цвет --}}
<div data-panel="color" class="add-panel inline-add-display-6b99de8b">
    <div class="add-panel-title">Цвета</div>

    <form method="POST" action="{{ route('colors.store') }}" class="inline-add-form">
        @csrf
        <input type="text" name="title" placeholder="Название цвета" required>
        <button type="submit" class="btn-primary inline-add-padding-cfc669f7">Добавить</button>
    </form>

    <div>
        @forelse ($colors as $color)
            <div class="list-row">
                <span>{{ $color->title }}</span>
                <form method="POST" action="{{ route('colors.destroy', $color) }}" onsubmit="return confirm('Удалить цвет «{{ $color->title }}»? У товаров он будет снят.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="list-row-delete-btn">Удалить</button>
                </form>
            </div>
        @empty
            <p class="inline-add-font-size-87d5f0b1">Цветов пока нет.</p>
        @endforelse
    </div>
</div>

{{-- Модальное окно редактирования марки авто --}}
<div id="car-edit-modal" class="car-edit-modal" role="dialog" aria-modal="true" aria-labelledby="car-edit-heading">
    <div class="car-edit-dialog">
        <div class="car-edit-header">
            <h3 id="car-edit-heading">Изменить марку авто</h3>
            <button type="button" class="car-edit-close" onclick="closeCarEditModal()" aria-label="Закрыть">&times;</button>
        </div>

        <form id="car-edit-form" method="POST" action="" enctype="multipart/form-data" class="car-edit-form">
            @csrf
            @method('PUT')

            <div id="car-edit-current" class="car-edit-current" style="display: none;">
                <label>Текущее фото</label>
                <img id="car-edit-current-image" alt=""
                     onerror="this.closest('#car-edit-current').style.display = 'none';">
            </div>

            <div>
                <label for="car-edit-image">Новое фото (необязательно)</label>
                <input type="file" id="car-edit-image" name="image" accept="image/*" class="inline-add-width-c08b5e06">
            </div>

            <div>
                <label for="car-edit-title-input">Название</label>
                <input type="text" id="car-edit-title-input" name="title" required>
            </div>

            <div class="car-edit-actions">
                <button type="button" class="car-edit-cancel" onclick="closeCarEditModal()">Отмена</button>
                <button type="submit" class="btn-primary car-edit-save">Сохранить</button>
            </div>
        </form>
    </div>
</div>

    <script>
        // --- Переключение вкладок ---
        const buttons = document.querySelectorAll('.tab-btn');
        const panels = document.querySelectorAll('[data-panel]');

        function updateTabUrl(name) {
            const url = new URL(window.location.href);
            if (name === 'product') {
                url.searchParams.delete('tab');
            } else {
                url.searchParams.set('tab', name);
            }
            window.history.replaceState({}, '', url);
        }

        function showPanel(name) {
            panels.forEach(p => p.style.display = p.dataset.panel === name ? 'block' : 'none');
            updateTabUrl(name);
        }

        buttons.forEach(btn => {
            btn.addEventListener('click', () => showPanel(btn.dataset.tab));
        });

        const defaultTab = @json($activeTab);
        showPanel(defaultTab);

        // --- Форматирование чисел пробелами (400000 -> 400 000) ---
        function formatWithSpaces(value) {
            const digits = value.replace(/\D/g, '');
            return digits.replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
        }

        document.querySelectorAll('.number-spaced').forEach(input => {
            input.addEventListener('input', () => {
                const cursorFromEnd = input.value.length - input.selectionStart;
                input.value = formatWithSpaces(input.value);
                const pos = input.value.length - cursorFromEnd;
                input.setSelectionRange(pos, pos);
            });
            input.value = formatWithSpaces(input.value);
        });

        const productForm = document.getElementById('product-form');
        productForm.addEventListener('submit', () => {
            productForm.querySelectorAll('.number-spaced').forEach(input => {
                input.value = input.value.replace(/\s/g, '');
            });
        });

        // --- Модальное окно редактирования марки авто ---
        function openCarEditModal(btn) {
            const modal = document.getElementById('car-edit-modal');
            const form = document.getElementById('car-edit-form');

            form.action = btn.dataset.updateUrl;
            document.getElementById('car-edit-title-input').value = btn.dataset.title || '';
            document.getElementById('car-edit-image').value = '';

            const current = document.getElementById('car-edit-current');
            const currentImage = document.getElementById('car-edit-current-image');
            if (btn.dataset.image) {
                currentImage.src = btn.dataset.image;
                current.style.display = 'block';
            } else {
                currentImage.removeAttribute('src');
                current.style.display = 'none';
            }

            modal.style.display = 'flex';
            document.body.classList.add('car-modal-open');
        }

        function closeCarEditModal() {
            document.getElementById('car-edit-modal').style.display = 'none';
            document.body.classList.remove('car-modal-open');
        }

        const carEditModal = document.getElementById('car-edit-modal');
        if (carEditModal) {
            carEditModal.addEventListener('click', function (e) {
                if (e.target === this) closeCarEditModal();
            });
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeCarEditModal();
        });
    </script>

@endsection