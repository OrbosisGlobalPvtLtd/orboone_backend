<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('lead_follow_ups')) {
            Schema::create('lead_follow_ups', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('lead_id')->index();
                $table->string('title', 200);
                $table->string('follow_up_type', 40)->default('call');
                $table->text('notes')->nullable();
                $table->dateTime('due_at')->index();
                $table->string('priority', 20)->default('medium');
                $table->string('status', 30)->default('pending')->index();
                $table->unsignedSmallInteger('reschedule_count')->default(0);
                $table->dateTime('last_rescheduled_at')->nullable();
                $table->unsignedBigInteger('assignee_employee_id')->nullable()->index();
                $table->dateTime('completed_at')->nullable();
                $table->unsignedBigInteger('completed_by')->nullable();
                $table->text('completion_notes')->nullable();
                $table->dateTime('reminder_sent_at')->nullable()->index();
                $table->dateTime('overdue_notified_at')->nullable();
                $table->unsignedBigInteger('created_by');
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['status', 'due_at'], 'idx_lead_follow_ups_status_due');
                $table->index(['assignee_employee_id', 'status', 'due_at'], 'idx_lead_follow_ups_assignee_status_due');

                if (Schema::hasTable('leads')) {
                    $table->foreign('lead_id', 'fk_lead_follow_ups_lead')
                        ->references('id')
                        ->on('leads')
                        ->restrictOnDelete();
                }

                if (Schema::hasTable('employees_new')) {
                    $table->foreign('assignee_employee_id', 'fk_lead_follow_ups_assignee')
                        ->references('id')
                        ->on('employees_new')
                        ->nullOnDelete();
                }

                if (Schema::hasTable('users')) {
                    $table->foreign('completed_by', 'fk_lead_follow_ups_completed_by')
                        ->references('id')
                        ->on('users')
                        ->nullOnDelete();

                    $table->foreign('created_by', 'fk_lead_follow_ups_created_by')
                        ->references('id')
                        ->on('users')
                        ->restrictOnDelete();

                    $table->foreign('updated_by', 'fk_lead_follow_ups_updated_by')
                        ->references('id')
                        ->on('users')
                        ->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_follow_ups');
    }
};

