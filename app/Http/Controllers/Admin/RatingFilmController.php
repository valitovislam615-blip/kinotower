<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Film;
use App\Models\Rating;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RatingFilmController extends Controller
{
    public function index(Request $request): View
    {
        $filmId = $request->get('film_id');
        $film = $filmId ? Film::find($filmId) : null;

        $films = Film::orderBy('name')->get();
        $users = User::orderBy('fio')->get();

        $ratings = Rating::with(['film', 'user'])
            ->when($filmId, function ($query) use ($filmId) {
                $query->where('film_id', $filmId);
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.ratings.index', compact('ratings', 'films', 'users', 'film', 'filmId'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'film_id' => ['required', 'integer', 'exists:films,id'],
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'ball' => ['required', 'numeric', 'min:1', 'max:10'],
        ]);

        Rating::create([
            'film_id' => $data['film_id'],
            'user_id' => $data['user_id'],
            'ball' => $data['ball'],
        ]);

        return back()->with('success', 'Оценка добавлена.');
    }

    public function destroy(Rating $rating): RedirectResponse
    {
        $rating->delete();

        return back()->with('success', 'Оценка удалена.');
    }
}