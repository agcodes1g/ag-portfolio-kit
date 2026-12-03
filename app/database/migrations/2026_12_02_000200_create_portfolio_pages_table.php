<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portfolio_pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug', 100)->unique();
            $table->string('status', 12)->default('draft')->index();   // draft | published
            $table->boolean('show_home_link')->default(false);         // link back to the main home page: OFF by default
            $table->timestamp('expires_at')->nullable();                // optional: page stops resolving after this date
            $table->json('data')->nullable();                           // sections state, appearance, content (see PageSource)
            $table->json('ai_draft')->nullable();                       // AI mirror column (never read by the public page)
            $table->string('ai_status', 12)->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portfolio_pages');
    }
};
