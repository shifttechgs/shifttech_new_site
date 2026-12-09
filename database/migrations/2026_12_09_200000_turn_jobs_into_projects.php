<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Agency OS, phase 1: jobs become projects.
 * The crm_jobs table stays (invoices, quotes and reports point at job_id), and gains the fields a
 * software project needs. Milestones, tasks and the project team get their own tables.
 * Status values: New = Planned, Scheduled = Starting, InProgress = In build, UAT, OnHold,
 * Completed = Launched, Cancelled.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::defaultStringLength(191);

        Schema::table('crm_jobs', function (Blueprint $table) {
            if (! Schema::hasColumn('crm_jobs', 'project_type'))  $table->string('project_type', 30)->default('Build')->after('job_title');
            if (! Schema::hasColumn('crm_jobs', 'pricing_model')) $table->string('pricing_model', 30)->default('Fixed')->after('project_type');
            if (! Schema::hasColumn('crm_jobs', 'budget_amount')) $table->decimal('budget_amount', 12, 2)->nullable()->after('pricing_model');
            if (! Schema::hasColumn('crm_jobs', 'budget_hours'))  $table->decimal('budget_hours', 8, 2)->nullable()->after('budget_amount');
            if (! Schema::hasColumn('crm_jobs', 'start_date'))    $table->date('start_date')->nullable()->after('budget_hours');
            if (! Schema::hasColumn('crm_jobs', 'target_date'))   $table->date('target_date')->nullable()->after('start_date');
            if (! Schema::hasColumn('crm_jobs', 'launched_at'))   $table->timestamp('launched_at')->nullable()->after('target_date');
            if (! Schema::hasColumn('crm_jobs', 'project_lead_id')) $table->unsignedBigInteger('project_lead_id')->nullable()->after('launched_at');
            if (! Schema::hasColumn('crm_jobs', 'repo_url'))      $table->string('repo_url', 255)->nullable();
            if (! Schema::hasColumn('crm_jobs', 'staging_url'))   $table->string('staging_url', 255)->nullable();
            if (! Schema::hasColumn('crm_jobs', 'live_url'))      $table->string('live_url', 255)->nullable();
        });

        if (! Schema::hasTable('project_milestones')) {
            Schema::create('project_milestones', function (Blueprint $table) {
                $table->id();
                $table->string('job_id', 20)->index();
                $table->string('title', 191);
                $table->text('description')->nullable();
                $table->date('due_date')->nullable();
                $table->decimal('amount', 12, 2)->default(0);          // what this milestone bills
                $table->string('status', 30)->default('Planned');     // Planned, InProgress, Done, SignedOff
                $table->string('signed_off_by', 191)->nullable();
                $table->timestamp('signed_off_at')->nullable();
                $table->string('invoice_id', 20)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('project_tasks')) {
            Schema::create('project_tasks', function (Blueprint $table) {
                $table->id();
                $table->string('job_id', 20)->index();
                $table->unsignedBigInteger('milestone_id')->nullable()->index();
                $table->string('title', 191);
                $table->text('description')->nullable();
                $table->string('status', 30)->default('Todo');        // Backlog, Todo, InProgress, Review, Done
                $table->string('priority', 30)->default('Normal');    // Urgent, High, Normal, Low
                $table->unsignedBigInteger('assignee_id')->nullable();
                $table->decimal('estimate_hours', 6, 2)->nullable();
                $table->date('due_date')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('project_members')) {
            Schema::create('project_members', function (Blueprint $table) {
                $table->id();
                $table->string('job_id', 20)->index();
                $table->unsignedBigInteger('user_id');
                $table->string('role', 60)->nullable();               // e.g. Project lead, Developer, Designer, QA
                $table->decimal('bill_rate', 10, 2)->nullable();
                $table->timestamps();
                $table->unique(['job_id', 'user_id']);
            });
        }

        // existing jobs: give them project dates and a budget from their line items
        DB::table('crm_jobs')->orderBy('id')->each(function ($job) {
            $budget = DB::table('job_items')->where('job_id', $job->job_id)->sum('line_total');
            DB::table('crm_jobs')->where('id', $job->id)->update([
                'start_date'    => $job->start_date ?? substr((string) ($job->job_date_time ?? $job->created_at), 0, 10),
                'budget_amount' => $job->budget_amount ?? ($budget ?: null),
                'launched_at'   => $job->job_status === 'Completed' ? ($job->updated_at ?? now()) : null,
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_members');
        Schema::dropIfExists('project_tasks');
        Schema::dropIfExists('project_milestones');
        Schema::table('crm_jobs', function (Blueprint $table) {
            foreach (['project_type', 'pricing_model', 'budget_amount', 'budget_hours', 'start_date', 'target_date',
                      'launched_at', 'project_lead_id', 'repo_url', 'staging_url', 'live_url'] as $c) {
                if (Schema::hasColumn('crm_jobs', $c)) $table->dropColumn($c);
            }
        });
    }
};
