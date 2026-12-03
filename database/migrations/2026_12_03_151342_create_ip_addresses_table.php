<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ip_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('network_id')->constrained()->cascadeOnDelete();
            $table->string('address', 15)->unique();
            // Numeric form of the address, used for correct ordering and range queries.
            $table->unsignedInteger('address_long')->index();
            $table->string('status')->default('available');
            $table->foreignId('equipment_id')->nullable()->constrained('equipment')->nullOnDelete();
            $table->string('hostname')->nullable();
            $table->string('description')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->boolean('last_ping_ok')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ip_addresses');
    }
};
