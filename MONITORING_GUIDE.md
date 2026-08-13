# Инструкция по мониторингу нагрузки на БД

## Установка инструментов для профилирования

### 1. Laravel Debugbar (для разработки)

```bash
composer require barryvdh/laravel-debugbar --dev
```

**Конфигурация в `.env`:**
```env
APP_DEBUG=true
DEBUGBAR_ENABLED=true
```

**Использование:**
- Debugbar автоматически появится внизу каждой страницы в разработке
- Перейдите на вкладку "Queries" чтобы увидеть все запросы
- Там же можно увидеть:
  - Время выполнения каждого запроса
  - Количество строк в результате
  - Количество операций

### 2. Логирование запросов

**В `config/database.php`:**
```php
'connections' => [
    'mysql' => [
        'driver' => 'mysql',
        // ... остальное ...
        'logging' => true, // Включить логирование
    ],
],
```

**В `config/logging.php`:**
```php
'channels' => [
    'single' => [
        'driver' => 'single',
        'path' => storage_path('logs/laravel.log'),
        'level' => env('LOG_LEVEL', 'debug'),
    ],
    
    'queries' => [
        'driver' => 'single',
        'path' => storage_path('logs/queries.log'),
    ],
],
```

### 3. Пользовательский Listener для отслеживания запросов

**Создать файл `app/Listeners/QueryLogger.php`:**
```php
<?php

namespace App\Listeners;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Log;

class QueryLogger
{
    private int $slowThreshold = 100; // ms
    private int $queryCount = 0;

    public function handle(QueryExecuted $event)
    {
        $this->queryCount++;

        // Логировать медленные запросы
        if ($event->time > $this->slowThreshold) {
            Log::channel('queries')->warning('Slow Query', [
                'time' => $event->time . 'ms',
                'query' => $event->sql,
                'bindings' => $event->bindings,
            ]);
        }

        // Логировать все запросы в разработке
        if (app()->environment('local')) {
            Log::channel('queries')->debug('Query ' . $this->queryCount, [
                'time' => $event->time . 'ms',
                'query' => $event->sql,
                'bindings' => $event->bindings,
            ]);
        }
    }
}
```

**Зарегистрировать в `app/Providers/EventServiceProvider.php`:**
```php
protected $listen = [
    \Illuminate\Database\Events\QueryExecuted::class => [
        \App\Listeners\QueryLogger::class,
    ],
];
```

### 4. Кастомная команда для анализа нагрузки

**Создать файл `app/Console/Commands/AnalyzeDatabaseLoad.php`:**
```php
<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AnalyzeDatabaseLoad extends Command
{
    protected $signature = 'db:analyze-load';
    protected $description = 'Анализ текущей нагрузки на БД';

    public function handle()
    {
        $this->info('=== Анализ нагрузки на БД ===\n');

        // 1. Размер таблиц
        $this->analyzeTableSizes();

        // 2. Количество строк
        $this->analyzeRowCounts();

        // 3. Проверка индексов
        $this->analyzeIndexes();

        // 4. Время выполнения базовых операций
        $this->analyzeQueryPerformance();
    }

    private function analyzeTableSizes()
    {
        $this->info('📊 Размеры таблиц:');
        
        $tables = DB::select(DB::raw("
            SELECT 
                TABLE_NAME,
                TABLE_ROWS,
                ROUND((DATA_LENGTH + INDEX_LENGTH) / 1024 / 1024, 2) as size_mb
            FROM INFORMATION_SCHEMA.TABLES
            WHERE TABLE_SCHEMA = DATABASE()
            ORDER BY TABLE_ROWS DESC
        "));

        foreach ($tables as $table) {
            $this->line(sprintf(
                "  %s: %d rows, %.2f MB",
                $table->TABLE_NAME,
                $table->TABLE_ROWS,
                $table->size_mb
            ));
        }
        $this->newLine();
    }

    private function analyzeRowCounts()
    {
        $this->info('📈 Критичные таблицы:');
        
        $critical = [
            'sale_items' => 'Записи о продажах',
            'quantities' => 'Остатки товаров',
            'products' => 'Товары',
        ];

        foreach ($critical as $table => $description) {
            $count = DB::table($table)->count();
            $this->line("  $description ($table): $count записей");
        }
        $this->newLine();
    }

    private function analyzeIndexes()
    {
        $this->info('🔍 Проверка индексов на critical tables:');
        
        $tables = ['quantities', 'sale_items', 'products'];
        
        foreach ($tables as $table) {
            $indexes = DB::select(DB::raw("
                SELECT INDEX_NAME, COLUMN_NAME
                FROM INFORMATION_SCHEMA.STATISTICS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$table'
            "));
            
            $this->line("  $table:");
            foreach ($indexes as $index) {
                $this->line("    - {$index->INDEX_NAME} on {$index->COLUMN_NAME}");
            }
        }
        $this->newLine();
    }

    private function analyzeQueryPerformance()
    {
        $this->info('⚡ Тестирование производительности:');
        
        // Тест 1: Получение категорий
        $start = microtime(true);
        $categories = DB::table('categories')->orderBy('title')->get();
        $time = (microtime(true) - $start) * 1000;
        $this->line("  Categories load: {$time:.2f}ms (" . count($categories) . " rows)");
        
        // Тест 2: Проверка остатков товара
        $start = microtime(true);
        $quantities = DB::table('quantities')->where('product_id', 1)->first();
        $time = (microtime(true) - $start) * 1000;
        $this->line("  Quantity check: {$time:.2f}ms");
        
        // Тест 3: Получение товаров с отношениями
        $start = microtime(true);
        $products = \App\Models\Product::with(['category', 'quantities.warehouse'])
            ->where('car_id', 1)
            ->get();
        $time = (microtime(true) - $start) * 1000;
        $this->line("  Products with relations: {$time:.2f}ms (" . count($products) . " products)");
        
        $this->newLine();
    }
}
```

**Запуск:**
```bash
php artisan db:analyze-load
```

---

## Мониторинг в реальном времени

### 1. Просмотр логов запросов

```bash
# Смотреть запросы в реальном времени
tail -f storage/logs/queries.log

# Поиск медленных запросов
grep "Slow Query" storage/logs/queries.log

# Подсчет количества запросов за период
grep -c "Query" storage/logs/queries.log
```

### 2. SQL запросы для мониторинга

**Текущее состояние БД:**
```sql
SELECT 
    TABLE_NAME,
    TABLE_ROWS,
    ROUND((DATA_LENGTH + INDEX_LENGTH) / 1024 / 1024, 2) as 'Size (MB)',
    ROUND(DATA_LENGTH / 1024 / 1024, 2) as 'Data (MB)',
    ROUND(INDEX_LENGTH / 1024 / 1024, 2) as 'Indexes (MB)'
FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA = DATABASE()
ORDER BY (DATA_LENGTH + INDEX_LENGTH) DESC;
```

**Проверить использование индексов:**
```sql
SELECT 
    OBJECT_SCHEMA,
    OBJECT_NAME,
    COUNT_READ,
    COUNT_WRITE,
    COUNT_DELETE,
    COUNT_UPDATE
FROM performance_schema.table_io_waits_summary_by_table
WHERE OBJECT_SCHEMA = DATABASE()
ORDER BY COUNT_READ DESC;
```

**Найти неиспользуемые индексы:**
```sql
SELECT 
    OBJECT_SCHEMA,
    OBJECT_NAME,
    INDEX_NAME
FROM performance_schema.table_io_waits_summary_by_index_usage
WHERE OBJECT_SCHEMA = DATABASE() 
AND COUNT_READ = 0 
AND COUNT_WRITE = 0
AND INDEX_NAME != 'PRIMARY';
```

---

## Создание дашборда мониторинга

### Пример вывода метрик

```bash
$ php artisan db:analyze-load

=== Анализ нагрузки на БД ===

📊 Размеры таблиц:
  sale_items: 2500 rows, 0.45 MB
  quantities: 450 rows, 0.08 MB
  products: 280 rows, 0.12 MB
  sales: 150 rows, 0.05 MB
  customers: 85 rows, 0.02 MB

📈 Критичные таблицы:
  Записи о продажах (sale_items): 2500 записей
  Остатки товаров (quantities): 450 записей
  Товары (products): 280 записей

🔍 Проверка индексов на critical tables:
  quantities:
    - PRIMARY on id
    - unique_product_warehouse on product_id,warehouse_id
    - idx_quantities_warehouse_id on warehouse_id
  sale_items:
    - PRIMARY on id
    - idx_sale_items_sale_id on sale_id
    - idx_sale_items_product_id on product_id
  products:
    - PRIMARY on id
    - idx_products_car_id on car_id
    - idx_products_category_id on category_id

⚡ Тестирование производительности:
  Categories load: 0.35ms (12 rows)
  Quantity check: 0.28ms
  Products with relations: 2.15ms (8 products)
```

---

## Оповещение о проблемах

### Настройка уведомлений при проблемах

**В `app/Listeners/QueryLogger.php`:**
```php
public function handle(QueryExecuted $event)
{
    // Если запрос выполняется очень долго
    if ($event->time > 1000) { // 1 секунда
        \Notification::send(auth()->user(), new SlowQueryNotification(
            $event->sql,
            $event->time
        ));
    }
    
    // Если слишком много запросов
    if ($this->queryCount > 100 && app()->environment('production')) {
        Log::alert('High database load!', [
            'queries' => $this->queryCount,
            'threshold' => 100,
        ]);
    }
}
```

---

## Рекомендуемая периодичность проверок

| Период | Операция |
|--------|----------|
| **Ежедневно** | Проверка логов на ошибки и медленные запросы |
| **Еженедельно** | Запуск `db:analyze-load` |
| **Ежемесячно** | Оптимизация таблиц: `OPTIMIZE TABLE` |
| **При проблемах** | Анализ EXPLAIN для конкретного запроса |

### OPTIMIZE TABLE

```bash
# Оптимизировать все таблицы
php artisan tinker
>>> DB::statement('OPTIMIZE TABLE sale_items, quantities, products, sales');
```

---

## Пример скрипта для cron задачи

**`app/Console/Kernel.php`:**
```php
protected function schedule(Schedule $schedule)
{
    // Ежедневно проверять нагрузку на БД
    $schedule->command('db:analyze-load')
        ->dailyAt('02:00')
        ->sendOutputTo(storage_path('logs/db-analysis.log'));
    
    // Еженедельно оптимизировать таблицы
    $schedule->exec('mysql -u'.env('DB_USERNAME').' -p'.env('DB_PASSWORD').' '.env('DB_DATABASE').' -e "OPTIMIZE TABLE sale_items, quantities, products;"')
        ->weekly()
        ->mondays()
        ->at('03:00');
}
```
