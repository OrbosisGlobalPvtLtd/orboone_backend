<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('project_milestones')) {
            Schema::create('project_milestones', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('project_id')->index();
                $table->string('title', 191);
                $table->enum('type', ['milestone', 'sprint'])->default('milestone');
                $table->text('description')->nullable();
                $table->date('start_date')->nullable();
                $table->date('due_date')->nullable();
                $table->enum('status', ['planned', 'active', 'completed', 'delayed'])->default('planned')->index();
                $table->unsignedTinyInteger('weightage')->default(1);
                $table->integer('sort_order')->default(0);
                $table->dateTime('completed_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();

                try {
                    $table->foreign('project_id')->references('id')->on('projects')->onDelete('cascade');
                } catch (\Throwable $e) {}
            });
        }

        if (Schema::hasTable('project_tasks') && !Schema::hasColumn('project_tasks', 'milestone_id')) {
            Schema::table('project_tasks', function (Blueprint $table) {
                $table->unsignedBigInteger('milestone_id')->nullable()->index()->after('project_team_id');
                try {
                    $table->foreign('milestone_id')->references('id')->on('project_milestones')->onDelete('set null');
                } catch (\Throwable $e) {}
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('project_tasks') && Schema::hasColumn('project_tasks', 'milestone_id')) {
            Schema::table('project_tasks', function (Blueprint $table) {
                try {
                    $table->dropForeign(['milestone_id']);
                } catch (\Throwable $e) {}
                $table->dropColumn('milestone_id');
            });
        }

        Schema::dropIfExists('project_milestones');
    }
};

