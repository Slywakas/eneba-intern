<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Which blocks the homepage has, in what order and under what title.
        Schema::create('home_blocks', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique(); // the service that fills the block, see HomeController
            $table->string('layout'); // the component that displays it
            $table->string('title')->nullable();
            $table->string('link')->nullable(); // target of the "Show all" button
            $table->unsignedSmallInteger('position')->index();
            $table->timestamps();
        });

        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('text');
            $table->string('button');
            $table->string('link');
            $table->string('color_from', 7);
            $table->string('color_to', 7);
            $table->unsignedSmallInteger('position')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banners');
        Schema::dropIfExists('home_blocks');
    }
};
