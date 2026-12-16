<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('warehouses', function (Blueprint $table) {
            $table->id(); $table->string('code', 30)->unique(); $table->string('name');
            $table->string('location')->nullable(); $table->text('description')->nullable();
            $table->boolean('is_active')->default(true); $table->timestamps();
        });
        DB::table('warehouses')->insert([
            'code' => 'MAIN', 'name' => 'Gudang Utama', 'location' => 'Lokasi utama',
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        Schema::create('product_warehouse', function (Blueprint $table) {
            $table->id(); $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('stock')->default(0); $table->unsignedInteger('minimum_stock')->default(0);
            $table->timestamps(); $table->unique(['product_id', 'warehouse_id']);
        });
        $mainWarehouseId = DB::table('warehouses')->where('code', 'MAIN')->value('id');
        DB::table('products')->orderBy('id')->chunk(500, function ($products) use ($mainWarehouseId) {
            foreach ($products as $product) DB::table('product_warehouse')->insert([
                'product_id' => $product->id, 'warehouse_id' => $mainWarehouseId, 'stock' => $product->stock,
                'minimum_stock' => $product->minimum_stock, 'created_at' => now(), 'updated_at' => now(),
            ]);
        });
        Schema::table('stock_ins', fn (Blueprint $table) => $table->foreignId('warehouse_id')->default(1)->after('supplier_id')->constrained()->restrictOnDelete());
        Schema::table('stock_outs', fn (Blueprint $table) => $table->foreignId('warehouse_id')->default(1)->after('transaction_code')->constrained()->restrictOnDelete());
        Schema::create('warehouse_transfers', function (Blueprint $table) {
            $table->id(); $table->string('transaction_code')->unique();
            $table->foreignId('from_warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('to_warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->date('transaction_date'); $table->text('notes')->nullable(); $table->timestamps();
        });
        Schema::create('warehouse_transfer_items', function (Blueprint $table) {
            $table->id(); $table->foreignId('warehouse_transfer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete(); $table->unsignedInteger('quantity');
            $table->timestamps(); $table->unique(['warehouse_transfer_id','product_id']);
        });
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id(); $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->string('type', 20); $table->string('reference_code')->nullable();
            $table->integer('quantity'); $table->unsignedInteger('stock_before'); $table->unsignedInteger('stock_after');
            $table->date('movement_date'); $table->text('notes')->nullable(); $table->timestamps();
            $table->index(['warehouse_id','product_id','movement_date']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('stock_movements'); Schema::dropIfExists('warehouse_transfer_items');
        Schema::dropIfExists('warehouse_transfers'); Schema::table('stock_ins', fn(Blueprint $t) => $t->dropConstrainedForeignId('warehouse_id'));
        Schema::table('stock_outs', fn(Blueprint $t) => $t->dropConstrainedForeignId('warehouse_id'));
        Schema::dropIfExists('product_warehouse'); Schema::dropIfExists('warehouses');
    }
};
