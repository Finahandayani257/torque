<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();           // SV-261030-001
            $table->string('customer_name', 100);
            $table->string('customer_phone', 30)->nullable();
            $table->string('vehicle', 80)->nullable();        // mis. Honda Beat 2020
            $table->string('plate', 15)->index();             // dinormalkan huruf besar
            $table->string('complaint', 255)->nullable();     // keluhan / pekerjaan
            $table->unsignedBigInteger('labor_fee')->default(0);
            $table->string('status', 10)->default('done');    // done | canceled
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index('created_at');
        });

        // Harga jual dan harga beli disalin saat servis dibuat, supaya laporan
        // tidak berubah walau harga barang diubah belakangan.
        Schema::create('service_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_name', 120);
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('unit_cost');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_items');
        Schema::dropIfExists('services');
    }
};
