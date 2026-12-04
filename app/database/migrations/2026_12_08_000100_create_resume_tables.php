<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resumes', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->string('tags', 255)->nullable();
            $table->string('note', 500)->nullable();
            $table->string('file_path', 150);          // private disk, never a public URL
            $table->string('original_name', 150);
            $table->unsignedInteger('size');
            $table->boolean('is_live')->default(false);
            $table->timestamps();
        });

        // One row per event. The "requested" row also carries the (hashed) link token.
        Schema::create('resume_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resume_id')->nullable()->constrained()->nullOnDelete();
            $table->string('resume_title', 150);       // kept even if the file is deleted later
            $table->string('email', 150)->index();
            $table->string('event', 20)->index();
            $table->string('mode', 10);
            $table->string('page', 100)->nullable();   // sub-portfolio page link name; null = main site
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->string('token_hash', 64)->nullable()->index();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });

        Schema::table('portfolio_pages', function (Blueprint $table) {
            $table->foreignId('resume_id')->nullable()->constrained()->nullOnDelete(); // null = the live resume
        });
    }

    public function down(): void
    {
        Schema::table('portfolio_pages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('resume_id');
        });
        Schema::dropIfExists('resume_logs');
        Schema::dropIfExists('resumes');
    }
};
