<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mail accounts (Hostinger) and the people who use them. One account can be
 * shared by several people (e.g. auxiliarcompras@ by three). Mailbox usage
 * is typed from Hostinger's panel; backups that empty a mailbox are logged.
 * Passwords are deliberately not stored.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mail_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('address')->unique();
            $table->string('display_name')->nullable();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider', 50)->default('Hostinger');
            $table->unsignedInteger('quota_mb')->nullable();
            $table->unsignedInteger('used_mb')->nullable();
            $table->timestamp('usage_checked_at')->nullable();
            $table->timestamp('last_backup_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('mail_account_holders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mail_account_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('position')->nullable();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index('name');
        });

        Schema::create('mail_account_backups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mail_account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('performed_at');
            $table->unsignedInteger('used_before_mb')->nullable();
            $table->unsignedInteger('used_after_mb')->nullable();
            $table->string('location')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_account_backups');
        Schema::dropIfExists('mail_account_holders');
        Schema::dropIfExists('mail_accounts');
    }
};
