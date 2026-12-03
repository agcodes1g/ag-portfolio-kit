<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Per-row icon choice for cards and buttons (see App\Support\Icons). Adds one empty column; no data is changed. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('page_displays', 'icon')) {
            Schema::table('page_displays', function (Blueprint $table) {
                $table->string('icon', 60)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('page_displays', 'icon')) {
            Schema::table('page_displays', function (Blueprint $table) {
                $table->dropColumn('icon');
            });
        }
    }
};
