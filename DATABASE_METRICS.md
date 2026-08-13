# Анализ нагрузки на базу данных

## Сценарий
- **2 продавца** в день
- Каждый продавец:
  - Просматривает товары по машинам и складам
  - **Продает 10 товаров**
  - Со складов **поступает 10 товаров**

---

## Подсчет запросов для 1 продавца

### 1. Просмотр списка машин (selectCar)
```php
$cars = Car::withCount('products')->orderBy('title')->get();
```
**Запросы**: 1 (SELECT с COUNT)

---

### 2. Просмотр товаров машины (carParts)
```php
$categories = Category::orderBy('title')->get();
$products = Product::with(['category', 'quantities.warehouse'])
    ->where('car_id', $car->id)
    ->orderBy('title')
    ->get();
```
**Запросы**:
- SELECT categories: **1**
- SELECT products WHERE car_id: **1**
- SELECT quantities (eager load): **1**
- SELECT warehouses (eager load): **1**
- **Итого: 4 запроса за просмотр**
- Повторяется 2-3 раза при навигации: **8-12 запросов**

---

### 3. Добавление товара в корзину (addToCart) × 10
```php
$available = Quantity::where('product_id', $data['product_id'])
    ->where('warehouse_id', $data['warehouse_id'])
    ->value('quantity') ?? 0;
```
**Запросы**: 1 запрос за товар
- Для 10 товаров: **10 запросов**

---

### 4. Просмотр корзины (cart) × 2
```php
$products = Product::whereIn('id', $productIds)->get();
$warehouses = Warehouse::whereIn('id', $warehouseIds)->get();
```
**Запросы**:
- SELECT products: **1**
- SELECT warehouses: **1**
- За просмотр: **2 запроса**
- Просмотр 2 раза: **4 запроса**

---

### 5. Оформление покупки (checkout) × 1

#### validatePrices()
```php
$products = Product::whereIn('id', $productIds)->get();
```
**Запросы**: **1** (SELECT products)

#### createSale() - транзакция
```php
DB::transaction(function () use ($cart, $data) {
    // Создание клиента если статус "долг"
    if ($data['status'] === 'долг') {
        Customer::create([...]); // 1 INSERT
    }
    
    // Создание продажи
    Sale::create([...]); // 1 INSERT
    
    // Для каждого товара (10)
    foreach ($cart as $row) {
        SaleItem::create([...]); // 10 INSERT
        Quantity::where(...)->decrement(...); // 10 UPDATE
    }
});
```
**Запросы**:
- INSERT customer: **1** (если долг)
- INSERT sale: **1**
- INSERT sale_items: **10**
- UPDATE quantities: **10**
- **Итого: 22 запроса**

---

### 6. Поступление товаров со складов (addStock) × 10
```php
$stock = Quantity::firstOrNew(['product_id' => $id, 'warehouse_id' => $wid]);
$stock->quantity += $quantity;
$stock->save(); // INSERT или UPDATE
```
**Запросы** за товар:
- SELECT quantity (firstOrNew): **1** (если существует) или **0** (если новый)
- INSERT/UPDATE: **1**
- Предположим 50% существующих: **~1.5** запроса за товар
- Для 10 товаров: **15 запросов**

---

## Итоговые расчеты

### Для 1 продавца в день:

| Операция | Количество | Запросы на операцию | Всего |
|----------|-----------|-------------------|-------|
| Выбор машины | 1 | 1 | 1 |
| Просмотр товаров | 2-3 | 4 | 8-12 |
| Добавление в корзину | 10 | 1 | 10 |
| Просмотр корзины | 2 | 2 | 4 |
| Проверка цен | 1 | 1 | 1 |
| Оформление покупки | 1 | 22 | 22 |
| Поступление товаров | 10 | 1.5 | 15 |
| **ИТОГО** | - | - | **73-77 запросов** |

---

### Для 2 продавцов в день:

- **1 продавец**: ~73-77 запросов
- **2 продавца**: **146-154 запроса в день**

---

## С учетом дополнительных операций

### Другие операции (малый объем):
- Просмотр должников/дебиторов: ~2-3 запроса × 2 раза = 4-6
- Экспорт товаров: ~5-10 запросов
- Аналитика/отчеты: ~10-15 запросов
- CRUD категории/машины/складов: ~5-10 запросов

**Итого дополнительно**: ~30-40 запросов в день

### ПОЛНЫЙ РАСЧЕТ НА ДЕНЬ:

```
Базовые операции (2 продавца):    146-154 запросов
Дополнительные операции:            30-40 запросов
─────────────────────────────────────────────
ИТОГО В ДЕНЬ:                      176-194 запроса
```

---

## Распределение по времени

### Пиковые часы (10:00-18:00):
- **176-194 запроса / 8 часов** = ~22-24 запроса в час
- **22-24 / 60 минут** = **0.37-0.4 запроса в секунду**

### Во время активной продажи:
- При оформлении 10 товаров за один раз: **22 запроса** за несколько секунд
- При добавлении поступления: **15 запросов** за несколько секунд

---

## Анализ нагрузки на БД

### РПМ (Requests Per Minute) при пиковых часах:
```
0.37 запроса/сек × 60 сек = ~22 запроса в минуту
```

### Статистика:
| Метрика | Значение |
|---------|----------|
| Среднее запросов в день | ~185 |
| Пиковое за час | ~24 |
| Во время одной продажи | ~22 за 3-5 сек |
| Во время поступления | ~15 за 2-3 сек |

### Нагрузка на БД:
- ✅ **ОЧЕНЬ НИЗКАЯ** для типичной продакшн системы
- MySQL может обрабатывать **1000+ запросов в секунду** легко
- Даже при 10x увеличении нагрузки система будет работать без проблем
- **N+1 проблем не обнаружено** (используется eager loading с `with()`)

---

## Рекомендации по оптимизации

### 1. **Текущее состояние** (оценка: 8/10)
- Используется eager loading (`with()`) - хорошо ✅
- Транзакции используются правильно ✅
- Индексы нужны на внешние ключи

### 2. **Рекомендуемые индексы**:
```sql
-- products table
ALTER TABLE products ADD INDEX idx_car_id (car_id);
ALTER TABLE products ADD INDEX idx_category_id (category_id);

-- quantities table
ALTER TABLE quantities ADD INDEX idx_product_warehouse (product_id, warehouse_id);
ALTER TABLE quantities ADD INDEX idx_warehouse_id (warehouse_id);

-- sale_items table
ALTER TABLE sale_items ADD INDEX idx_sale_id (sale_id);
ALTER TABLE sale_items ADD INDEX idx_product_warehouse (product_id, warehouse_id);

-- sales table
ALTER TABLE sales ADD INDEX idx_customer_id (customer_id);
ALTER TABLE sales ADD INDEX idx_created_at (created_at);
```

### 3. **Кэширование**:
```php
// Кэшировать список категорий (редко меняется)
$categories = Cache::rememberForever('categories', fn() => 
    Category::orderBy('title')->get()
);

// Кэшировать список машин (редко меняется)
$cars = Cache::rememberForever('cars', fn() => 
    Car::withCount('products')->orderBy('title')->get()
);
```

### 4. **Query Optimization**:
```php
// ❌ Плохо - N+1 problem potential
foreach ($products as $product) {
    echo $product->category->title; // дополнительный запрос
}

// ✅ Хорошо - уже используется с->
Product::with('category')->get();
```

### 5. **При масштабировании (100+ продавцов)**:
- Добавить Redis кэш
- Использовать查询 builder для сложных фильтров
- Рассмотреть партиционирование таблицы sale_items

---

## Вывод

**Система готова к текущей нагрузке** (2 продавца, ~185 запросов/день).

**Лимиты масштабирования**:
- До 50 продавцов: БД справится без проблем
- До 200 продавцов: нужны индексы + кэш
- Более 200: требуется репликация БД + Redis кэш

**Текущее состояние кода**: ⭐ Хорошо оптимизирован
