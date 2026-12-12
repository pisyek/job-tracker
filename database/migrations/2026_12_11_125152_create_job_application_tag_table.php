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
        Schema::create('job_application_tag', function (Blueprint $table) {
            $table->foreignId('job_application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            // The pair is the key: the same tag cannot be on the same application twice. The key starts
            // with job_application_id, so "tags of these applications" uses it; "applications of this
            // tag" needs its own index on tag_id.
            $table->primary(['job_application_id', 'tag_id']);
            $table->index('tag_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('job_application_tag');
    }
};
