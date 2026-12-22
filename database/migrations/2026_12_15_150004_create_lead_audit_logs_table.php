<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('lead_audit_logs')) {
            Schema::create('lead_audit_logs', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('lead_id')->index();
                $table->string('event_type', 50)->index();
                $table->string('from_stage', 40)->nullable();
                $table->string('to_stage', 40)->nullable();
                $table->unsignedBigInteger('from_owner_employee_id')->nullable();
                $table->unsignedBigInteger('to_owner_employee_id')->nullable();
                $table->text('reason')->nullable();
                $table->json('old_values')->nullable();
                $table->json('new_values')->nullable();
                $table->unsignedBigInteger('actor_user_id')->nullable()->index();
                $table->unsignedBigInteger('actor_employee_id')->nullable()->index();
                $table->string('actor_name_snapshot', 150);
                $table->timestamp('created_at')->useCurrent()->index();

                if (Schema::hasTable('leads')) {
                    $table->foreign('lead_id', 'fk_lead_audit_logs_lead')
                        ->references('id')
                        ->on('leads')
                        ->restrictOnDelete();
                }

                if (Schema::hasTable('employees_new')) {
                    $table->foreign('from_owner_employee_id', 'fk_lead_audit_logs_from_owner')
                        ->references('id')
                        ->on('employees_new')
                        ->nullOnDelete();

                    $table->foreign('to_owner_employee_id', 'fk_lead_audit_logs_to_owner')
                        ->references('id')
                        ->on('employees_new')
                        ->nullOnDelete();

                    $table->foreign('actor_employee_id', 'fk_lead_audit_logs_actor_emp')
                        ->references('id')
                        ->on('employees_new')
                        ->nullOnDelete();
                }

                if (Schema::hasTable('users')) {
                    $table->foreign('actor_user_id', 'fk_lead_audit_logs_actor_user')
                        ->references('id')
                        ->on('users')
                        ->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_audit_logs');
    }
};

