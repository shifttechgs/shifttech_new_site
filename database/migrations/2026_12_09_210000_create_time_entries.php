<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Agency OS, phase 2: time tracking. Each person logs time against a project (and optionally a task);
 * a running timer is an entry with running_since set. People get a cost rate, a bill rate and weekly capacity.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::defaultStringLength(191);

        if (! Schema::hasTable('time_entries')) {
            Schema::create('time_entries', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('job_id', 20)->index();
                $table->unsignedBigInteger('task_id')->nullable()->index();
                $table->date('work_date')->index();
                $table->unsignedInteger('minutes')->default(0);
                $table->boolean('billable')->default(true);
                $table->string('note', 500)->nullable();
                $table->timestamp('running_since')->nullable();   // set while the timer runs
                $table->string('invoice_id', 20)->nullable()->index(); // set once billed (T&M)
                $table->timestamps();
            });
        }

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'cost_rate'))      $table->decimal('cost_rate', 10, 2)->nullable();
            if (! Schema::hasColumn('users', 'bill_rate'))      $table->decimal('bill_rate', 10, 2)->nullable();
            if (! Schema::hasColumn('users', 'capacity_hours')) $table->decimal('capacity_hours', 5, 2)->default(40);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('time_entries');
        Schema::table('users', function (Blueprint $table) {
            foreach (['cost_rate', 'bill_rate', 'capacity_hours'] as $c) {
                if (Schema::hasColumn('users', $c)) $table->dropColumn($c);
            }
        });
    }
};
