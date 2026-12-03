<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('portfolio_pages', function (Blueprint $table) {
            // When true, this page stays reachable by its link while the site is in Dev or Private mode.
            $table->boolean('bypass_lockdown')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('portfolio_pages', function (Blueprint $table) {
            $table->dropColumn('bypass_lockdown');
        });
    }
};
