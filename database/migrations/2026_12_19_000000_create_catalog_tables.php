<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('genres', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('animes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug')->unique();

            // External references, never used as our own keys.
            $table->unsignedInteger('anilist_id')->unique();
            $table->string('imdb_id', 12)->nullable()->index();

            $table->string('title');
            $table->string('title_english')->nullable();
            $table->string('title_native')->nullable();
            $table->text('synopsis')->nullable();
            $table->string('studio')->nullable();
            $table->string('cover_url')->nullable();
            $table->string('banner_url')->nullable();
            $table->char('color', 7)->nullable();
            $table->string('trailer_youtube_id', 20)->nullable();
            $table->json('streaming_links')->nullable();

            $table->string('format', 20)->nullable()->index();
            $table->string('status', 20)->nullable()->index();
            $table->string('season', 10)->nullable();
            $table->unsignedSmallInteger('season_year')->nullable()->index();
            $table->unsignedSmallInteger('episodes_total')->nullable();
            $table->unsignedSmallInteger('duration')->nullable();

            $table->unsignedInteger('popularity')->default(0)->index();
            $table->unsignedTinyInteger('anilist_score')->nullable();
            $table->decimal('imdb_rating', 3, 1)->nullable()->index();
            $table->unsignedInteger('imdb_votes')->nullable();

            $table->dateTime('next_airing_at')->nullable()->index();
            $table->unsignedSmallInteger('next_airing_episode')->nullable();

            $table->boolean('is_published')->default(true)->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->dateTime('synced_at')->nullable();
            $table->dateTime('imdb_checked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('anime_genre', function (Blueprint $table) {
            $table->foreignUuid('anime_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('genre_id')->constrained()->cascadeOnDelete();
            $table->primary(['anime_id', 'genre_id']);
        });

        Schema::create('episodes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('anime_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('number');
            $table->string('title')->nullable();
            $table->string('provider', 20);
            $table->string('source', 500);
            $table->string('credit')->nullable();
            $table->timestamps();

            $table->unique(['anime_id', 'number']);
            $table->index(['provider', 'source']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('episodes');
        Schema::dropIfExists('anime_genre');
        Schema::dropIfExists('animes');
        Schema::dropIfExists('genres');
    }
};
