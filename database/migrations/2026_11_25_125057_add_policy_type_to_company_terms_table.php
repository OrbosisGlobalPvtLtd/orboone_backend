<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('company_terms')) {
            Schema::table('company_terms', function (Blueprint $table) {
                if (!Schema::hasColumn('company_terms', 'policy_type')) {
                    $table->string('policy_type', 30)->default('full_time')->after('id')->index();
                }
            });

            // Update existing records to full_time
            DB::table('company_terms')
                ->whereNull('policy_type')
                ->orWhere('policy_type', '')
                ->update(['policy_type' => 'full_time']);

            // Safely drop version unique index and add composite unique (policy_type + version)
            try {
                Schema::table('company_terms', function (Blueprint $table) {
                    $table->dropUnique(['version']);
                });
            } catch (\Throwable $e) {
                // Ignore if unique index has different name
            }

            try {
                Schema::table('company_terms', function (Blueprint $table) {
                    $table->unique(['policy_type', 'version'], 'company_terms_policy_version_unique');
                });
            } catch (\Throwable $e) {
                // Ignore if already created
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('company_terms')) {
            try {
                Schema::table('company_terms', function (Blueprint $table) {
                    $table->dropUnique('company_terms_policy_version_unique');
                });
            } catch (\Throwable $e) {}

            Schema::table('company_terms', function (Blueprint $table) {
                if (Schema::hasColumn('company_terms', 'policy_type')) {
                    $table->dropColumn('policy_type');
                }
            });
        }
    }
};
