<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Sign-in uses a username; email becomes optional (no mail server).
 * Existing users get the part of their email before "@" (with a number
 * appended when two users would get the same one).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable()->after('last_name');
        });

        $taken = [];

        foreach (DB::table('users')->orderBy('id')->get(['id', 'email']) as $user) {
            $base = Str::of(Str::before((string) $user->email, '@'))->lower()->ascii()->replaceMatches('/[^a-z0-9._-]/', '')->limit(40, '')->value();
            $base = strlen($base) >= 3 ? $base : 'usuario'.$user->id;
            $username = $base;

            for ($n = 2; in_array($username, $taken, true); $n++) {
                $username = $base.$n;
            }

            $taken[] = $username;
            DB::table('users')->where('id', $user->id)->update(['username' => $username]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable(false)->unique()->change();
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
