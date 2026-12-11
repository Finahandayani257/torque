<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pembayaran servis: boleh dicicil (uang muka, pelunasan). Status servis memakai
        // kolom services.status yang sudah ada: waiting | working | done | canceled.
        Schema::create('service_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('method', 10)->default('cash'); // cash | transfer | qris
            $table->timestamp('paid_at')->useCurrent();
            $table->timestamps();

            $table->index('paid_at');
        });

        // Servis lama yang sudah selesai dianggap lunas (tunai), supaya data lama tidak jadi "belum bayar".
        $total = '(s.labor_fee + COALESCE((SELECT SUM(si.quantity * si.unit_price) FROM service_items si WHERE si.service_id = s.id), 0))';
        DB::statement(
            "INSERT INTO service_payments (service_id, user_id, amount, method, paid_at, created_at, updated_at)
             SELECT s.id, s.user_id, {$total}, 'cash', s.created_at, s.created_at, s.created_at
             FROM services s
             WHERE s.status = 'done' AND {$total} > 0"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('service_payments');
    }
};
