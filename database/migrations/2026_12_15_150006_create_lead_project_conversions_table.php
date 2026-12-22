<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('lead_project_conversions')) {
            Schema::create('lead_project_conversions', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('lead_id')->unique();
                $table->unsignedBigInteger('project_id')->nullable()->unique();
                $table->string('client_name_snapshot', 180);
                $table->unsignedBigInteger('delivery_head_employee_id');
                $table->text('scope_summary_snapshot')->nullable();
                $table->string('conversion_status', 20)->index();
                $table->unsignedSmallInteger('attempt_count')->default(1);
                $table->text('failure_reason')->nullable();
                $table->unsignedBigInteger('converted_by');
                $table->dateTime('converted_at')->nullable();
                $table->timestamps();

                if (Schema::hasTable('leads')) {
                    $table->foreign('lead_id', 'fk_lead_proj_conv_lead')
                        ->references('id')
                        ->on('leads')
                        ->restrictOnDelete();
                }

                if (Schema::hasTable('projects')) {
                    $table->foreign('project_id', 'fk_lead_proj_conv_project')
                        ->references('id')
                        ->on('projects')
                        ->restrictOnDelete();
                }

                if (Schema::hasTable('employees_new')) {
                    $table->foreign('delivery_head_employee_id', 'fk_lead_proj_conv_dh')
                        ->references('id')
                        ->on('employees_new')
                        ->restrictOnDelete();
                }

                if (Schema::hasTable('users')) {
                    $table->foreign('converted_by', 'fk_lead_proj_conv_user')
                        ->references('id')
                        ->on('users')
                        ->restrictOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_project_conversions');
    }
};

