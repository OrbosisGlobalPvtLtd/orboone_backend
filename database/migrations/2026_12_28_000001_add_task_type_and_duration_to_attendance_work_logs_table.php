<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('attendance_work_logs')) {
            Schema::table('attendance_work_logs', function (Blueprint $table) {
                if (!Schema::hasColumn('attendance_work_logs', 'task_type')) {
                    $table->string('task_type', 100)->nullable()->after('work_date');
                }
                if (!Schema::hasColumn('attendance_work_logs', 'duration_minutes')) {
                    $table->unsignedInteger('duration_minutes')->nullable()->default(0)->after('task_type');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('attendance_work_logs')) {
            Schema::table('attendance_work_logs', function (Blueprint $table) {
                if (Schema::hasColumn('attendance_work_logs', 'duration_minutes')) {
                    $table->dropColumn('duration_minutes');
                }
                if (Schema::hasColumn('attendance_work_logs', 'task_type')) {
                    $table->dropColumn('task_type');
                }
            });
        }
    }
};

