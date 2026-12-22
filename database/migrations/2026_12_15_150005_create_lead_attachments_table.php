<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('lead_attachments')) {
            Schema::create('lead_attachments', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('lead_id')->index();
                $table->string('document_type', 50)->default('general');
                $table->string('title', 180);
                $table->string('file_path', 500);
                $table->string('original_name', 255);
                $table->string('mime_type', 100)->nullable();
                $table->unsignedBigInteger('file_size')->nullable();
                $table->unsignedBigInteger('uploaded_by');
                $table->timestamps();
                $table->softDeletes();

                if (Schema::hasTable('leads')) {
                    $table->foreign('lead_id', 'fk_lead_attachments_lead')
                        ->references('id')
                        ->on('leads')
                        ->restrictOnDelete();
                }

                if (Schema::hasTable('users')) {
                    $table->foreign('uploaded_by', 'fk_lead_attachments_uploaded_by')
                        ->references('id')
                        ->on('users')
                        ->restrictOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_attachments');
    }
};

