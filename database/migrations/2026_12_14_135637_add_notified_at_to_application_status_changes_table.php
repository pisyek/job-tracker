<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('application_status_changes', function (Blueprint $table) {
            // When the "moved" email went out for this row. Null until then: a retry checks it first.
            $table->timestamp('notified_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('application_status_changes', function (Blueprint $table) {
            $table->dropColumn('notified_at');
        });
    }
};
