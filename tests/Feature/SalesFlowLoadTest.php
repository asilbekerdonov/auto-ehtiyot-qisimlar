<?php

namespace Tests\Feature;

use App\Models\Car;
use App\Models\Category;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\Quantity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Замер РЕАЛЬНОГО количества SQL-запросов по ключевым сценариям.
 *
 * Запуск:
 *   php artisan test --filter=SalesFlowLoadTest
 *
 * URL (из route:list):
 *   GET  /sales                → selectCar
 *   GET  /sales/cars/{car}     → carParts
 *   POST /sales/cart/add       → addToCart
 *   POST /sales/checkout       → checkout
 *
 * Поля валидации взяты из реальных FormRequest:
 *   AddToCartRequest: product_id, warehouse_id, quantity, price_per_unit, car_id
 *   CheckoutRequest:  status (оплачено|долг), customer_name (если долг), customer_phone, prices[]
 */
class SalesFlowLoadTest extends TestCase
{
    use RefreshDatabase;

    protected User $seller;
    protected Car $car;
    protected Category $category;
    protected Warehouse $warehouse;
    protected array $products = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seller = User::factory()->create();
        $this->car = Car::factory()->create();
        $this->category = Category::factory()->create();
        $this->warehouse = Warehouse::factory()->create();

        $this->products = Product::factory()->count(10)->create([
            'car_id' => $this->car->id,
            'category_id' => $this->category->id,
        ])->all();

        foreach ($this->products as $product) {
            Quantity::factory()->create([
                'product_id' => $product->id,
                'warehouse_id' => $this->warehouse->id,
                'quantity' => 50,
            ]);
        }
    }

    protected function countQueries(\Closure $callback): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $callback();

        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    /** Хелпер: собирает валидный payload для добавления товара в корзину */
    protected function addToCartPayload($product): array
    {
        return [
            'product_id' => $product->id,
            'warehouse_id' => $this->warehouse->id,
            'quantity' => 1,
            'price_per_unit' => max(50000, (int) round($product->cost_price + 1000)),
            'car_id' => $this->car->id,
        ];
    }

    protected function checkoutPayload(): array
    {
        $prices = [];

        foreach ($this->products as $product) {
            $prices[$product->id . '_' . $this->warehouse->id] = max(50000, (int) round($product->cost_price + 1000));
        }

        return [
            'status' => 'оплачено',
            'prices' => $prices,
        ];
    }

    public function test_select_car_screen_query_count()
    {
        $response = null;
        $count = $this->countQueries(function () use (&$response) {
            $response = $this->actingAs($this->seller)->get('/sales');
        });

        dump("selectCar: {$count} запросов, статус: {$response->status()}");
        $this->assertEquals(200, $response->status());
        $this->assertLessThanOrEqual(3, $count);
    }

    public function test_car_parts_screen_query_count()
    {
        $response = null;
        $count = $this->countQueries(function () use (&$response) {
            $response = $this->actingAs($this->seller)
                ->get("/sales/cars/{$this->car->id}");
        });

        dump("carParts: {$count} запросов, статус: {$response->status()}");
        $this->assertEquals(200, $response->status());
        $this->assertLessThanOrEqual(6, $count);
    }

    public function test_add_10_products_to_cart_query_count()
    {
        $lastResponse = null;
        $count = $this->countQueries(function () use (&$lastResponse) {
            foreach ($this->products as $product) {
                $lastResponse = $this->actingAs($this->seller)
                    ->post('/sales/cart/add', $this->addToCartPayload($product));
            }
        });

        dump("addToCart x10: {$count} запросов, последний статус: {$lastResponse->status()}");
        dump('Ошибки (если есть): ', session('errors') ?? 'нет ошибок');

        $this->assertNull(session('errors'), 'Есть ошибки валидации — см. дамп выше');
        $this->assertLessThanOrEqual(40, $count);
    }

    public function test_full_checkout_flow_query_count()
    {
        foreach ($this->products as $product) {
            $this->actingAs($this->seller)
                ->post('/sales/cart/add', $this->addToCartPayload($product));
        }

        $response = null;
        $count = $this->countQueries(function () use (&$response) {
            $response = $this->actingAs($this->seller)->post('/sales/checkout', $this->checkoutPayload());
        });

        dump("checkout (10 товаров): {$count} запросов, статус: {$response->status()}");
        dump('Ошибки (если есть): ', session('errors') ?? 'нет ошибок');

        $this->assertNull(session('errors'), 'Есть ошибки валидации — см. дамп выше');
        $this->assertLessThanOrEqual(22, $count);
    }

    public function test_full_seller_session_query_count()
    {
        $total = $this->countQueries(function () {
            $this->actingAs($this->seller)->get('/sales');
            $this->actingAs($this->seller)->get("/sales/cars/{$this->car->id}");

            foreach ($this->products as $product) {
                $this->actingAs($this->seller)
                    ->post('/sales/cart/add', $this->addToCartPayload($product));
            }

            $this->actingAs($this->seller)->post('/sales/checkout', $this->checkoutPayload());
        });

        dump("=== ИТОГО за сессию 1 продавца (10 товаров): {$total} запросов ===");
        dump("=== Расчёт для 2 продавцов: ~" . ($total * 3) . " запросов ===");

        $this->assertLessThanOrEqual(90, $total);
    }
}