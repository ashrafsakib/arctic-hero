<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('route_risk_predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('origin_name')->nullable();
            $table->decimal('origin_lat', 10, 7);
            $table->decimal('origin_lng', 10, 7);
            $table->string('destination_name')->nullable();
            $table->decimal('destination_lat', 10, 7);
            $table->decimal('destination_lng', 10, 7);
            $table->string('time_window', 30)->default('evening');
            $table->string('preference', 30)->default('safest');
            $table->string('source', 30)->default('fallback')->index();
            $table->string('model_version', 80);
            $table->string('recommended_route_id', 80)->nullable();
            $table->unsignedTinyInteger('recommended_risk_score')->default(0);
            $table->unsignedTinyInteger('routes_count')->default(0);
            $table->unsignedInteger('latency_ms')->default(0);
            $table->json('weather_context')->nullable();
            $table->json('routes_payload');
            $table->timestamps();

            $table->index(['created_at', 'source']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('route_risk_predictions');
    }
};
