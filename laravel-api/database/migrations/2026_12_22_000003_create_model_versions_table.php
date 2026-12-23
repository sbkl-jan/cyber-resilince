<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('model_versions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('algorithm', 100);
            $table->string('status', 30);
            $table->string('artifact_path', 500)->nullable();
            $table->json('training_metadata')->nullable();
            $table->json('evaluation_metrics')->nullable();
            $table->timestamp('trained_at')->nullable();
            $table->timestamps();

            $table->index(['name', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('model_versions');
    }
};
