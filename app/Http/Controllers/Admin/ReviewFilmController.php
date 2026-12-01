<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Film;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewFilmController extends Controller
{
    public function index(Request $request): View
    {
        $filmId = $request->get('film_id');
        $film = $filmId ? Film::find($filmId) : null;

        $films = Film::orderBy('name')->get();
        $users = User::orderBy('fio')->get();

        $reviews = Review::with(['film', 'user'])
            ->when($filmId, function ($query) use ($filmId) {
                $query->where('film_id', $filmId);
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.reviews.index', compact('reviews', 'films', 'users', 'film', 'filmId'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'film_id' => ['required', 'integer', 'exists:films,id'],
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'message' => ['required', 'string', 'max:2000'],
            'is_approved' => ['nullable', 'boolean'],
        ]);

        Review::create([
            'film_id' => $data['film_id'],
            'user_id' => $data['user_id'],
            'message' => $data['message'],
            'is_approved' => $request->boolean('is_approved', true) ? 1 : 0,
        ]);

        return back()->with('success', 'Отзыв добавлен.');
    }

    public function approved(Review $review): RedirectResponse
    {
        $review->update([
            'is_approved' => 1,
        ]);

        return back()->with('success', 'Отзыв одобрен.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        $review->delete();

        return back()->with('success', 'Отзыв удалён.');
    }
}