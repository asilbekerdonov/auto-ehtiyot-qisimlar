@extends('layouts.app')

@section('title', 'Аналитика — Автозапчасти')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/analytics.css') }}">
@endsection

@section('content')
<div class="analytics-layout">
    {{-- ===== ЛЕВАЯ КОЛОНКА ===== --}}
    <div class="analytics-left">
        <div class="analytics-date-header">
            {{ $selectedDate->format('d.m.Y') }}
            @if ($selectedDate->isToday())
                <span class="today-badge">(сегодня)</span>
            @endif
        </div>

        {{-- Продано --}}
        <div class="analytics-block analytics-block--sales">
            <div class="analytics-block-title analytics-block-title--sales">Продано</div>

            @forelse ($paidItems as $item)
                <div class="analytics-item">
                    <div>
                        <div class="analytics-item-title">{{ $item->product->title ?? 'Товар удалён' }}</div>
                        @if ($item->product && $item->product->car)
                            <div class="analytics-item-sub">{{ $item->product->car->title }}</div>
                        @endif
                    </div>
                    <div class="analytics-item-price">
                        <div>{{ $item->quantity }} × {{ number_format($item->price_per_unit, 0, ',', ' ') }}</div>
                        <div class="analytics-item-total analytics-item-total--sales">{{ number_format($item->quantity * $item->price_per_unit, 0, ',', ' ') }} сум</div>
                    </div>
                </div>
            @empty
                <p class="analytics-empty">Продаж за этот день нет.</p>
            @endforelse

            @if ($paidItems->isNotEmpty())
                <div class="analytics-total-row analytics-total-row--sales">
                    <span>Сумма:</span>
                    <span>{{ number_format($totalPaid, 0, ',', ' ') }} сум</span>
                </div>
            @endif
        </div>

        {{-- Долг --}}
        <div class="analytics-block analytics-block--debt">
            <div class="analytics-block-title analytics-block-title--debt">Взято в долг</div>

            @forelse ($debtItems as $item)
                <div class="analytics-item analytics-item--debt">
                    <div>
                        <div class="analytics-item-title">{{ $item->product->title ?? 'Товар удалён' }}</div>
                        <div class="analytics-item-sub">
                            {{ $item->sale_customer->name ?? 'Клиент не указан' }}
                            @if ($item->product && $item->product->car)
                                &middot; {{ $item->product->car->title }}
                            @endif
                        </div>
                    </div>
                    <div class="analytics-item-price">
                        <div>{{ $item->quantity }} × {{ number_format($item->price_per_unit, 0, ',', ' ') }}</div>
                        <div class="analytics-item-total analytics-item-total--debt">{{ number_format($item->quantity * $item->price_per_unit, 0, ',', ' ') }} сум</div>
                    </div>
                </div>
            @empty
                <p class="analytics-empty">Долгов за этот день нет.</p>
            @endforelse

            @if ($debtItems->isNotEmpty())
                <div class="analytics-total-row analytics-total-row--debt">
                    <span>Сумма:</span>
                    <span>{{ number_format($totalDebt, 0, ',', ' ') }} сум</span>
                </div>
            @endif
        </div>
    </div>

    {{-- ===== ПРАВАЯ КОЛОНКА ===== --}}
    <div class="analytics-right">
        {{-- Календарь --}}
        <div class="analytics-calendar">
            <div class="analytics-month-nav">
                <a href="{{ route('analytics', ['month' => $selectedMonth->copy()->subMonth()->format('Y-m'), 'date' => $selectedDate->format('Y-m-d')]) }}"
                   class="nav-btn">&larr;</a>
                <span class="month-label">{{ $monthLabel }}</span>
                <a href="{{ route('analytics', ['month' => $selectedMonth->copy()->addMonth()->format('Y-m'), 'date' => $selectedDate->format('Y-m-d')]) }}"
                   class="nav-btn">&rarr;</a>
            </div>

            <div class="analytics-days-grid">
                @for ($day = 1; $day <= $selectedMonth->daysInMonth; $day++)
                    @php
                        $cellDate = $selectedMonth->copy()->day($day);
                        $isSelected = $cellDate->isSameDay($selectedDate);
                        $hasSales = in_array($day, $daysWithSalesInMonth);
                    @endphp
                    <a href="{{ route('analytics', ['month' => $selectedMonth->format('Y-m'), 'date' => $cellDate->format('Y-m-d')]) }}"
                       class="analytics-day-cell {{ $isSelected ? 'analytics-day-cell--selected' : '' }}">
                        <span class="day-number {{ $isSelected ? 'day-number--selected' : '' }}">{{ $day }}</span>
                        @if ($hasSales)
                            <span class="day-dot {{ $isSelected ? 'day-dot--selected' : '' }}"></span>
                        @endif
                    </a>
                @endfor
            </div>
        </div>

        {{-- История по месяцам --}}
        <div class="analytics-history">
            <div class="analytics-history-title">История по месяцам</div>

            @foreach ($months as $month)
                <details class="analytics-month-details" {{ $month['key'] === $selectedMonth->format('Y-m') ? 'open' : '' }}>
                    <summary class="analytics-month-summary">
                        <span class="month-name">{{ $month['label'] }}</span>
                        <span class="month-total">{{ number_format($month['total'], 0, ',', ' ') }} сум</span>
                    </summary>

                    <div class="analytics-month-days">
                        @if (empty($month['days_with_sales']))
                            <span class="no-sales">Продаж не было.</span>
                        @else
                            @foreach ($month['days_with_sales'] as $day)
                                <a href="{{ route('analytics', ['month' => $month['key'], 'date' => $month['key'] . '-' . str_pad($day, 2, '0', STR_PAD_LEFT)]) }}"
                                   class="day-link">
                                    {{ $day }}
                                </a>
                            @endforeach
                        @endif
                    </div>
                </details>
            @endforeach
        </div>
    </div>
</div>
@endsection