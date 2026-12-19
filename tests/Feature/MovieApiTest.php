<?php

namespace Tests\Feature;

use App\Models\Movie;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Actions\Movie\ListMoviesAction;

class MovieApiTest extends TestCase
{
    use RefreshDatabase;



    // تست دریافت لیست فیلم‌ه
    public function test_movies_api_returns_successful_response(): void
    {
        $movie = Movie::factory()->create();

        $response = $this->getJson('/api/v1/movies');

//        $response->assertOk();   این چی بود

        $response->assertOk()
            ->assertJsonStructure([
                'data',
                'links',
                'meta',
            ])
            ->assertJsonFragment([
                'title_en' => $movie->title_en,
            ]);
    }



    // تست جزئیات یک فیلم
    public function test_movie_details_api_returns_movie_information(): void
    {
        $movie = Movie::factory()->create();

        $director = \App\Models\Director::factory()->create();

        $genre = \App\Models\Genre::factory()->create();

        $actor = \App\Models\Actor::factory()->create();

        $movie->director()->associate($director);
        $movie->save();

        $movie->genres()->attach($genre->id);

        $movie->actors()->attach($actor->id);

        $response = $this->getJson('/api/v1/movies/' . $movie->slug);

        $response->assertOk()
            ->assertJsonPath('data.id', $movie->id)
            ->assertJsonPath('data.title_en', $movie->title_en)
            ->assertJsonPath('data.slug', $movie->slug)
            ->assertJsonPath('data.director.id', $director->id)
            ->assertJsonPath('data.director.name', $director->name)
            ->assertJsonFragment([
                'id' => $genre->id,
            ])
            ->assertJsonFragment([
                'id' => $actor->id,
            ]);
    }



    // تست فیلمی که وجود ندارد (404)
    public function test_movie_details_api_returns_404_for_non_existing_movie(): void
    {
        $response = $this->getJson('/api/v1/movies/non-existing-movie');

        $response->assertNotFound();
    }



    // تست جستجوی فیلم بر اساس عنوان انگلیسی
    public function test_movies_api_can_search_by_english_title(): void
    {
        $movie = Movie::factory()->create([
            'title_en' => 'Interstellar',
            'slug' => 'interstellar',
        ]);

        $response = $this->getJson('/api/v1/movies?search=Interstellar');

        $response->assertOk()
            ->assertJsonFragment([
                'title_en' => 'Interstellar',
            ]);
    }




    // تست جستجوی فیلم بر اساس عنوان فارسی
    public function test_movies_api_can_search_by_persian_title(): void
    {
        $movie = Movie::factory()->create([
            'title_fa' => 'میان ستاره ای',
            'slug' => 'interstellar-persian',
        ]);

        $response = $this->getJson('/api/v1/movies?search=میان');

        $response->assertOk()
            ->assertJsonFragment([
                'title_fa' => 'میان ستاره ای',
            ]);
    }




    // تست فیلتر فیلم‌ها بر اساس ژانر
    public function test_movies_api_can_filter_by_genre(): void
    {
        $genre = \App\Models\Genre::factory()->create([
            'slug' => 'action',
        ]);

        $movie = Movie::factory()->create();

        $movie->genres()->attach($genre->id);

        $response = $this->getJson('/api/v1/movies?genre=action');

        $response->assertOk()
            ->assertJsonFragment([
                'title_en' => $movie->title_en,
            ]);
    }



    // تست فیلتر فیلم‌ها بر اساس سال انتشار
    public function test_movies_api_can_filter_by_year(): void
    {
        $movie = Movie::factory()->create([
            'release_year' => 2014,
        ]);

        Movie::factory()->create([
            'release_year' => 2020,
        ]);

        $response = $this->getJson('/api/v1/movies?year=2014');

        $response->assertOk()
            ->assertJsonFragment([
                'title_en' => $movie->title_en,
            ])
            ->assertJsonMissing([
                'release_year' => 2020,
            ]);
    }



    // تست استفاده هم‌زمان از فیلتر ژانر و سال انتشار
    public function test_movies_api_can_combine_filters(): void
    {
        $genre = \App\Models\Genre::factory()->create([
            'slug' => 'action',
        ]);

        $matchingMovie = Movie::factory()->create([
            'release_year' => 2014,
        ]);

        $matchingMovie->genres()->attach($genre->id);

        Movie::factory()->create([
            'release_year' => 2020,
        ]);

        $response = $this->getJson(
            '/api/v1/movies?genre=action&year=2014'
        );

        $response->assertOk()
            ->assertJsonFragment([
                'title_en' => $matchingMovie->title_en,
            ])
            ->assertJsonMissing([
                'title_en' => Movie::where('release_year', 2020)->first()->title_en,
            ]);
    }




    // تست تعیین تعداد فیلم‌ها در هر صفحه
    public function test_movies_api_respects_per_page_parameter(): void
    {
        Movie::factory()->count(5)->create();

        $response = $this->getJson('/api/v1/movies?per_page=2');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 5);
    }




    // تست رد کردن مقدار نامعتبر برای تعداد فیلم در هر صفحه
    public function test_movies_api_rejects_invalid_per_page(): void
    {
        $response = $this->getJson('/api/v1/movies?per_page=50');

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page']);
    }



    // تست عدم نمایش فیلم‌های منتشرنشده
    public function test_movies_api_does_not_return_unpublished_movies(): void
    {
        $publishedMovie = Movie::factory()->create([
            'status' => \App\Enums\MovieStatus::published->value,
        ]);

        $draftMovie = Movie::factory()->create([
            'status' => \App\Enums\MovieStatus::draft->value,
        ]);

        $response = $this->getJson('/api/v1/movies');

        $response->assertOk()
            ->assertJsonFragment([
                'title_en' => $publishedMovie->title_en,
            ])
            ->assertJsonMissing([
                'title_en' => $draftMovie->title_en,
            ]);
    }



    // تست عدم دسترسی به جزئیات فیلم منتشرنشده
    public function test_movie_details_api_does_not_return_unpublished_movies(): void
    {
        $draftMovie = Movie::factory()->create([
            'status' => \App\Enums\MovieStatus::draft->value,
        ]);

        $response = $this->getJson(
            '/api/v1/movies/' . $draftMovie->slug
        );

        $response->assertNotFound();
    }



    // تست اعتبارسنجی ژانر نامعتبر
    public function test_movies_api_rejects_invalid_genre(): void
    {
        $response = $this->getJson('/api/v1/movies?genre=unknown-genre');

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['genre']);
    }



    // تست عدم نمایش فیلم‌های ژانر غیرفعال
    public function test_movies_api_does_not_filter_by_inactive_genre(): void
    {
        $genre = \App\Models\Genre::factory()->create([
            'slug' => 'inactive-action',
            'is_active' => false,
        ]);

        $movie = Movie::factory()->create();

        $movie->genres()->attach($genre->id);

        $response = $this->getJson(
            '/api/v1/movies?genre=inactive-action'
        );

        $response->assertOk()
            ->assertJsonMissing([
                'title_en' => $movie->title_en,
            ]);
    }



    // تست مرتب ‌سازی فیلم‌ها
    public function test_movies_api_returns_latest_movies_first(): void
    {
        $olderMovie = Movie::factory()->create([
            'created_at' => now()->subDays(2),
        ]);

        $newerMovie = Movie::factory()->create([
            'created_at' => now(),
        ]);

        $response = $this->getJson('/api/v1/movies');

        $response->assertOk()
            ->assertJsonPath('data.0.id', $newerMovie->id)
            ->assertJsonPath('data.1.id', $olderMovie->id);
    }
}
