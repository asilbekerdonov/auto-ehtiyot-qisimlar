<?php

/**
 * Практические примеры оптимизации кода
 * Файл: app/Services/CacheService.php
 * 
 * Используйте эти примеры для вашего проекта
 */

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use App\Models\Category;
use App\Models\Car;
use App\Models\Warehouse;
use App\Models\Unit;
use App\Models\Position;
use App\Models\Color;

class CacheService
{
    // ===== КЭШИРОВАНИЕ СТАТИЧЕСКИХ ДАННЫХ =====

    /**
     * Получить все категории (кэшировать навсегда)
     */
    public static function getCategories()
    {
        return Cache::rememberForever('categories', function () {
            return Category::orderBy('title')->get();
        });
    }

    /**
     * Получить все машины (кэшировать навсегда)
     */
    public static function getCars()
    {
        return Cache::rememberForever('cars', function () {
            return Car::withCount('products')->orderBy('title')->get();
        });
    }

    /**
     * Получить все склады (кэшировать навсегда)
     */
    public static function getWarehouses()
    {
        return Cache::rememberForever('warehouses', function () {
            return Warehouse::orderBy('title')->get();
        });
    }

    /**
     * Получить все единицы измерения
     */
    public static function getUnits()
    {
        return Cache::rememberForever('units', function () {
            return Unit::orderBy('title')->get();
        });
    }

    /**
     * Получить все позиции
     */
    public static function getPositions()
    {
        return Cache::rememberForever('positions', function () {
            return Position::orderBy('title')->get();
        });
    }

    /**
     * Получить все цвета
     */
    public static function getColors()
    {
        return Cache::rememberForever('colors', function () {
            return Color::orderBy('title')->get();
        });
    }

    // ===== КЭШИРОВАНИЕ ДИНАМИЧЕСКИХ ДАННЫХ =====

    /**
     * Кэшировать остатки товара (TTL: 1 час)
     */
    public static function getAvailableQuantity(int $productId, int $warehouseId)
    {
        $cacheKey = "stock.{$productId}.{$warehouseId}";
        
        return Cache::remember($cacheKey, 3600, function () use ($productId, $warehouseId) {
            return \App\Models\Quantity::where('product_id', $productId)
                ->where('warehouse_id', $warehouseId)
                ->value('quantity') ?? 0;
        });
    }

    /**
     * Проверить доступность товара
     */
    public static function isAvailable(int $productId, int $warehouseId, int $quantity): bool
    {
        return self::getAvailableQuantity($productId, $warehouseId) >= $quantity;
    }

    /**
     * Получить все доступные товары для машины (кэш: 30 минут)
     */
    public static function getProductsByCarCached(int $carId)
    {
        $cacheKey = "products.car.{$carId}";
        
        return Cache::remember($cacheKey, 1800, function () use ($carId) {
            return \App\Models\Product::with(['category', 'quantities.warehouse'])
                ->where('car_id', $carId)
                ->orderBy('title')
                ->get();
        });
    }

    // ===== ОЧИСТКА КЭША =====

    /**
     * Очистить кэш категорий (вызвать при создании/обновлении/удалении категории)
     */
    public static function invalidateCategories()
    {
        Cache::forget('categories');
    }

    /**
     * Очистить кэш машин
     */
    public static function invalidateCars()
    {
        Cache::forget('cars');
    }

    /**
     * Очистить кэш складов
     */
    public static function invalidateWarehouses()
    {
        Cache::forget('warehouses');
    }

    /**
     * Очистить кэш товаров машины
     */
    public static function invalidateProductsByCar(int $carId)
    {
        Cache::forget("products.car.{$carId}");
    }

    /**
     * Очистить кэш остатков товара
     */
    public static function invalidateStock(int $productId, int $warehouseId)
    {
        Cache::forget("stock.{$productId}.{$warehouseId}");
    }

    /**
     * Очистить ВСЕ кэши (при критических обновлениях)
     */
    public static function invalidateAll()
    {
        Cache::forget('categories');
        Cache::forget('cars');
        Cache::forget('warehouses');
        Cache::forget('units');
        Cache::forget('positions');
        Cache::forget('colors');
        // Остатки нельзя полностью очистить (слишком много), 
        // очищать по отдельности через invalidateStock()
    }
}
