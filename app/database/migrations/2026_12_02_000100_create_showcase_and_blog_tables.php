<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Showcase (apps/websites you built) and Blog.
 * Every content row has a `status` (draft|published) and AI "mirror" columns:
 *   ai_draft  = JSON with the same field names as the live columns (AI writes ONLY here)
 *   ai_status = null | pending | approved | rejected
 * The public site reads live columns only. Approving copies ai_draft into the live columns.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('showcase_items', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('summary')->nullable();      // short card text
            $table->text('body')->nullable();         // longer write-up (Markdown, html stripped)
            $table->string('url', 500)->nullable();   // link to the live app / website
            $table->string('url_label', 60)->nullable(); // button text, default "Visit"
            $table->string('status', 12)->default('draft')->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->json('ai_draft')->nullable();
            $table->string('ai_status', 12)->nullable()->index();
            $table->timestamps();
        });

        Schema::create('showcase_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('showcase_item_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('alt')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('topics', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('slug', 100)->unique();
            $table->timestamps();
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('excerpt')->nullable();
            $table->longText('body')->nullable();     // Markdown, html stripped on render
            $table->string('cover_image')->nullable();
            $table->string('status', 12)->default('draft')->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->json('ai_draft')->nullable();
            $table->string('ai_status', 12)->nullable()->index();
            $table->timestamps();
        });

        Schema::create('post_topic', function (Blueprint $table) {
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('topic_id')->constrained()->cascadeOnDelete();
            $table->primary(['post_id', 'topic_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_topic');
        Schema::dropIfExists('posts');
        Schema::dropIfExists('topics');
        Schema::dropIfExists('showcase_images');
        Schema::dropIfExists('showcase_items');
    }
};
