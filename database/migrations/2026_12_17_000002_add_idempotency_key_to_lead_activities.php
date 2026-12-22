<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEX = 'uq_lead_activity_idempotency';

    public function up(): void
    {
        if (! Schema::hasColumn('lead_activities', 'idempotency_key')) {
            Schema::table('lead_activities', function (Blueprint $table) {
                $table->string('idempotency_key', 100)->nullable()->after('created_by');
                $table->unique(['lead_id', 'created_by', 'idempotency_key'], self::INDEX);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('lead_activities', 'idempotency_key')) {
            Schema::table('lead_activities', function (Blueprint $table) {
                $table->dropUnique(self::INDEX);
                $table->dropColumn('idempotency_key');
            });
        }
    }
};
