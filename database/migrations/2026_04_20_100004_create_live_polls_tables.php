<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('live_polls', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('live_poll_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('live_poll_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->unsignedInteger('votes_count')->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('live_poll_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('live_poll_id')->constrained()->cascadeOnDelete();
            $table->foreignId('live_poll_option_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'live_poll_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_poll_votes');
        Schema::dropIfExists('live_poll_options');
        Schema::dropIfExists('live_polls');
    }
};
