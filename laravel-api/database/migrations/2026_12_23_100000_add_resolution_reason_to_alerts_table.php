<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alerts', function (Blueprint $table) {
            $table->text('resolution_reason')->nullable()->after('resolved_at');
            $table->timestamp('closed_at')->nullable()->after('resolution_reason');
        });
    }

    public function down(): void
    {
        Schema::table('alerts', function (Blueprint $table) {
            $table->dropColumn(['resolution_reason', 'closed_at']);
        });
    }
};
