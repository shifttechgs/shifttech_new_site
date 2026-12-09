<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The model, the form and the invoice generator all use line_total. A database built from the
// original create migration has the column as total instead: rename it so they match.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('recurring_invoice_items', 'total') && ! Schema::hasColumn('recurring_invoice_items', 'line_total')) {
            Schema::table('recurring_invoice_items', fn (Blueprint $table) => $table->renameColumn('total', 'line_total'));
        }
    }

    public function down(): void {}
};
