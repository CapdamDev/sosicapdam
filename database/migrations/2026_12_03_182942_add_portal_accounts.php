<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Optional reporter accounts: people who register to follow their own tickets. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('last_name')->nullable()->after('name');
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('requester_user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('requester_user_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('last_name');
        });
    }
};
