<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('security_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('event_id')->unique();
            $table->timestamp('occurred_at');
            $table->string('source_identifier', 255);
            $table->string('category', 50);
            $table->string('source_ip', 45)->nullable();
            $table->text('description')->nullable();
            $table->json('request_metadata')->nullable();
            $table->string('severity', 20);
            $table->string('processing_status', 20)->default('received');
            $table->timestamps();

            $table->index(['category', 'occurred_at']);
            $table->index(['severity', 'occurred_at']);
            $table->index(['processing_status', 'occurred_at']);
        });

        Schema::create('event_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('security_event_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('feature_values');
            $table->string('feature_schema_version', 50);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_features');
        Schema::dropIfExists('security_events');
    }
};
