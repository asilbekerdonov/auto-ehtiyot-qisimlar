<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class AnalyticsController extends Controller
{
    private const RU_MONTHS = [
        1 => 'Январь', 2 => 'Февраль', 3 => 'Март', 4 => 'Апрель',
        5 => 'Май', 6 => 'Июнь', 7 => 'Июль', 8 => 'Август',
        9 => 'Сентябрь', 10 => 'Октябрь', 11 => 'Ноябрь', 12 => 'Декабрь',
    ];

    public function index(Request $request)
    {
        $selectedDate = $request->query('date')
            ? Carbon::parse($request->query('date'))
            : Carbon::today();

        $selectedMonth = $request->query('month')
            ? Carbon::parse($request->query('month') . '-01')
            : $selectedDate->copy()->startOfMonth();

        // --- 1. Товары за выбранный день ---
        $dayData = $this->getDayData($selectedDate);

        // --- 2. Дни с продажами в выбранном месяце ---
        $daysWithSalesInMonth = $this->getDaysWithSalesInMonth($selectedMonth);

        // --- 3. История за последние 12 месяцев ---
        $months = $this->getMonthsHistory();

        return view('pages.analytics', [
            'selectedDate' => $selectedDate,
            'selectedMonth' => $selectedMonth,
            'monthLabel' => self::RU_MONTHS[$selectedMonth->month] . ' ' . $selectedMonth->year,
            'paidItems' => $dayData['paidItems'],
            'debtItems' => $dayData['debtItems'],
            'totalPaid' => $dayData['totalPaid'],
            'totalDebt' => $dayData['totalDebt'],
            'daysWithSalesInMonth' => $daysWithSalesInMonth,
            'months' => $months,
        ]);
    }

    /**
     * Получить данные за день (продажи и долги)
     */
    private function getDayData(Carbon $date): array
    {
        $sales = Sale::with(['items.product.car', 'customer'])
            ->whereDate('created_at', $date)
            ->get();

        $paidItems = collect();
        $debtItems = collect();

        foreach ($sales as $sale) {
            foreach ($sale->items as $item) {
                $item->sale_status = $sale->status;
                $item->sale_customer = $sale->customer;

                if ($sale->status === 'долг') {
                    $debtItems->push($item);
                } else {
                    $paidItems->push($item);
                }
            }
        }

        return [
            'paidItems' => $paidItems,
            'debtItems' => $debtItems,
            'totalPaid' => $paidItems->sum(fn($item) => $item->quantity * $item->price_per_unit),
            'totalDebt' => $debtItems->sum(fn($item) => $item->quantity * $item->price_per_unit),
        ];
    }

    /**
     * Получить дни с продажами в месяце
     */
    private function getDaysWithSalesInMonth(Carbon $month): array
    {
        return Sale::whereBetween('created_at', [
                $month->copy()->startOfMonth(),
                $month->copy()->endOfMonth(),
            ])
            ->get()
            ->map(fn($sale) => (int) $sale->created_at->format('j'))
            ->unique()
            ->values()
            ->toArray();
    }

    /**
     * Получить историю за последние 12 месяцев
     */
    private function getMonthsHistory(): array
    {
        $now = Carbon::now();

        $yearStart = $now->copy()->subMonths(11)->startOfMonth();
        $yearEnd = $now->copy()->endOfMonth();

        // Агрегация выполняется непосредственно в MySQL
        $yearSales = Sale::query()
            ->selectRaw('
                YEAR(created_at) AS year,
                MONTH(created_at) AS month,
                SUM(total_amount) AS total,
                COUNT(*) AS sales_count,
                GROUP_CONCAT(
                    DISTINCT DAY(created_at)
                    ORDER BY DAY(created_at)
                    SEPARATOR ","
                ) AS days_with_sales
            ')
            ->whereBetween('created_at', [$yearStart, $yearEnd])
            ->groupByRaw('YEAR(created_at), MONTH(created_at)')
            ->get()
            ->keyBy(fn ($sale) => sprintf(
                '%04d-%02d',
                $sale->year,
                $sale->month
            ));

        $months = [];
        $cursor = $now->copy()->startOfMonth();

        for ($i = 0; $i < 12; $i++) {
            $key = $cursor->format('Y-m');
            $sale = $yearSales->get($key);

            $daysWithSales = $sale && $sale->days_with_sales !== null
                ? array_map('intval', explode(',', $sale->days_with_sales))
                : [];

            $months[] = [
                'key' => $key,
                'label' => self::RU_MONTHS[$cursor->month] . ' ' . $cursor->year,
                'total' => $sale ? (float) $sale->total : 0,
                'sales_count' => $sale ? (int) $sale->sales_count : 0,
                'days_in_month' => $cursor->daysInMonth,
                'days_with_sales' => $daysWithSales,
            ];

            $cursor->subMonth();
        }

        return $months;
    }
}