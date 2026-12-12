<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('driver_id')->nullable()->after('vehicle_type_id')->constrained('drivers')->nullOnDelete();
            $table->foreignId('vehicle_id')->nullable()->after('driver_id')->constrained('vehicles')->nullOnDelete();
            $table->string('dispatch_status', 30)->default('unassigned')->after('status')->index();
            $table->timestamp('dispatched_at')->nullable()->after('dispatch_status');
            $table->text('dispatch_notes')->nullable()->after('admin_notes');
            $table->string('selected_route_id', 80)->nullable()->after('distance_km');
            $table->unsignedTinyInteger('estimated_risk_score')->nullable()->after('selected_route_id');
            $table->json('multi_stop_itinerary')->nullable()->after('estimated_risk_score');

            $table->index(['booking_date', 'dispatch_status']);
            $table->index(['driver_id', 'booking_date']);
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->unsignedInteger('odometer_km')->default(0)->after('year');
            $table->unsignedInteger('next_service_km')->nullable()->after('odometer_km');
            $table->date('next_service_date')->nullable()->after('next_service_km');
            $table->string('winter_tires')->nullable()->after('next_service_date');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['booking_date', 'dispatch_status']);
            $table->dropIndex(['driver_id', 'booking_date']);
            $table->dropConstrainedForeignId('driver_id');
            $table->dropConstrainedForeignId('vehicle_id');
            $table->dropColumn([
                'dispatch_status',
                'dispatched_at',
                'dispatch_notes',
                'selected_route_id',
                'estimated_risk_score',
                'multi_stop_itinerary',
            ]);
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn([
                'odometer_km',
                'next_service_km',
                'next_service_date',
                'winter_tires',
            ]);
        });
    }
};
