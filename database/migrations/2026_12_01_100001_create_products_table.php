<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->index()->constrained('categories')->restrictOnDelete();
            $table->foreignId('subcategory_id')->index()->constrained('subcategories')->restrictOnDelete();
            $table->foreignId('manufacturer_id')->index()->constrained('manufacturers')->restrictOnDelete();
            $table->string('name', 200);
            $table->string('image', 255)->nullable();
            $table->text('composition');
            $table->text('description');
            $table->unsignedInteger('price');
            $table->timestamps();
        });

        Schema::create('stock_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->index()->constrained('products')->cascadeOnDelete();
            $table->foreignId('size_id')->index()->constrained('sizes')->restrictOnDelete();
            $table->unsignedInteger('quantity')->default(0);
            $table->timestamps();

            $table->unique(['product_id', 'size_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_items');
        Schema::dropIfExists('products');
    }
};
