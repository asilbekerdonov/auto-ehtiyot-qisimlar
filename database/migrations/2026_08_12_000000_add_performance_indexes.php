<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Добавление индексов для оптимизации запросов к БД
     */
    public function up(): void
    {
        // Индексы на products table
        Schema::table('products', function (Blueprint $table) {
            // Для поиска товаров по машине
            $table->index('car_id', 'idx_products_car_id');
            
            // Для поиска товаров по категории
            $table->index('category_id', 'idx_products_category_id');
            
            // Для поиска по позиции и цвету (часто вместе)
            $table->index(['position_id', 'color_id'], 'idx_products_position_color');
        });

        // Индексы на quantities table (самая критичная для производительности)
        Schema::table('quantities', function (Blueprint $table) {
            // Для проверки наличия товара на складе (критично!)
            $table->unique(['product_id', 'warehouse_id'], 'unique_product_warehouse');
            
            // Для получения всех товаров на складе
            $table->index('warehouse_id', 'idx_quantities_warehouse_id');
        });

        // Индексы на sale_items table
        Schema::table('sale_items', function (Blueprint $table) {
            // Для получения всех товаров продажи
            $table->index('sale_id', 'idx_sale_items_sale_id');
            
            // Для аналитики по товарам
            $table->index('product_id', 'idx_sale_items_product_id');
            
            // Для информации о складе
            $table->index('warehouse_id', 'idx_sale_items_warehouse_id');
        });

        // Индексы на sales table
        Schema::table('sales', function (Blueprint $table) {
            // Для получения продаж клиента (долгов)
            $table->index('customer_id', 'idx_sales_customer_id');
            
            // Для отчетов по датам
            $table->index('created_at', 'idx_sales_created_at');
            
            // Для статистики
            $table->index('status', 'idx_sales_status');
        });

        // Индексы на customers table
        Schema::table('customers', function (Blueprint $table) {
            // Для быстрого поиска должников
            $table->index('created_at', 'idx_customers_created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('idx_products_car_id');
            $table->dropIndex('idx_products_category_id');
            $table->dropIndex('idx_products_position_color');
        });

        Schema::table('quantities', function (Blueprint $table) {
            $table->dropUnique('unique_product_warehouse');
            $table->dropIndex('idx_quantities_warehouse_id');
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropIndex('idx_sale_items_sale_id');
            $table->dropIndex('idx_sale_items_product_id');
            $table->dropIndex('idx_sale_items_warehouse_id');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropIndex('idx_sales_customer_id');
            $table->dropIndex('idx_sales_created_at');
            $table->dropIndex('idx_sales_status');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex('idx_customers_created_at');
        });
    }
};
