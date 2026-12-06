<?php

namespace Tests\Unit\Goods;

use App\Http\Controllers\GoodsController;
use App\Models\Car;
use App\Models\Category;
use App\Models\Color;
use App\Models\Position;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GoodsControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::create([
            'username' => 'testuser',
            'password' => bcrypt('password'),
        ]);
        $this->actingAs($user);
    }

    // ---------- index() ----------

    public function test_index_returns_view_with_expected_data()
    {
        $products = new LengthAwarePaginator([], 0, GoodsController::PER_PAGE);

        $this->mock(ProductRepositoryInterface::class, function ($mock) use ($products) {
            $mock->shouldReceive('paginateWithStock')
                ->once()
                ->with([
                    'category_id' => null,
                    'car_id' => null,
                    'search' => '',
                ], GoodsController::PER_PAGE)
                ->andReturn($products);
        });

        $response = $this->get(route('goods'));

        $response->assertStatus(200);
        $response->assertViewIs('pages.goods');
        $response->assertViewHas('categories');
        $response->assertViewHas('cars');
        $response->assertViewHas('units');
        $response->assertViewHas('positions');
        $response->assertViewHas('colors');
        $response->assertViewHas('products', $products);
        $response->assertViewHas('selectedCategoryId', null);
        $response->assertViewHas('selectedCarId', null);
        $response->assertViewHas('search', '');
    }

    public function test_index_passes_category_and_search_filters_to_repository()
    {
        $category = Category::create(['title' => 'Кузовные']);

        $this->mock(ProductRepositoryInterface::class, function ($mock) use ($category) {
            $mock->shouldReceive('paginateWithStock')
                ->once()
                ->with([
                    'category_id' => (string) $category->id,
                    'car_id' => null,
                    'search' => 'буфер',
                ], GoodsController::PER_PAGE)
                ->andReturn(new LengthAwarePaginator([], 0, GoodsController::PER_PAGE));
        });

        $response = $this->get(route('goods', [
            'category' => $category->id,
            'search' => 'буфер',
        ]));

        $response->assertStatus(200);
        $response->assertViewHas('selectedCategoryId', (string) $category->id);
        $response->assertViewHas('search', 'буфер');
    }

    public function test_index_passes_car_filter_to_repository()
    {
        $car = Car::create(['title' => 'Cobalt']);

        $this->mock(ProductRepositoryInterface::class, function ($mock) use ($car) {
            $mock->shouldReceive('paginateWithStock')
                ->once()
                ->with([
                    'category_id' => null,
                    'car_id' => (string) $car->id,
                    'search' => '',
                ], GoodsController::PER_PAGE)
                ->andReturn(new LengthAwarePaginator([], 0, GoodsController::PER_PAGE));
        });

        $response = $this->get(route('goods', ['car' => $car->id]));

        $response->assertStatus(200);
        $response->assertViewHas('selectedCarId', (string) $car->id);
    }

    public function test_index_renders_cars_filter_section_with_all_cars()
    {
        Car::create(['title' => 'Cobalt']);
        Car::create(['title' => 'Nexia']);

        $response = $this->get(route('goods'));

        $response->assertStatus(200);
        $response->assertSee('Автомобили');
        $response->assertSee('Все автомобили');
        $response->assertSee('Cobalt');
        $response->assertSee('Nexia');
        $response->assertSee('data-car-id=""', false);
    }

    public function test_index_ajax_filters_products_by_selected_car()
    {
        $category = Category::create(['title' => 'Кузовные']);
        $cobalt = Car::create(['title' => 'Cobalt']);
        $nexia = Car::create(['title' => 'Nexia']);

        Product::create([
            'title' => 'Бампер Cobalt',
            'category_id' => $category->id,
            'car_id' => $cobalt->id,
            'cost_price' => 100000,
            'markup' => 50000,
        ]);
        Product::create([
            'title' => 'Бампер Nexia',
            'category_id' => $category->id,
            'car_id' => $nexia->id,
            'cost_price' => 100000,
            'markup' => 50000,
        ]);

        $response = $this->getJson(route('goods', ['car' => $cobalt->id]), [
            'X-Requested-With' => 'XMLHttpRequest',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'current_page' => 1,
                'has_more' => false,
                'total' => 1,
            ]);

        $html = $response->json('html');
        $this->assertStringContainsString('Бампер Cobalt', $html);
        $this->assertStringNotContainsString('Бампер Nexia', $html);
    }

    public function test_index_trims_search_query()
    {
        $this->mock(ProductRepositoryInterface::class, function ($mock) {
            $mock->shouldReceive('paginateWithStock')
                ->once()
                ->with([
                    'category_id' => null,
                    'car_id' => null,
                    'search' => 'буфер',
                ], GoodsController::PER_PAGE)
                ->andReturn(new LengthAwarePaginator([], 0, GoodsController::PER_PAGE));
        });

        $response = $this->get(route('goods', ['search' => '  буфер  ']));

        $response->assertStatus(200);
        $response->assertViewHas('search', 'буфер');
    }

   

    public function test_index_returns_categories_cars_units_positions_colors_from_database()
    {
        Category::create(['title' => 'Кузовные']);
        Car::create(['title' => 'Cobalt']);
        Unit::create(['title' => 'штука']);
        Position::create(['title' => 'Левое']);
        Color::create(['title' => 'Белый']);

        $this->mock(ProductRepositoryInterface::class, function ($mock) {
            $mock->shouldReceive('paginateWithStock')
                ->once()
                ->andReturn(new LengthAwarePaginator([], 0, GoodsController::PER_PAGE));
        });

        $response = $this->get(route('goods'));

        $response->assertStatus(200);
        $this->assertCount(1, $response->viewData('categories'));
        $this->assertCount(1, $response->viewData('cars'));
        $this->assertCount(1, $response->viewData('units'));
        $this->assertCount(1, $response->viewData('positions'));
        $this->assertCount(1, $response->viewData('colors'));
    }

    public function test_index_paginates_products_on_initial_load()
    {
        $category = Category::create(['title' => 'Кузовные']);

        for ($i = 1; $i <= GoodsController::PER_PAGE + 3; $i++) {
            Product::create([
                'title' => sprintf('Товар %02d', $i),
                'category_id' => $category->id,
                'cost_price' => 100000,
                'markup' => 50000,
            ]);
        }

        $response = $this->get(route('goods'));

        $response->assertStatus(200);
        $products = $response->viewData('products');
        $this->assertCount(GoodsController::PER_PAGE, $products);
        $this->assertTrue($products->hasMorePages());
        $response->assertSee('data-has-more="1"', false);
        $response->assertSee('data-current-page="1"', false);
    }

    public function test_index_ajax_returns_next_page_html_and_pagination_metadata()
    {
        $category = Category::create(['title' => 'Кузовные']);

        for ($i = 1; $i <= GoodsController::PER_PAGE + 3; $i++) {
            Product::create([
                'title' => sprintf('Товар %02d', $i),
                'category_id' => $category->id,
                'cost_price' => 100000,
                'markup' => 50000,
            ]);
        }

        $page2Number = 2;
        $response = $this->getJson(route('goods', ['page' => $page2Number]), [
            'X-Requested-With' => 'XMLHttpRequest',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'current_page' => 2,
                'last_page' => 2,
                'has_more' => false,
                'next_page' => null,
                'total' => GoodsController::PER_PAGE + 3,
            ]);

        $html = $response->json('html');
        $firstPage2 = sprintf('Товар %02d', GoodsController::PER_PAGE + 1);
        $lastPage2 = sprintf('Товар %02d', GoodsController::PER_PAGE + 3);
        $this->assertStringContainsString($firstPage2, $html);
        $this->assertStringContainsString($lastPage2, $html);
        $this->assertStringNotContainsString('Товар 01', $html);
        $this->assertStringContainsString('openEditProductModal(this)', $html);
        $this->assertStringContainsString('delete-product-form', $html);
    }

    public function test_index_ajax_preserves_category_and_search_across_pages()
    {
        $catA = Category::create(['title' => 'Кузовные']);
        $catB = Category::create(['title' => 'Оптика']);

        for ($i = 1; $i <= GoodsController::PER_PAGE + 2; $i++) {
            Product::create([
                'title' => sprintf('Бампер %02d', $i),
                'category_id' => $catA->id,
                'cost_price' => 100000,
                'markup' => 50000,
            ]);
        }

        Product::create([
            'title' => 'Бампер чужой',
            'category_id' => $catB->id,
            'cost_price' => 100000,
            'markup' => 50000,
        ]);
        Product::create([
            'title' => 'Фара',
            'category_id' => $catA->id,
            'cost_price' => 100000,
            'markup' => 50000,
        ]);

        $response = $this->getJson(route('goods', [
            'category' => $catA->id,
            'search' => 'Бампер',
            'page' => 2,
        ]), [
            'X-Requested-With' => 'XMLHttpRequest',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'current_page' => 2,
                'last_page' => 2,
                'has_more' => false,
                'total' => GoodsController::PER_PAGE + 2,
            ]);

        $html = $response->json('html');
        $this->assertStringContainsString(sprintf('Бампер %02d', GoodsController::PER_PAGE + 1), $html);
        $this->assertStringContainsString(sprintf('Бампер %02d', GoodsController::PER_PAGE + 2), $html);
        $this->assertStringNotContainsString('Бампер чужой', $html);
        $this->assertStringNotContainsString('Фара', $html);
    }

    public function test_index_ajax_search_finds_items_beyond_first_page()
    {
        $category = Category::create(['title' => 'Кузовные']);

        for ($i = 1; $i <= GoodsController::PER_PAGE; $i++) {
            Product::create([
                'title' => sprintf('Амортизатор %02d', $i),
                'category_id' => $category->id,
                'cost_price' => 100000,
                'markup' => 50000,
            ]);
        }

        Product::create([
            'title' => 'Якорный болт',
            'category_id' => $category->id,
            'cost_price' => 100000,
            'markup' => 50000,
        ]);

        $response = $this->getJson(route('goods', [
            'search' => 'Якорный',
            'page' => 1,
        ]), [
            'X-Requested-With' => 'XMLHttpRequest',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'current_page' => 1,
                'has_more' => false,
                'total' => 1,
            ]);

        $this->assertStringContainsString('Якорный болт', $response->json('html'));
    }

    public function test_guest_is_redirected_to_login()
    {
        $this->app['auth']->guard()->logout();

        $response = $this->get(route('goods'));

        $response->assertRedirect(route('login'));
    }

    // ---------- store() ----------

    protected function validPayload(array $overrides = []): array
    {
        $category = Category::create(['title' => 'Кузовные']);
        $warehouse = Warehouse::create(['title' => 'Склад №1']);

        return array_merge([
            'title' => 'Крыло переднее',
            'category_id' => $category->id,
            'cost_price' => 200000,
            'markup' => 100000,
            'warehouse_id' => $warehouse->id,
            'quantity' => 5,
        ], $overrides);
    }

    public function test_store_creates_product_and_redirects()
    {
        $response = $this->post(route('products.store'), $this->validPayload());

        // Диагностика: если тут упадёт — значит форма не прошла валидацию, ниже будет видно, на каком поле
        $response->assertSessionDoesntHaveErrors();
        $response->assertRedirect(); // ProductController@store делает back(), а не redirect()->route()
        $response->assertSessionHas('success', 'Товар добавлен');

        $this->assertDatabaseHas('products', [
            'title' => 'Крыло переднее',
        ]);
    }

    public function test_store_strips_spaces_from_numeric_fields()
    {
        // prepareForValidation() должен убрать пробелы: "200 000" -> "200000"
        $payload = $this->validPayload([
            'cost_price' => '200 000',
            'markup' => '100 000',
            'quantity' => '5',
        ]);

        $response = $this->post(route('products.store'), $payload);

        $response->assertSessionDoesntHaveErrors();
        $response->assertRedirect(); // ProductController@store делает back(), а не redirect()->route()

        $this->assertDatabaseHas('products', [
            'title' => 'Крыло переднее',
            'cost_price' => 200000,
            'markup' => 100000,
        ]);
    }

    public function test_store_creates_stock_quantity_on_selected_warehouse()
    {
        $payload = $this->validPayload(['quantity' => 7]);

        $response = $this->post(route('products.store'), $payload);

        $response->assertSessionDoesntHaveErrors();
        $response->assertRedirect(); // ProductController@store делает back(), а не redirect()->route()

        $product = \App\Models\Product::where('title', 'Крыло переднее')->firstOrFail();

        $this->assertDatabaseHas('quantities', [
            'product_id' => $product->id,
            'warehouse_id' => $payload['warehouse_id'],
            'quantity' => 7,
        ]);
    }

    public function test_store_accepts_optional_nullable_fields()
    {
        $car = Car::create(['title' => 'Cobalt']);
        $unit = Unit::create(['title' => 'шт']);
        $position = Position::create(['title' => 'Левое']);
        $color = Color::create(['title' => 'Белый']);

        $payload = $this->validPayload([
            'car_id' => $car->id,
            'unit_id' => $unit->id,
            'position_id' => $position->id,
            'color_id' => $color->id,
        ]);

        $response = $this->post(route('products.store'), $payload);

        $response->assertSessionDoesntHaveErrors();
        $response->assertRedirect(); // ProductController@store делает back(), а не redirect()->route()

        $this->assertDatabaseHas('products', [
            'title' => 'Крыло переднее',
            'car_id' => $car->id,
            'unit_id' => $unit->id,
            'position_id' => $position->id,
            'color_id' => $color->id,
        ]);
    }

    public function test_store_uploads_image_to_public_disk()
    {
        Storage::fake('public');

        $payload = $this->validPayload([
            'image' => UploadedFile::fake()->image('part.jpg'),
        ]);

        $response = $this->post(route('products.store'), $payload);

        $response->assertSessionDoesntHaveErrors();
        $response->assertRedirect(); // ProductController@store делает back(), а не redirect()->route()

        $product = \App\Models\Product::where('title', 'Крыло переднее')->firstOrFail();

        $this->assertNotNull($product->image);
        Storage::disk('public')->assertExists($product->image);
    }

    public function test_store_fails_validation_when_required_fields_missing()
    {
        $response = $this->post(route('products.store'), []);

        $response->assertSessionHasErrors([
            'title',
            'category_id',
            'cost_price',
            'markup',
            'warehouse_id',
            'quantity',
        ]);
    }

    public function test_store_fails_validation_when_category_does_not_exist()
    {
        $payload = $this->validPayload(['category_id' => 999999]);

        $response = $this->post(route('products.store'), $payload);

        $response->assertSessionHasErrors('category_id');
    }

    public function test_store_fails_validation_when_cost_price_is_negative()
    {
        $payload = $this->validPayload(['cost_price' => -100]);

        $response = $this->post(route('products.store'), $payload);

        $response->assertSessionHasErrors('cost_price');
    }

    public function test_store_fails_validation_with_custom_russian_message()
    {
        $response = $this->post(route('products.store'), []);

        $response->assertSessionHasErrors('title');
        $errors = session('errors');
        $this->assertEquals('Название товара обязательно', $errors->first('title'));
    }
}