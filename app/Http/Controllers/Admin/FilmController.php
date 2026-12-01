<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Country;
use App\Models\Film;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FilmController extends Controller
{
    public function index(Request $request): View
    {
        $countryId = $request->get('country_id');
        $categoryId = $request->get('category_id');

        $films = Film::with(['country', 'categories'])
            ->when($countryId, function ($query) use ($countryId) {
                $query->where('country_id', $countryId);
            })
            ->when($categoryId, function ($query) use ($categoryId) {
                $query->whereHas('categories', function ($q) use ($categoryId) {
                    $q->where('categories.id', $categoryId);
                });
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $countries = Country::orderBy('name')->get();
        $categories = Category::orderBy('name')->get();

        return view('admin.films.index', compact(
            'films',
            'countries',
            'categories',
            'countryId',
            'categoryId'
        ));
    }

    public function create(): View
    {
        $countries = Country::orderBy('name')->get();
        $categories = Category::orderBy('name')->get();

        return view('admin.films.form', compact('countries', 'categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'country_id' => ['required', 'integer', 'exists:countries,id'],
            'duration' => ['required', 'integer', 'min:1', 'max:65535'],
            'year_of_issue' => ['required', 'integer', 'min:1901', 'max:' . date('Y')],
            'age' => ['required', 'integer', 'min:0', 'max:255'],
            'link_img' => ['nullable', 'string', 'max:255'],
            'link_kinopoisk' => ['nullable', 'string', 'max:255'],
            'link_video' => ['required', 'string', 'max:255'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['integer', 'exists:categories,id'],
        ]);

        $film = Film::create($data);
        $film->categories()->sync($data['categories'] ?? []);

        return redirect()
            ->route('admin.films.index')
            ->with('success', 'Фильм добавлен.');
    }

    public function edit(Film $film): View
    {
        $film->load('categories');
        $countries = Country::orderBy('name')->get();
        $categories = Category::orderBy('name')->get();

        return view('admin.films.form', compact('film', 'countries', 'categories'));
    }

    public function update(Request $request, Film $film): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'country_id' => ['required', 'integer', 'exists:countries,id'],
            'duration' => ['required', 'integer', 'min:1', 'max:65535'],
            'year_of_issue' => ['required', 'integer', 'min:1901', 'max:' . date('Y')],
            'age' => ['required', 'integer', 'min:0', 'max:255'],
            'link_img' => ['nullable', 'string', 'max:255'],
            'link_kinopoisk' => ['nullable', 'string', 'max:255'],
            'link_video' => ['required', 'string', 'max:255'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['integer', 'exists:categories,id'],
        ]);

        $film->update($data);
        $film->categories()->sync($data['categories'] ?? []);

        return redirect()
            ->route('admin.films.index')
            ->with('success', 'Фильм обновлён.');
    }

    public function destroy(Film $film): RedirectResponse
    {
        $film->categories()->detach();
        $film->delete();

        return redirect()
            ->route('admin.films.index')
            ->with('success', 'Фильм удалён.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:films,id'],
        ]);

        $films = Film::whereIn('id', $data['ids'])->get();

        foreach ($films as $film) {
            $film->categories()->detach();
            $film->delete();
        }

        return redirect()
            ->route('admin.films.index')
            ->with('success', 'Выбранные фильмы удалены.');
    }
}