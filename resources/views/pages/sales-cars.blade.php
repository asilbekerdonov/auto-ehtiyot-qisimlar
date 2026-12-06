@extends('layouts.app')

@section('title', 'Выбор машины — Продажи')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/sales-cars.css') }}">
@endsection

@section('content')
<div class="sales-header">
    <div class="sales-header-title">Выберите машину</div>
    <a href="{{ route('sales.cart') }}" class="tile sales-cart-btn">Корзина</a>
</div>

    @if (session('success'))
        <div class="success-message">
            {{ session('success') }}
        </div>
    @endif

<input type="text" id="cars-search-input" class="cars-search-input" placeholder="Поиск машины" autocomplete="off">

    @if ($cars->isEmpty())
        <p class="inline-sales-cars-font-size-c3dc65d2">Машин пока нет.</p>
    @else
        <div id="cars-grid" class="cars-grid">
            @foreach ($cars as $car)
                <a class="car-card" href="{{ route('sales.parts', $car) }}" data-search="{{ Str::lower($car->title) }}">
                    <img src="{{ $car->image ? asset('storage/' . $car->image) : 'https://placehold.co/400x260/e8f0f7/024989?text=Фото+авто' }}"
                        alt="{{ $car->title }}">
                    <div class="car-card-body">
                        <div class="car-card-title">{{ $car->title }}</div>
                    </div>
                </a>
            @endforeach
        </div>
        <p id="cars-empty-message" class="inline-sales-cars-display-ff95b8c9">Ничего не найдено.</p>
    @endif

<script>
// --- Живой поиск по машинам ---
const carsSearchInput = document.getElementById('cars-search-input');
if (carsSearchInput) {
    const carCards = document.querySelectorAll('.car-card');
    const emptyMessage = document.getElementById('cars-empty-message');

    carsSearchInput.addEventListener('input', function () {
        const query = carsSearchInput.value.trim().toLowerCase();
        let visibleCount = 0;

        carCards.forEach(function (card) {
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