<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detection_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('security_event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('model_version_id')->nullable()->constrained()->nullOnDelete();
            $table->string('detection_source', 30);
            $table->string('classification', 50);
            $table->decimal('anomaly_score', 8, 6);
            $table->decimal('confidence', 8, 6)->nullable();
            $table->json('explanation');
            $table->timestamp('detected_at');
            $table->timestamps();

            $table->index(['security_event_id', 'detected_at']);
            $table->index(['detection_source', 'classification']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detection_results');
    }
};
