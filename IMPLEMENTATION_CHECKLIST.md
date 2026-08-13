# 🚀 ПЛАН РЕАЛИЗАЦИИ ОПТИМИЗАЦИИ

Быстрая инструкция как внедрить оптимизацию в ваш проект.

---

## ЭТАП 1: СРОЧНО (30 минут)

Выполните эти действия прямо сейчас для проблем:

### ✅ Шаг 1.1: Запустить миграцию с индексами
```bash
php artisan migrate
# Это выполнит файл:
# database/migrations/2026_08_12_000000_add_performance_indexes.php
```

**Проверка:**
```bash
php artisan tinker
>>> DB::select("SHOW INDEXES FROM quantities WHERE Key_name = 'unique_product_warehouse'");
# Должны увидеть индекс
```

### ✅ Шаг 1.2: Установить Laravel Debugbar (в разработке)
```bash
composer require barryvdh/laravel-debugbar --dev
```

**Использование:**
- Откройте любую страницу приложения
- Внизу справа появится панель Debugbar
- Перейдите на вкладку "Queries"
- Смотрите все запросы к БД

---

## ЭТАП 2: РЕКОМЕНДУЕМО (1-2 часа)

Внедрите кэширование для статических данных:

### ✅ Шаг 2.1: Скопировать CacheService
Скопируйте содержимое `app/Services/CacheService.php` в ваш проект
(файл уже создан в проекте)

### ✅ Шаг 2.2: Обновить SalesController

**Файл: `app/Http/Controllers/SalesController.php`**

Найдите метод `selectCar()` и замените на:
```php
public function selectCar()
{
    $cars = \App\Services\CacheService::getCars();
    return view('pages.sales-cars', compact('cars'));
}
```

Найдите метод `carParts()` и замените на:
```php
public function carParts(Request $request, Car $car)
{
    $categories = \App\Services\CacheService::getCategories();
    $selectedCategoryId = $request->query('category');

    $products = \App\Services\CacheService::getProductsByCarCached($car->id);
    
    if ($selectedCategoryId) {
        $products = $products->where('category_id', $selectedCategoryId);
    }

    return view('pages.sales-parts', [
        'car' => $car,
        'categories' => $categories,
        'selectedCategoryId' => $selectedCategoryId,
        'products' => $products,
    ]);
}
```

### ✅ Шаг 2.3: Обновить SaleService

**Файл: `app/Services/SaleService.php`**

Найдите метод `getAvailableQuantity()` и замените на:
```php
public function getAvailableQuantity(int $productId, int $warehouseId): int
{
    return \App\Services\CacheService::getAvailableQuantity($productId, $warehouseId);
}
```

В методе `createSale()` добавьте очистку кэша после списания:
```php
foreach ($cart as $row) {
    SaleItem::create([...]);
    Quantity::where('product_id', $row['product_id'])
        ->where('warehouse_id', $row['warehouse_id'])
        ->decrement('quantity', $row['quantity']);
    
    // ✅ ДОБАВИТЬ ЭТА СТРОКА
    \App\Services\CacheService::invalidateStock($row['product_id'], $row['warehouse_id']);
}
```

### ✅ Шаг 2.4: Добавить автоочистку кэша в модели

**Файл: `app/Models/Category.php`**

Добавьте в класс Category:
```php
protected static function boot()
{
    parent::boot();
    
    static::created(fn() => \App\Services\CacheService::invalidateCategories());
    static::updated(fn() => \App\Services\CacheService::invalidateCategories());
    static::deleted(fn() => \App\Services\CacheService::invalidateCategories());
}
```

**Файл: `app/Models/Car.php`**

Добавьте в класс Car:
```php
protected static function boot()
{
    parent::boot();
    
    static::created(fn() => \App\Services\CacheService::invalidateCars());
    static::updated(fn() => \App\Services\CacheService::invalidateCars());
    static::deleted(fn() => \App\Services\CacheService::invalidateCars());
}
```

**Файл: `app/Models/Product.php`**

Добавьте в класс Product:
```php
protected static function boot()
{
    parent::boot();
    
    static::created(function ($model) {
        if ($model->car_id) {
            \App\Services\CacheService::invalidateProductsByCar($model->car_id);
        }
    });
    
    static::updated(function ($model) {
        if ($model->isDirty('car_id')) {
            if ($model->getOriginal('car_id')) {
                \App\Services\CacheService::invalidateProductsByCar($model->getOriginal('car_id'));
            }
        }
        if ($model->car_id) {
            \App\Services\CacheService::invalidateProductsByCar($model->car_id);
        }
    });
    
    static::deleted(function ($model) {
        if ($model->car_id) {
            \App\Services\CacheService::invalidateProductsByCar($model->car_id);
        }
    });
}
```

---

## ЭТАП 3: ОПЦИОНАЛЬНО (для продакшена)

Мониторинг и дополнительная оптимизация:

### ✅ Шаг 3.1: Настроить логирование запросов

**Файл: `config/logging.php`**

Добавьте новый канал:
```php
'queries' => [
    'driver' => 'single',
    'path' => storage_path('logs/queries.log'),
],
```

### ✅ Шаг 3.2: Создать Listener для отслеживания

Создайте файл `app/Listeners/QueryLogger.php`:
```php
<?php

namespace App\Listeners;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Log;

class QueryLogger
{
    public function handle(QueryExecuted $event)
    {
        if ($event->time > 100) { // логировать медленные > 100ms
            Log::channel('queries')->warning('Slow Query', [
                'time' => $event->time . 'ms',
                'query' => $event->sql,
            ]);
        }
    }
}
```

Зарегистрируйте в `app/Providers/EventServiceProvider.php`:
```php
protected $listen = [
    \Illuminate\Database\Events\QueryExecuted::class => [
        \App\Listeners\QueryLogger::class,
    ],
];
```

---

## ПРОВЕРКА РЕЗУЛЬТАТОВ

### Тест 1: Запуск Debugbar
```
1. npm run dev  (если используется)
2. Откройте http://localhost:8000/sales
3. Смотрите внизу - Debugbar → Queries
4. Должно быть ~3-5 запросов вместо 10-15 как было
```

### Тест 2: Проверка индексов
```bash
php artisan tinker
>>> DB::table('quantities')->where('product_id', 1)->where('warehouse_id', 1)->first()
# Должно быть мгновенно (< 1ms)
```

### Тест 3: Проверка кэша
```bash
php artisan tinker
>>> Cache::get('categories')
# Должны увидеть категории
>>> Cache::get('cars')
# Должны увидеть машины
```

---

## ЧЕК-ЛИСТ ВНЕДРЕНИЯ

```
ЭТАП 1 (Срочно):
☐ Запустить миграцию с индексами
☐ Установить Laravel Debugbar

ЭТАП 2 (Рекомендуемо):
☐ Скопировать CacheService.php
☐ Обновить SalesController
☐ Обновить SaleService
☐ Добавить boot() в модели:
  ☐ Category
  ☐ Car
  ☐ Product
  ☐ Quantity (опционально)

ЭТАП 3 (Для продакшена):
☐ Настроить логирование
☐ Создать QueryLogger
☐ Настроить мониторинг
☐ Создать кастомную команду db:analyze-load

ТЕСТИРОВАНИЕ:
☐ Проверить Debugbar queries
☐ Проверить кэш
☐ Проверить индексы
☐ Проверить производительность
```

---

## ОЖИДАЕМЫЕ РЕЗУЛЬТАТЫ

### До оптимизации:
```
Сеанс одного продавца:   ~73-77 запросов
Нагрузка на БД в час:    ~24 запроса
```

### После оптимизации:
```
Сеанс одного продавца:   ~43-50 запросов  (-30-35%)
Нагрузка на БД в час:    ~18-20 запросов  (-20-30%)
```

---

## ЕСЛИ ЧТО-ТО НЕ РАБОТАЕТ

### Проблема: "Debugbar не показывает queries"
**Решение:**
```env
APP_DEBUG=true
DEBUGBAR_ENABLED=true
```

### Проблема: "Кэш не работает"
**Решение:**
```bash
# Проверить драйвер кэша
php artisan config:show cache.default

# Должно быть 'file' или 'redis'
# Если 'file' - проверить права на storage/
chmod -R 775 storage/
```

### Проблема: "Индексы не создались"
**Решение:**
```bash
php artisan migrate:reset
php artisan migrate
```

### Проблема: "Производительность не улучшилась"
**Решение:**
1. Открыть Debugbar
2. Проверить, есть ли N+1 проблемы
3. Убедиться, что используется `.with()` for relations
4. Смотреть OPTIMIZATION_GUIDE.md для дополнительных советов

---

## ДОПОЛНИТЕЛЬНЫЕ РЕСУРСЫ

| Файл | Что там |
|------|---------|
| DATABASE_METRICS.md | Полный анализ нагрузки |
| QUICK_METRICS.md | Быстрая шпаргалка |
| OPTIMIZATION_GUIDE.md | Рекомендации по оптимизации |
| MONITORING_GUIDE.md | Инструменты для мониторинга |
| CACHE_IMPLEMENTATION_EXAMPLES.php | Примеры кода |

---

## ПОДДЕРЖКА

Если что-то не ясно, смотрите:
1. QUICK_METRICS.md - быстрая справка
2. DATABASE_METRICS.md - подробный анализ
3. Примеры в CACHE_IMPLEMENTATION_EXAMPLES.php

**Успехов! 🚀**
