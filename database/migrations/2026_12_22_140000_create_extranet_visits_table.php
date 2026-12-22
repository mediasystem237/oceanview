<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per user, hour and section: enough to tell who opened what and when, and it stays small.
        Schema::create('extranet_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('visited_on')->index();
            $table->unsignedTinyInteger('hour');
            $table->string('section', 40);
            $table->unique(['user_id', 'visited_on', 'hour', 'section']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('extranet_visits');
    }
};
