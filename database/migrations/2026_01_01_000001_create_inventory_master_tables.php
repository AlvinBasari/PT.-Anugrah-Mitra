<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('contact_person', 100)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 120)->nullable();
            $table->text('address')->nullable();
            $table->unsignedInteger('lead_time_days')->default(3);
            $table->timestamps();
        });

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 200);
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->string('unit', 50)->default('pcs');
            $table->decimal('purchase_price', 15, 2)->default(0);
            $table->decimal('selling_price', 15, 2)->default(0);
            $table->integer('initial_stock')->default(0);
            $table->integer('current_stock')->default(0);
            $table->integer('min_stock')->default(5);
            // Parameter metode EOQ, ROP, Safety Stock & ABC
            $table->decimal('ordering_cost', 15, 2)->default(50000);
            $table->decimal('holding_cost_percent', 5, 2)->default(10.00);
            $table->unsignedInteger('lead_time_days')->nullable();
            $table->integer('safety_stock')->default(0);
            $table->integer('reorder_point')->default(0);
            $table->integer('eoq_qty')->default(0);
            $table->enum('abc_class', ['A', 'B', 'C'])->nullable();
            $table->string('location', 80)->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['abc_class', 'current_stock']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('categories');
    }
};
