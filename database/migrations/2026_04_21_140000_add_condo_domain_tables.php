<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('condo_assembly_events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->dateTime('starts_at');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->boolean('is_delinquent')->default(false)->after('name');
        });

        Schema::table('live_polls', function (Blueprint $table) {
            $table->foreignId('assembly_event_id')
                ->nullable()
                ->after('created_by')
                ->constrained('condo_assembly_events')
                ->nullOnDelete();
        });

        Schema::create('department_fines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->text('reason');
            $table->decimal('amount', 10, 2)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('maintenance_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->date('period');
            $table->decimal('amount', 10, 2);
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['department_id', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_charges');
        Schema::dropIfExists('department_fines');

        Schema::table('live_polls', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assembly_event_id');
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->dropColumn('is_delinquent');
        });

        Schema::dropIfExists('condo_assembly_events');
    }
};
