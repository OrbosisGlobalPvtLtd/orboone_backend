<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('leads')) {
            Schema::create('leads', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('lead_code', 30)->unique();

                // Primary Contact & Company (FRS Required: full_name, company_name)
                $table->string('full_name', 150)->index();
                $table->string('company_name', 180)->index();
                $table->string('designation', 120)->nullable();
                $table->string('email', 191)->nullable();
                $table->string('email_normalized', 191)->nullable()->index();
                $table->string('phone', 30)->nullable();
                $table->string('phone_normalized', 20)->nullable()->index();
                $table->string('alternate_phone', 30)->nullable();
                $table->string('website', 255)->nullable();
                $table->string('industry', 120)->nullable()->index();
                $table->string('city', 100)->nullable();
                $table->string('state', 100)->nullable();
                $table->string('country', 100)->nullable()->default('India');

                // Source & Interest (FRS Required: source, service_interests)
                $table->string('source', 60)->index();
                $table->string('source_detail', 180)->nullable();
                $table->string('creation_method', 30)->default('manual');
                $table->json('service_interests');

                // Pipeline & Qualification
                $table->string('stage', 40)->default('new')->index();
                $table->string('priority', 20)->default('medium')->index();
                $table->decimal('estimated_value', 14, 2)->nullable();
                $table->string('currency', 10)->default('INR');
                $table->date('expected_close_date')->nullable()->index();

                // Ownership & Activity Tracking (FRS Required: owner_employee_id)
                $table->unsignedBigInteger('owner_employee_id')->index();
                $table->timestamp('assigned_at')->nullable();
                $table->dateTime('next_follow_up_at')->nullable()->index();
                $table->dateTime('last_activity_at')->nullable()->index();
                $table->text('requirement_summary')->nullable();

                // Outcome Fields
                $table->string('lost_reason', 60)->nullable();
                $table->text('lost_remarks')->nullable();
                $table->string('on_hold_reason', 255)->nullable();
                $table->date('on_hold_until')->nullable();
                $table->dateTime('won_at')->nullable();
                $table->text('won_remarks')->nullable();
                $table->string('contract_reference', 120)->nullable();

                // Project Conversion Summary
                $table->string('conversion_status', 20)->default('not_converted')->index();
                $table->unsignedBigInteger('converted_project_id')->nullable()->index();
                $table->dateTime('converted_at')->nullable();

                // Concurrency, Archiving & Audit
                $table->unsignedInteger('version')->default(1);
                $table->timestamp('archived_at')->nullable()->index();
                $table->unsignedBigInteger('archived_by')->nullable();
                $table->unsignedBigInteger('created_by');
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index('deleted_at', 'idx_leads_deleted_at');
                $table->index(['owner_employee_id', 'stage', 'archived_at'], 'idx_leads_owner_stage_archived');
                $table->index(['stage', 'expected_close_date'], 'idx_leads_stage_close_date');
                $table->index(['conversion_status', 'stage'], 'idx_leads_conv_status_stage');

                if (Schema::hasTable('employees_new')) {
                    $table->foreign('owner_employee_id', 'fk_leads_owner_employee')
                        ->references('id')
                        ->on('employees_new')
                        ->restrictOnDelete();
                }

                if (Schema::hasTable('projects')) {
                    $table->foreign('converted_project_id', 'fk_leads_converted_project')
                        ->references('id')
                        ->on('projects')
                        ->restrictOnDelete();
                }

                if (Schema::hasTable('users')) {
                    $table->foreign('archived_by', 'fk_leads_archived_by')
                        ->references('id')
                        ->on('users')
                        ->nullOnDelete();

                    $table->foreign('created_by', 'fk_leads_created_by')
                        ->references('id')
                        ->on('users')
                        ->restrictOnDelete();

                    $table->foreign('updated_by', 'fk_leads_updated_by')
                        ->references('id')
                        ->on('users')
                        ->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};

