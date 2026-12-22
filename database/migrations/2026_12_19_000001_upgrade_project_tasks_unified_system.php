<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('project_tasks')) {
            // Make project_id nullable & expand status enum on MySQL
            if (DB::getDriverName() === 'mysql') {
                try {
                    DB::statement("ALTER TABLE `project_tasks` MODIFY COLUMN `project_id` BIGINT UNSIGNED NULL");
                } catch (\Throwable $e) {}

                try {
                    DB::statement("ALTER TABLE `project_tasks` MODIFY COLUMN `status` ENUM('todo','in_progress','in_review','blocked','completed','cancelled') NOT NULL DEFAULT 'todo'");
                } catch (\Throwable $e) {}
            }

            Schema::table('project_tasks', function (Blueprint $table) {
                if (!Schema::hasColumn('project_tasks', 'task_code')) {
                    $table->string('task_code', 30)->nullable()->unique()->after('id');
                }
                if (!Schema::hasColumn('project_tasks', 'estimated_hours')) {
                    $table->decimal('estimated_hours', 6, 2)->nullable()->after('progress_percentage');
                }
                if (!Schema::hasColumn('project_tasks', 'board_order')) {
                    $table->integer('board_order')->default(0)->after('estimated_hours');
                }
                if (!Schema::hasColumn('project_tasks', 'deleted_at')) {
                    $table->softDeletes();
                }
            });
        }

        if (!Schema::hasTable('project_task_subtasks')) {
            Schema::create('project_task_subtasks', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('project_task_id')->index();
                $table->string('title', 255);
                $table->boolean('is_completed')->default(false)->index();
                $table->unsignedBigInteger('completed_by')->nullable();
                $table->dateTime('completed_at')->nullable();
                $table->integer('sort_order')->default(0);
                $table->timestamps();

                try {
                    $table->foreign('project_task_id')->references('id')->on('project_tasks')->onDelete('cascade');
                } catch (\Throwable $e) {}
            });
        }

        if (!Schema::hasTable('project_task_comments')) {
            Schema::create('project_task_comments', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('project_task_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->text('body');
                $table->timestamps();
                $table->softDeletes();

                try {
                    $table->foreign('project_task_id')->references('id')->on('project_tasks')->onDelete('cascade');
                } catch (\Throwable $e) {}
            });
        }

        if (!Schema::hasTable('project_task_attachments')) {
            Schema::create('project_task_attachments', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('project_task_id')->index();
                $table->unsignedBigInteger('uploaded_by')->nullable();
                $table->string('original_name', 255);
                $table->string('storage_path', 500);
                $table->string('mime_type', 120)->nullable();
                $table->unsignedBigInteger('size_bytes')->default(0);
                $table->timestamps();

                try {
                    $table->foreign('project_task_id')->references('id')->on('project_tasks')->onDelete('cascade');
                } catch (\Throwable $e) {}
            });
        }

        if (!Schema::hasTable('project_task_activities')) {
            Schema::create('project_task_activities', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('project_task_id')->index();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('event_type', 60)->index();
                $table->string('description', 500)->nullable();
                $table->json('old_values_json')->nullable();
                $table->json('new_values_json')->nullable();
                $table->timestamp('created_at')->useCurrent();

                try {
                    $table->foreign('project_task_id')->references('id')->on('project_tasks')->onDelete('cascade');
                } catch (\Throwable $e) {}
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('project_task_activities');
        Schema::dropIfExists('project_task_attachments');
        Schema::dropIfExists('project_task_comments');
        Schema::dropIfExists('project_task_subtasks');

        if (Schema::hasTable('project_tasks')) {
            Schema::table('project_tasks', function (Blueprint $table) {
                foreach (['task_code', 'estimated_hours', 'board_order', 'deleted_at'] as $col) {
                    if (Schema::hasColumn('project_tasks', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};

