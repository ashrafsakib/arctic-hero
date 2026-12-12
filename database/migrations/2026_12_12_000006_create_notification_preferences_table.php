<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->boolean('email_confirmations')->default(true);
            $table->boolean('driver_assigned_alert')->default(true);
            $table->boolean('reminder_24h')->default(true);
            $table->boolean('reminder_1h')->default(true);
            $table->boolean('winter_route_advisories')->default(true);
            $table->string('preferred_channel', 40)->default('email_and_in_app');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_preferences');
    }
};
