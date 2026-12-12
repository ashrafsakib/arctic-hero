<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone', 40);
            $table->string('license_number', 80)->unique();
            $table->date('license_expires_at');
            $table->string('status', 30)->default('available')->index();
            $table->string('shift_zone')->nullable();
            $table->string('languages')->nullable();
            $table->string('emergency_contact')->nullable();
            $table->decimal('rating', 3, 2)->default(5.00);
            $table->unsignedTinyInteger('on_time_rate')->default(100);
            $table->date('joined_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drivers');
    }
};
