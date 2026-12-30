<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Client discovery (docs/discovery/ARCHITECTURE.md). One discoveries row is one invitation and its
 * answers; reports are kept per version; messages are the emails; events are the audit trail and
 * the funnel numbers.
 *
 * InnoDB is asked for by name: some servers default to MyISAM, which ignores the row lock on submit
 * and the cascading deletes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::defaultStringLength(191);

        Schema::create('discoveries', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->id();
            $table->string('reference', 20)->unique();
            $table->string('business_id', 20)->index();
            $table->string('lead_id', 20)->nullable()->index();
            $table->string('client_id', 20)->nullable()->index();
            $table->string('channel', 30)->default('website');

            // who was invited, as known then
            $table->string('name', 150);
            $table->string('email', 150)->nullable()->index();
            $table->string('company', 150)->nullable();

            // the link: looked up by hash; the encrypted copy lets reminders and staff reuse it
            $table->string('token_hash', 64)->unique();
            $table->text('token_encrypted');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();

            $table->string('status', 20)->default('NotSent')->index();
            $table->unsignedSmallInteger('questionnaire_version');
            $table->json('answers')->nullable();
            $table->json('submission')->nullable();          // questions as worded + answers, frozen on submit
            $table->string('current_screen', 40)->nullable();
            $table->unsignedTinyInteger('progress')->default(0);

            $table->timestamp('invited_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            // staff side
            $table->string('primary_area', 20)->nullable();
            $table->string('offer', 30)->nullable();         // recommended by the report
            $table->string('approved_offer', 30)->nullable(); // chosen by a person
            $table->string('outcome', 20)->nullable();       // qualified | further | nurture | no_fit
            $table->unsignedBigInteger('assigned_to')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('follow_up_at')->nullable();
            $table->timestamp('call_booked_at')->nullable();
            $table->text('notes')->nullable();
            $table->decimal('hourly_cost', 10, 2)->nullable(); // staff-entered, for the labour sum

            // CRM sync state, so a failure is visible and can be retried
            $table->string('crm_state', 20)->default('pending');
            $table->string('crm_error', 191)->nullable();
            $table->timestamps();
        });

        Schema::create('discovery_reports', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->id();
            $table->foreignId('discovery_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('version');
            $table->json('body');
            $table->string('ai_status', 20)->default('off');  // off | pending | done | failed
            $table->json('ai')->nullable();
            $table->string('ai_error', 191)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->unique(['discovery_id', 'version']);
        });

        Schema::create('discovery_messages', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->id();
            $table->foreignId('discovery_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);                       // invitation | reminder_1 | reminder_2 | confirmation | internal
            $table->string('dedupe_key', 60)->unique();       // stops the same email going twice
            $table->string('to', 150);
            $table->string('status', 20)->default('queued');  // queued | sending | sent | failed | skipped
            $table->string('error', 191)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('discovery_events', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->id();
            $table->foreignId('discovery_id')->constrained()->cascadeOnDelete();
            $table->string('name', 40)->index();
            $table->string('screen', 40)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('note', 191)->nullable();          // never answers, names or tokens
            $table->timestamp('created_at')->nullable();
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->string('discovery_status', 20)->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('leads', fn (Blueprint $table) => $table->dropColumn('discovery_status'));
        Schema::dropIfExists('discovery_events');
        Schema::dropIfExists('discovery_messages');
        Schema::dropIfExists('discovery_reports');
        Schema::dropIfExists('discoveries');
    }
};
