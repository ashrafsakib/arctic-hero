<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('title');
            $table->string('discount_type', 20)->default('percentage'); // percentage | fixed
            $table->decimal('discount_value', 8, 2);
            $table->decimal('min_fare', 8, 2)->default(0);
            $table->decimal('max_discount', 8, 2)->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('promo_code_id')->nullable()->after('extra_charge')->constrained('promo_codes')->nullOnDelete();
            $table->string('promo_code', 40)->nullable()->after('promo_code_id');
            $table->decimal('discount_amount', 10, 2)->default(0)->after('promo_code');
            $table->string('invoice_number', 50)->nullable()->unique()->after('booking_code');
            $table->timestamp('paid_at')->nullable()->after('payment_status');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropUnique(['invoice_number']);
            $table->dropConstrainedForeignId('promo_code_id');
            $table->dropColumn(['promo_code', 'discount_amount', 'invoice_number', 'paid_at']);
        });

        Schema::dropIfExists('promo_codes');
    }
};
