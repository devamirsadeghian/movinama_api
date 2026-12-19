<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('movies', function (Blueprint $table) {
            $table->id();

            $table->string('title_fa');
            $table->string('title_en');
            $table->string('slug')->unique();

            $table->longText('description')->nullable();

            $table->string('poster')->nullable();
            $table->string('backdrop')->nullable();
            $table->string('trailer_url')->nullable();

            $table->string('video_url')->nullable();

            $table->unsignedSmallInteger('release_year')->nullable();
            $table->unsignedSmallInteger('duration')->nullable();

            $table->string('imdb_id', 20)->nullable()->unique();
            $table->decimal('imdb_rating', 3, 1)->nullable();

            $table->string('age_rating', 20)->nullable();

            $table->string('status', 20)->default(\App\Enums\MovieStatus::draft->value);
            $table->boolean('is_featured')->default(false);

            $table->unsignedBigInteger('views_count')->default(0);

            $table->foreignId('director_id')->nullable()->constrained('directors')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('movies');
    }
};
