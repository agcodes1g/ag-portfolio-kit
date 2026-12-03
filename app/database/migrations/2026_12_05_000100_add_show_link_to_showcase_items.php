<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('showcase_items', function (Blueprint $table) {
            // The "visit the live app" button on the cards and the detail page. Off = hidden, the URL is kept.
            $table->boolean('show_link')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('showcase_items', function (Blueprint $table) {
            $table->dropColumn('show_link');
        });
    }
};
