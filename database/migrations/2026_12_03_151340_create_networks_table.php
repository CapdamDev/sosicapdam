<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('networks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('network_address', 15);
            $table->unsignedTinyInteger('prefix');
            $table->string('gateway', 15)->nullable();
            $table->string('dns_primary', 15)->nullable();
            $table->string('dns_secondary', 15)->nullable();
            $table->unsignedSmallInteger('vlan_id')->nullable();
            $table->string('location')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['network_address', 'prefix']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('networks');
    }
};
