<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('folio')->nullable()->unique();
            $table->string('category');
            $table->string('topic');

            // Filled in by the person reporting (public form, no login).
            $table->string('requester_first_name');
            $table->string('requester_last_name')->nullable();
            $table->string('requester_phone', 50)->nullable();
            $table->string('equipment_reference');
            // Dirección > Departamento: chosen from the catalog, or typed when it's empty / missing.
            $table->foreignId('directorate_id')->nullable()->constrained()->nullOnDelete();
            $table->string('directorate_name')->nullable();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->string('area_name')->nullable();
            $table->text('description');
            $table->string('requester_ip', 45)->nullable();

            // Filled in by technicians.
            $table->string('priority')->nullable();
            $table->string('status')->default('new')->index();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('equipment_id')->nullable()->constrained('equipment')->nullOnDelete();
            $table->text('resolution')->nullable();
            $table->timestamp('taken_at')->nullable();
            $table->timestamp('resolved_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
