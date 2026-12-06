<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\Category;
use App\Models\Position;
use App\Models\Color;
use App\Models\Unit;
use App\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Http\Request;
use App\Services\ProductStockService;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ProductsExport;
class GoodsController extends Controller
{
    public const PER_PAGE = 6;

    protected ProductRepositoryInterface $productRepository;

    public function __construct(ProductRepositoryInterface $productRepository)
    {
        $this->productRepository = $productRepository;
    }

    public function index(Request $request)
    {
        $selectedCategoryId = $request->query('category');
        $selectedCarId = $request->query('car');
        $search = trim((string) $request->query('search', ''));

        // Используем репозиторий для постраничного получения товаров с остатками
        $products = $this->productRepository->paginateWithStock([
            'category_id' => $selectedCategoryId,
            'car_id' => $selectedCarId,
            'search' => $search,
        ], self::PER_PAGE);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'html' => view('partials.goods-products', [
                    'products' => $products,
                    'search' => $search,
                    'deferRender' => $products->currentPage() > 1,
                ])->render(),
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'has_more' => $products->hasMorePages(),
                'next_page' => $products->hasMorePages() ? $products->currentPage() + 1 : null,
                'total' => $products->total(),
            ]);
        }

        $categories = Category::orderBy('title')->get();
        $cars = Car::orderBy('title')->get();
        $units = Unit::orderBy('title')->get();
        $positions = Position::orderBy('id')->get();
        $colors = Color::orderBy('id')->get();

        return view('pages.goods', [
            'categories' => $categories,
            'cars' => $cars,
            'units' => $units,
            'positions' => $positions,
            'colors' => $colors,
            'products' => $products,
            'selectedCategoryId' => $selectedCategoryId,
            'selectedCarId' => $selectedCarId,
            'search' => $search,
        ]);
    }


    public function store(StoreRequest $request, ProductStockService $stockService)
    {
        $data = $request->validated();

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        $product = $stockService->findOrCreateProduct($data);
        $stockService->addStock($product, (int) $data['warehouse_id'], (int) $data['quantity']);

        return redirect()->route('goods')->with('success', 'Товар сохранён');
    }
    public function export()
    {
        return Excel::download(new ProductsExport, 'товары.xlsx');
    }
}