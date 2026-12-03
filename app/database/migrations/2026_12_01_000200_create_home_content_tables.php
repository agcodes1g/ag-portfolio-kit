<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Home page content storage.
 *
 *   place_options  = one row per content SLOT (space_identifier = the slot key in config/home_sections.php)
 *   page_displays  = the actual content rows for a slot, per locale
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('place_options', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('description')->nullable();            // varchar(191): trim long help text (seeder does)
            $table->string('space_identifier')->nullable()->index(); // slot key
            $table->string('type')->default('single');            // single | collection
            $table->string('accepts')->default('both');           // text | rich_text | link | image | collection
            $table->boolean('is_system')->default(true);
            $table->timestamps();
        });

        Schema::create('page_displays', function (Blueprint $table) {
            $table->id();
            $table->text('heading');                              // text value, or link label. NOT NULL: controller writes '' for image/body rows
            $table->string('image_name')->nullable();             // path on the public disk
            $table->text('details')->nullable();                  // body text, link URL, or repeater column
            $table->string('status')->default('active');          // active | inactive (| draft)
            $table->string('locale', 5)->default('en')->index();
            $table->text('description')->nullable();
            $table->foreignId('place_option_id')->constrained('place_options')->onDelete('cascade');
            $table->timestamps();

            $table->index(['place_option_id', 'locale', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_displays');
        Schema::dropIfExists('place_options');
    }
};
