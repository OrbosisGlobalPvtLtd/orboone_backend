<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('projects', 'source_lead_id')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->unsignedBigInteger('source_lead_id')->nullable()->unique('uq_projects_source_lead_id');
                $table->foreign('source_lead_id', 'fk_projects_source_lead')
                    ->references('id')->on('leads')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('projects', 'source_lead_id')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->dropForeign('fk_projects_source_lead');
                $table->dropUnique('uq_projects_source_lead_id');
                $table->dropColumn('source_lead_id');
            });
        }
    }
};
