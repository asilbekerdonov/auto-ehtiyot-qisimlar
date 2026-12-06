@extends('layouts.app')

@section('title', 'Должники — Автозапчасти')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/debtors.css') }}">
@endsection

@section('content')

<div class="debtors-table">
    <div class="debtors-row debtors-header">
        <div class="debtors-cell">Клиент</div>
        <div class="debtors-cell">Телефон</div>
        <div class="debtors-cell">Долг</div>
        <div class="debtors-cell">Последняя продажа</div>
        <div class="debtors-cell"></div>
    </div>

    @forelse ($debtors as $customer)
        <div class="debtors-row debtors-body-row">
            <div class="debtors-cell">
                <span class="debtors-cell-label">Клиент</span>
                {{ $customer->name }}
            </div>
            <div class="debtors-cell">
                <span class="debtors-cell-label">Телефон</span>
                {{ $customer->phone }}
            </div>
            <div class="debtors-cell debtors-cell--debt">
                <span class="debtors-cell-label">Долг</span>
                {{ number_format($customer->debt_amount, 0, ',', ' ') }} сум
            </div>
            <div class="debtors-cell">
                <span class="debtors-cell-label">Последняя продажа</span>
                {{ $customer->sales->max('created_at')?->diffForHumans() ?? '—' }}
            </div>
            <div class="debtors-cell debtors-cell--action">
                <form method="POST" action="{{ route('debtors.pay', $customer) }}" class="pay-debt-form" data-name="{{ $customer->name }}">
                    @csrf
                    <button type="submit" class="pay-btn">
                        Оплатил
                    </button>
                </form>
            </div>
        </div>
    @empty
        <div class="debtors-empty">Должников пока нет.</div>
    @endforelse
</div>

<script>
document.querySelectorAll('.pay-debt-form').forEach(function (form) {
    form.addEventListener('submit', function (e) {
        const name = form.dataset.name || 'этого клиента';
        if (!confirm('Отметить долг клиента «' + name + '» как полностью оплаченный?')) {
            e.preventDefault();
        }
    });
});
</script>
@endsection