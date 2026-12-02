<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Country;
use App\Models\Film;
use App\Models\Gender;
use App\Models\Rating;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KinotowerApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_films_index_and_show_and_404(): void
    {
        $country = Country::create(['name' => 'Pakistan']);
        $genre1 = Category::create(['name' => 'Fantasy']);
        $genre2 = Category::create(['name' => 'Drama']);

        $film = Film::create([
            'name' => 'Black Mirror',
            'country_id' => $country->id,
            'duration' => 150,
            'year_of_issue' => 2010,
            'age' => 18,
            'link_img' => null,
            'link_kinopoisk' => null,
            'link_video' => 'https://www.imdb.com/title/tt2085059/?ref_=ext_shr_lnk',
        ]);
        $film->categories()->sync([$genre1->id, $genre2->id]);

        $res = $this->getJson('/api/v1/films?page=1&size=1&sortBy=name&sortDir=asc&category=' . $genre1->id . '&country=' . $country->id . '&search=Mirror');
        $res->assertStatus(200)
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('page', 1)
            ->assertJsonPath('size', 1)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('films.0.name', 'Black Mirror')
            ->assertJsonPath('films.0.country.name', 'Pakistan');

        $this->getJson('/api/v1/films/' . $film->id)
            ->assertStatus(200)
            ->assertJsonPath('id', $film->id)
            ->assertJsonPath('name', 'Black Mirror');

        $this->getJson('/api/v1/films/999999')
            ->assertStatus(404)
            ->assertJson(['message' => 'Film not found']);
    }

    public function test_categories_countries_genders_and_film_reviews(): void
    {
        $gender = Gender::create(['name' => 'Мужской']);
        $country = Country::create(['name' => 'USA']);
        $parent = Category::create(['name' => 'Action']);
        $child = Category::create(['name' => 'Western', 'parent_id' => $parent->id]);

        $film = Film::create([
            'name' => 'Test Film',
            'country_id' => $country->id,
            'duration' => 100,
            'year_of_issue' => 2022,
            'age' => 16,
            'link_video' => 'https://example.com/v',
        ]);
        $film->categories()->attach($child->id);

        $user = User::create([
            'fio' => 'Ivanov Ivan',
            'email' => 'ivan@example.com',
            'password' => Hash::make('secret123'),
            'birthday' => '2000-01-01',
            'gender_id' => $gender->id,
        ]);

        Review::create([
            'film_id' => $film->id,
            'user_id' => $user->id,
            'message' => 'Approved review',
            'is_approved' => 1,
        ]);

        Review::create([
            'film_id' => $film->id,
            'user_id' => $user->id,
            'message' => 'Pending review',
            'is_approved' => 0,
        ]);

        $this->getJson('/api/v1/categories')
            ->assertStatus(200)
            ->assertJsonPath('categories.1.name', 'Western')
            ->assertJsonPath('categories.1.parentCategory.name', 'Action')
            ->assertJsonPath('categories.1.filmCount', 1);

        $this->getJson('/api/v1/countries')
            ->assertStatus(200)
            ->assertJsonPath('countries.0.name', 'USA')
            ->assertJsonPath('countries.0.filmCount', 1);

        $this->getJson('/api/v1/genders')
            ->assertStatus(200)
            ->assertJsonPath('genders.0.name', 'Мужской');

        $this->getJson('/api/v1/films/' . $film->id . '/reviews')
            ->assertStatus(200)
            ->assertJsonCount(1, 'reviews')
            ->assertJsonPath('reviews.0.message', 'Approved review');

        $this->getJson('/api/v1/films/999999/reviews')
            ->assertStatus(404)
            ->assertJson(['message' => 'Film not found']);
    }

    public function test_auth_signup_signin_signout_and_protected_user_reviews_ratings(): void
    {
        $gender = Gender::create(['name' => 'Мужской']);
        $country = Country::create(['name' => 'UK']);
        $film = Film::create([
            'name' => 'Inception',
            'country_id' => $country->id,
            'duration' => 148,
            'year_of_issue' => 2010,
            'age' => 12,
            'link_video' => 'https://example.com/inception',
        ]);

        // Signup
        $signup = $this->postJson('/api/v1/auth/signup', [
            'fio' => 'Ivanov Ivan',
            'email' => 'ivanov@ivan.kz',
            'password' => 'asdf1234',
            'birthday' => '2006-04-15',
            'gender_id' => $gender->id,
        ]);

        $signup->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('fio', 'Ivanov Ivan');

        $userId = $signup->json('id');

        // Signin invalid
        $this->postJson('/api/v1/auth/signin', [
            'email' => 'ivanov@ivan.kz',
            'password' => 'wrongpass',
        ])->assertStatus(401)
            ->assertJson([
                'status' => 'invalid',
                'message' => 'Wrong email or password',
            ]);

        // Signin valid
        $signin = $this->postJson('/api/v1/auth/signin', [
            'email' => 'ivanov@ivan.kz',
            'password' => 'asdf1234',
        ]);
        $signin->assertStatus(200)->assertJsonPath('status', 'success');
        $token = $signin->json('token');
        $authHeaders = ['Authorization' => 'Bearer ' . $token];

        // User show
        $this->withHeaders($authHeaders)
            ->getJson('/api/v1/users/' . $userId)
            ->assertStatus(200)
            ->assertJsonPath('fio', 'Ivanov Ivan');

        // User update
        $this->withHeaders($authHeaders)
            ->putJson('/api/v1/users', [
                'fio' => 'Ivanov Petr',
                'email' => 'ivanov@ivan.kz',
                'birthday' => '2005-05-05',
                'gender_id' => $gender->id,
            ])
            ->assertStatus(200)
            ->assertJson(['status' => 'success']);

        // Reviews: create, list, delete
        $reviewCreate = $this->withHeaders($authHeaders)
            ->postJson('/api/v1/users/' . $userId . '/reviews', [
                'film_id' => $film->id,
                'message' => 'Very Good!',
            ]);
        $reviewCreate->assertStatus(201)
            ->assertJsonPath('message', 'Very Good!')
            ->assertJsonPath('is_approved', 0);

        $reviewId = $reviewCreate->json('id');

        $this->withHeaders($authHeaders)
            ->getJson('/api/v1/users/' . $userId . '/reviews')
            ->assertStatus(200)
            ->assertJsonCount(1, 'reviews');

        $this->withHeaders($authHeaders)
            ->deleteJson('/api/v1/users/' . $userId . '/reviews/' . $reviewId)
            ->assertStatus(204);

        // Ratings: create, duplicate 401, list, delete
        $ratingCreate = $this->withHeaders($authHeaders)
            ->postJson('/api/v1/users/' . $userId . '/ratings', [
                'film_id' => $film->id,
                'ball' => 5,
            ]);
        $ratingCreate->assertStatus(201)
            ->assertJsonPath('score', 5);

        $ratingId = $ratingCreate->json('id');

        $this->withHeaders($authHeaders)
            ->postJson('/api/v1/users/' . $userId . '/ratings', [
                'film_id' => $film->id,
                'ball' => 4,
            ])
            ->assertStatus(401)
            ->assertJson([
                'status' => 'invalid',
                'message' => 'Score exist',
            ]);

        $this->withHeaders($authHeaders)
            ->getJson('/api/v1/users/' . $userId . '/ratings')
            ->assertStatus(200)
            ->assertJsonPath('ratings.0.score', 5);

        $this->withHeaders($authHeaders)
            ->deleteJson('/api/v1/users/' . $userId . '/ratings/' . $ratingId)
            ->assertStatus(204);

        // Signout
        $this->withHeaders($authHeaders)
            ->postJson('/api/v1/auth/signout')
            ->assertStatus(200)
            ->assertJson(['status' => 'success']);

        // Delete account
        $this->withHeaders($authHeaders)
            ->deleteJson('/api/v1/users')
            ->assertStatus(204);
    }
}