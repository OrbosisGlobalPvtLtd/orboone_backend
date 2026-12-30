<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('project_documents')) {
            Schema::create('project_documents', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('project_id')->index();
                $table->string('category', 40)->default('general')->index();
                $table->string('original_name', 255);
                $table->string('storage_path', 500);
                $table->string('mime_type', 120)->nullable();
                $table->unsignedBigInteger('size_bytes')->default(0);
                $table->unsignedBigInteger('uploaded_by')->nullable();
                $table->timestamps();

                try {
                    $table->foreign('project_id')->references('id')->on('projects')->onDelete('cascade');
                } catch (\Throwable $e) {}
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('project_documents');
    }
};

