<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Saved results of the free AI visibility check (/ai-visibility-check), so a visitor can come back
 * to /ai-visibility-check/{id} and a review request can point at it. Results without a review
 * request are deleted after config('ai-visibility-check.keep_days') by aivis:prune.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::defaultStringLength(191);

        Schema::create('ai_visibility_checks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('url', 255);
            $table->string('domain', 191)->index();
            $table->string('business_name', 150)->nullable();   // read from the site, or corrected by the visitor
            $table->string('service', 100)->nullable();
            $table->string('area', 100)->nullable();
            $table->json('result');
            $table->unsignedTinyInteger('score')->nullable();
            $table->unsignedTinyInteger('speed')->nullable();      // mobile PageSpeed score, from the visitor's browser
            $table->string('lead_id', 20)->nullable()->index();    // set when they ask for a review
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_visibility_checks');
    }
};
