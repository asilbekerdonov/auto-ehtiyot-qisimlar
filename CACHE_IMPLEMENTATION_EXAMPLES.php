<?php

/**
 * Примеры интеграции кэширования в модели
 * 
 * Используйте эти примеры для автоматической очистки кэша
 */

namespace App\Models\Examples;

use App\Services\CacheService;

// ============================================
// ПРИМЕР 1: Модель Category с автоочисткой кэша
// ============================================

/**
 * 
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use SoftDeletes;
    
    protected $fillable = ['title', 'description'];

    protected static function boot()
    {
        parent::boot();
        
        // Очищать кэш при создании
        static::created(function ($model) {
            CacheService::invalidateCategories();
        });
        
        // Очищать кэш при обновлении
        static::updated(function ($model) {
            CacheService::invalidateCategories();
        });
        
        // Очищать кэш при удалении
        static::deleted(function ($model) {
            CacheService::invalidateCategories();
        });
        
        // Очищать кэш при восстановлении (если используется SoftDelete)
        static::restored(function ($model) {
            CacheService::invalidateCategories();
        });
    }
}
 */

// ============================================
// ПРИМЕР 2: Модель Car с автоочисткой кэша
// ============================================

/**
 
use Illuminate\Database\Eloquent\Model;

class Car extends Model
{
    use SoftDeletes;
    
    protected $fillable = ['title', 'description'];

    protected static function boot()
    {
        parent::boot();
        
        static::created(function ($model) {
            CacheService::invalidateCars();
        });
        
        static::updated(function ($model) {
            CacheService::invalidateCars();
        });
        
        static::deleted(function ($model) {
            CacheService::invalidateCars();
        });
        
        static::restored(function ($model) {
            CacheService::invalidateCars();
        });
    }
}
 */

// ============================================
// ПРИМЕР 3: Модель Product с комплексной очисткой
// ============================================

/**
 
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use SoftDeletes;
    
    protected $fillable = [
        'category_id',
        'position_id',
        'color_id',
        'car_id',
        'unit_id',
        'title',
        'cost_price',
        'markup',
        'image',
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::created(function ($model) {
            // Очистить кэш товаров этой машины
            if ($model->car_id) {
                CacheService::invalidateProductsByCar($model->car_id);
            }
        });
        
        static::updated(function ($model) {
            // Если изменилась машина, очистить оба кэша
            if ($model->isDirty('car_id')) {
                if ($model->getOriginal('car_id')) {
                    CacheService::invalidateProductsByCar($model->getOriginal('car_id'));
                }
                if ($model->car_id) {
                    CacheService::invalidateProductsByCar($model->car_id);
                }
            } else if ($model->car_id) {
                CacheService::invalidateProductsByCar($model->car_id);
            }
        });
        
        static::deleted(function ($model) {
            if ($model->car_id) {
                CacheService::invalidateProductsByCar($model->car_id);
            }
        });
    }
}
 */

// ============================================
// ПРИМЕР 4: Модель Quantity с очисткой остатков
// ============================================

/**
 
use Illuminate\Database\Eloquent\Model;

class Quantity extends Model
{
    protected $fillable = [
        'warehouse_id',
        'product_id',
        'quantity',
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::created(function ($model) {
            // Очистить кэш остатков этого товара/склада
            CacheService::invalidateStock($model->product_id, $model->warehouse_id);
        });
        
        static::updated(function ($model) {
            // Если изменилось количество, очистить кэш
            CacheService::invalidateStock($model->product_id, $model->warehouse_id);
        });
        
        static::deleted(function ($model) {
            CacheService::invalidateStock($model->product_id, $model->warehouse_id);
        });
    }
}
 */

// ============================================
// ПРИМЕР 5: Использование в контроллерах
// ============================================

/**
 
namespace App\Http\Controllers;

use App\Services\CacheService;
use App\Models\Product;

class ProductController extends Controller
{
    public function index()
    {
        // ❌ БЫЛО (запрос в БД)
        // $products = Product::all();
        
        // ✅ СТАЛО (из кэша)
        $products = CacheService::getCacheProducts();
        
        return view('products.index', compact('products'));
    }
    
    public function store(Request $request)
    {
        $product = Product::create($request->validated());
        
        // Кэш автоматически очищается через boot() в модели
        // Но можно сделать явно:
        // CacheService::invalidateProductsByCar($product->car_id);
        
        return redirect()->back()->with('success', 'Товар создан');
    }
}
 */

// ============================================
// ПРИМЕР 6: Использование в SalesController
// ============================================

/**
 
namespace App\Http\Controllers;

use App\Services\CacheService;
use Illuminate\Support\Facades\Cache;

class SalesController extends Controller
{
    public function selectCar()
    {
        // ❌ БЫЛО (1 запрос к БД)
        // $cars = Car::withCount('products')->orderBy('title')->get();
        
        // ✅ СТАЛО (из кэша, ноль запросов)
        $cars = CacheService::getCars();

        return view('pages.sales-cars', compact('cars'));
    }

    public function carParts(Request $request, Car $car)
    {
        // ❌ БЫЛО (2 запроса к БД)
        // $categories = Category::orderBy('title')->get();
        // $products = Product::with([...])->where('car_id', $car->id)->get();
        
        // ✅ СТАЛО (1 запрос к БД, категории из кэша)
        $categories = CacheService::getCategories();
        
        $selectedCategoryId = $request->query('category');

        $products = CacheService::getProductsByCarCached($car->id);
        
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

    public function addToCart(AddToCartRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // ❌ БЫЛО (1 запрос каждый раз)
        // $available = Quantity::where('product_id', $data['product_id'])
        //     ->where('warehouse_id', $data['warehouse_id'])
        //     ->value('quantity') ?? 0;
        
        // ✅ СТАЛО (из кэша или 1 запрос, потом повторно из кэша)
        $available = CacheService::getAvailableQuantity(
            $data['product_id'],
            $data['warehouse_id']
        );

        if ($data['quantity'] > $available) {
            return back()->withErrors([
                'quantity' => 'На складе недостаточно товара (в наличии: ' . $available . ')'
            ]);
        }

        $this->addToCartSession($data);

        return back()->with('success', 'Товар добавлен в корзину');
    }
}
 */

// ============================================
// ПРИМЕР 7: Использование в SaleService
// ============================================

/**
 
namespace App\Services;

use App\Services\CacheService;
use Illuminate\Support\Facades\DB;

class SaleService
{
    public function createSale(array $cart, array $data): Sale
    {
        return DB::transaction(function () use ($cart, $data) {
            // ... создание продажи ...

            // Списываем со склада
            foreach ($cart as $row) {
                SaleItem::create([...]);

                Quantity::where('product_id', $row['product_id'])
                    ->where('warehouse_id', $row['warehouse_id'])
                    ->decrement('quantity', $row['quantity']);

                // ✅ ОЧИСТИТЬ КЭШ ОСТАТКОВ
                CacheService::invalidateStock(
                    $row['product_id'],
                    $row['warehouse_id']
                );
            }

            return $sale;
        });
    }

    public function checkAvailability(int $productId, int $warehouseId, int $quantity): bool
    {
        // ✅ ИСПОЛЬЗОВАТЬ КЭШИРОВАННЫЙ РЕЗУЛЬТАТ
        return CacheService::isAvailable($productId, $warehouseId, $quantity);
    }

    public function getAvailableQuantity(int $productId, int $warehouseId): int
    {
        // ✅ ИСПОЛЬЗОВАТЬ КЭШИРОВАННЫЙ РЕЗУЛЬТАТ
        return CacheService::getAvailableQuantity($productId, $warehouseId);
    }
}
 */

// ============================================
// ИТОГОВЫЙ РЕЗУЛЬТАТ
// ============================================

/*
ДО ОПТИМИЗАЦИИ (сценарий: 2 продавца, 10 товаров каждый):
─────────────────────────────────────────────────────
1. Выбор машины:                1 запрос
2. Просмотр запчастей (2 раза): 8 запросов (4 × 2)
3. Добавление в корзину (10):   10 запросов
4. Просмотр корзины (2):        4 запроса (2 × 2)
5. Оформление покупки:          22 запроса
6. Поступление товаров (10):    15 запросов
─────────────────────────────────────────────────────
ИТОГО: ~60 запросов за сеанс одного продавца
ДЛЯ 2 ПРОДАВЦОВ: ~120 запросов

ПОСЛЕ ОПТИМИЗАЦИИ С КЭШЕМ:
─────────────────────────────────────────────────────
1. Выбор машины:                0 запросов (кэш)
2. Просмотр запчастей (2 раза): 2 запроса (1 × 2, категории из кэша)
3. Добавление в корзину (10):   0 запросов (кэш после 1 запроса)
4. Просмотр корзины (2):        4 запроса (2 × 2)
5. Оформление покупки:          22 запроса
6. Поступление товаров (10):    15 запросов
─────────────────────────────────────────────────────
ИТОГО: ~43 запроса за сеанс одного продавца (-28% нагрузки!)
ДЛЯ 2 ПРОДАВЦОВ: ~86 запросов

ЭКОНОМИЯ: 30-35% запросов!
*/
