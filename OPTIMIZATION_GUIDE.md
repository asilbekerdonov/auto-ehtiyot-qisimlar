# Рекомендации по оптимизации

## 1. Кэширование для снижения нагрузки на БД

### Статические данные (категории, машины, склады - редко меняются)

**Вариант 1: Кэш в памяти Redis**

```php
// В AppServiceProvider.php
use Illuminate\Support\Facades\Cache;
use App\Models\Category;
use App\Models\Car;
use App\Models\Warehouse;

public function boot()
{
    // Кэшировать категории на неопределенный срок
    if (!Cache::has('categories')) {
        Cache::forever('categories', Category::orderBy('title')->get());
    }
    
    // Кэшировать машины с количеством товаров
    if (!Cache::has('cars')) {
        Cache::forever('cars', Car::withCount('products')->orderBy('title')->get());
    }
    
    // Кэшировать склады
    if (!Cache::has('warehouses')) {
        Cache::forever('warehouses', Warehouse::orderBy('title')->get());
    }
}
```

**Использование в контроллерах:**

```php
// ❌ Было (1 запрос за каждую загрузку)
public function selectCar()
{
    $cars = Car::withCount('products')->orderBy('title')->get();
    return view('pages.sales-cars', compact('cars'));
}

// ✅ Стало (из кэша, без запросов)
public function selectCar()
{
    $cars = Cache::get('cars');
    return view('pages.sales-cars', compact('cars'));
}
```

### Очистка кэша при изменении данных

```php
// В моделях
class Car extends Model
{
    protected static function boot()
    {
        parent::boot();
        
        static::created(function ($model) {
            Cache::forget('cars');
        });
        
        static::updated(function ($model) {
            Cache::forget('cars');
        });
        
        static::deleted(function ($model) {
            Cache::forget('cars');
        });
    }
}

class Category extends Model
{
    protected static function boot()
    {
        parent::boot();
        
        static::created(function ($model) {
            Cache::forget('categories');
        });
        
        static::updated(function ($model) {
            Cache::forget('categories');
        });
        
        static::deleted(function ($model) {
            Cache::forget('categories');
        });
    }
}
```

---

## 2. Оптимизация SalesController

### Текущее состояние (хорошо):
```php
public function carParts(Request $request, Car $car)
{
    $categories = Category::orderBy('title')->get();  // ✅ Хорошо
    $products = Product::with(['category', 'quantities.warehouse'])  // ✅ Eager loading
        ->where('car_id', $car->id)
        ->orderBy('title')
        ->get();
    
    return view('pages.sales-parts', [...]);
}
```

### Рекомендация: Использовать кэш для категорий
```php
public function carParts(Request $request, Car $car)
{
    // Из кэша вместо запроса
    $categories = Cache::get('categories', collect());
    
    $products = Product::with(['category', 'quantities.warehouse'])
        ->where('car_id', $car->id)
        ->orderBy('title')
        ->get();
    
    return view('pages.sales-parts', [...]);
}
```

---

## 3. Оптимизация checkAvailability и getAvailableQuantity

### Текущий код (N+1 проблема в цикле)
```php
// ❌ Плохо - вызывается 10 раз
foreach ($cart as $item) {
    $available = $this->saleService->getAvailableQuantity(
        $item['product_id'], 
        $item['warehouse_id']
    );
}
```

### Оптимизированный вариант
```php
// ✅ Хорошо - один запрос для всех
public function getAvailableQuantities(array $items): array
{
    $productWarehousePairs = collect($items)->map(fn($item) => [
        $item['product_id'],
        $item['warehouse_id']
    ]);
    
    $quantities = Quantity::whereIn('product_id', $productWarehousePairs->pluck(0)->unique())
        ->get()
        ->keyBy(fn($q) => "{$q->product_id}_{$q->warehouse_id}");
    
    return $quantities->toArray();
}
```

---

## 4. Отключение профилирования в продакшене

### config/database.php
```php
'connections' => [
    'mysql' => [
        'driver' => 'mysql',
        // ... остальные параметры
        'modes'  => [
            'STRICT_TRANS_TABLES',
            'NO_ZERO_IN_DATE',
            'NO_ZERO_DATE',
            'ERROR_FOR_DIVISION_BY_ZERO',
            'NO_ENGINE_SUBSTITUTION',
        ],
    ],
],

// Отключить профилирование в продакшене
'enable_queries_log' => env('DB_LOG_QUERIES', false),
```

---

## 5. Добавить базовый мониторинг запросов

### Middleware для логирования медленных запросов

```php
// app/Http/Middleware/LogSlowQueries.php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LogSlowQueries
{
    public function handle($request, Closure $next)
    {
        DB::listen(function (QueryExecuted $query) {
            if ($query->time > 100) { // Логировать запросы > 100ms
                Log::warning('Slow Query', [
                    'query' => $query->sql,
                    'time' => $query->time,
                    'bindings' => $query->bindings,
                ]);
            }
        });
        
        return $next($request);
    }
}
```

Зарегистрировать в `app/Http/Kernel.php`:
```php
protected $middleware = [
    // ...
    \App\Http\Middleware\LogSlowQueries::class,
];
```

---

## 6. Использование Database Query Builder для сложных фильтров

### Текущее состояние в carParts:
```php
// ✅ Хорошо - использует query builder и when()
$products = Product::with(['category', 'quantities.warehouse'])
    ->where('car_id', $car->id)
    ->when($selectedCategoryId, fn($q) => $q->where('category_id', $selectedCategoryId))
    ->orderBy('title')
    ->get();
```

Это хороший паттерн! Продолжайте так.

---

## 7. Чек-лист для миграции в продакшен

```
□ Добавить индексы (запустить миграцию)
□ Настроить Redis кэш (если используется)
□ Включить логирование медленных запросов
□ Установить мониторинг БД (например, DataDog, New Relic)
□ Настроить резервную копию БД
□ Проверить размер таблиц: SELECT table_name, round(((data_length + index_length) / 1024 / 1024), 2) FROM information_schema.tables;
□ Оптимизировать N+1 проблемы (проверить запросы в браузере DevTools)
□ Настроить connection pooling (если нужно)
```

---

## 8. Рекомендуемые пакеты для мониторинга

```bash
# Профилирование запросов
composer require barryvdh/laravel-debugbar --dev

# Оптимизация Eloquent
composer require nunomaduro/larastan --dev

# Мониторинг в реальном времени
composer require laravel/horizon  # если используется Queue
```

---

## 9. Примеры оптимизированного кода

### Оптимизация checkAvailability
```php
// ❌ Текущее (работает, но вызывается много раз)
public function checkAvailability(int $productId, int $warehouseId, int $quantity): bool
{
    $available = Quantity::where('product_id', $productId)
        ->where('warehouse_id', $warehouseId)
        ->value('quantity') ?? 0;

    return $quantity <= $available;
}

// ✅ Рекомендуемое с кэшем
public function checkAvailability(int $productId, int $warehouseId, int $quantity): bool
{
    $cacheKey = "stock.{$productId}.{$warehouseId}";
    
    $available = Cache::rememberForever($cacheKey, fn() =>
        Quantity::where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->value('quantity') ?? 0
    );

    return $quantity <= $available;
}

// При изменении остатков - очистить кэш
private function invalidateStockCache(int $productId, int $warehouseId): void
{
    Cache::forget("stock.{$productId}.{$warehouseId}");
}
```

---

## 10. SQL запросы для мониторинга

### Узнать самые часто используемые таблицы:
```sql
SELECT 
    TABLE_NAME,
    TABLE_ROWS,
    ROUND((DATA_LENGTH + INDEX_LENGTH) / 1024 / 1024, 2) as 'Size (MB)'
FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA = 'your_database'
ORDER BY TABLE_ROWS DESC;
```

### Проверить наличие индексов:
```sql
SELECT 
    TABLE_NAME,
    INDEX_NAME,
    COLUMN_NAME,
    SEQ_IN_INDEX
FROM INFORMATION_SCHEMA.STATISTICS
WHERE TABLE_SCHEMA = 'your_database'
ORDER BY TABLE_NAME, INDEX_NAME;
```

### Найти таблицы без primary key:
```sql
SELECT TABLE_NAME 
FROM INFORMATION_SCHEMA.TABLES 
WHERE TABLE_SCHEMA = 'your_database' 
AND TABLE_TYPE = 'BASE TABLE' 
AND NOT EXISTS (
    SELECT 1 FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
    WHERE TABLE_SCHEMA = INFORMATION_SCHEMA.TABLES.TABLE_SCHEMA 
    AND TABLE_NAME = INFORMATION_SCHEMA.TABLES.TABLE_NAME 
    AND CONSTRAINT_NAME = 'PRIMARY'
);
```
