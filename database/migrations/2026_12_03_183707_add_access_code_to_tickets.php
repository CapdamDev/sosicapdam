<?php

use App\Models\Ticket;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Private code that, with the folio, lets a reporter add a ticket to their
 * account. Folios are sequential, so the folio alone must not be enough.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->string('access_code', 8)->nullable()->after('folio');
        });

        // Existing tickets get a code too; technicians see it on the ticket page.
        DB::table('tickets')->whereNull('access_code')->orderBy('id')->pluck('id')
            ->each(fn (int $id) => DB::table('tickets')->where('id', $id)->update(['access_code' => Ticket::newAccessCode()]));
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn('access_code');
        });
    }
};
