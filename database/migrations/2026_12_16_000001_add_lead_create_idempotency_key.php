<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEX_NAME = 'uq_leads_created_idempotency_key';

    public function up(): void
    {
        if (Schema::hasColumn('leads', 'company_name')) {
            Schema::table('leads', function (Blueprint $table) {
                $table->string('company_name', 200)->change();
            });
        }

        if (! Schema::hasColumn('leads', 'idempotency_key')) {
            Schema::table('leads', function (Blueprint $table) {
                $table->string('idempotency_key', 100)->nullable()->after('created_by');
            });
        }

        if (! Schema::hasIndex('leads', self::INDEX_NAME)) {
            Schema::table('leads', function (Blueprint $table) {
                $table->unique(['created_by', 'idempotency_key'], self::INDEX_NAME);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasIndex('leads', self::INDEX_NAME)) {
            Schema::table('leads', function (Blueprint $table) {
                $table->dropUnique(self::INDEX_NAME);
            });
        }

        if (Schema::hasColumn('leads', 'idempotency_key')) {
            Schema::table('leads', function (Blueprint $table) {
                $table->dropColumn('idempotency_key');
            });
        }

        if (Schema::hasColumn('leads', 'company_name')
            && ! DB::table('leads')->whereRaw('CHAR_LENGTH(company_name) > 180')->exists()) {
            Schema::table('leads', function (Blueprint $table) {
                $table->string('company_name', 180)->change();
            });
        }
    }
};
