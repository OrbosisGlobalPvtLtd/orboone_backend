<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('lead_activities')) {
            Schema::create('lead_activities', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('lead_id')->index();
                $table->string('activity_type', 40)->index();
                $table->string('subject', 200);
                $table->text('description')->nullable();
                $table->string('outcome', 80)->nullable();
                $table->string('next_action', 255)->nullable();
                $table->dateTime('activity_at')->index();
                $table->unsignedSmallInteger('duration_minutes')->nullable();
                $table->unsignedBigInteger('employee_id')->nullable();
                $table->unsignedBigInteger('created_by');
                $table->timestamps();
                $table->softDeletes();

                $table->index(['lead_id', 'activity_at'], 'idx_lead_activities_lead_at');

                if (Schema::hasTable('leads')) {
                    $table->foreign('lead_id', 'fk_lead_activities_lead')
                        ->references('id')
                        ->on('leads')
                        ->restrictOnDelete();
                }

                if (Schema::hasTable('employees_new')) {
                    $table->foreign('employee_id', 'fk_lead_activities_employee')
                        ->references('id')
                        ->on('employees_new')
                        ->nullOnDelete();
                }

                if (Schema::hasTable('users')) {
                    $table->foreign('created_by', 'fk_lead_activities_created_by')
                        ->references('id')
                        ->on('users')
                        ->restrictOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_activities');
    }
};

