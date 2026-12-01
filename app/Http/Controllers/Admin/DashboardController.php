<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Country;
use App\Models\Film;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->get('tab', 'main');
        $selectedCategoryId = $request->get('category_id');
        $editCountryId = $request->get('edit_country_id');
        $editCategoryId = $request->get('edit_category_id');

        $filmsQuery = Film::with(['country', 'categories'])->latest('id');

        if ($selectedCategoryId) {
            $filmsQuery->whereHas('categories', function ($q) use ($selectedCategoryId) {
                $q->where('categories.id', $selectedCategoryId);
            });
        }

        $films = $filmsQuery->get();
        $countries = Country::withCount('films')->orderBy('name')->get();
        $editCountry = $editCountryId ? Country::find($editCountryId) : null;

        $categories = Category::with('parent')->withCount('films')->orderBy('name')->get();
        $editCategory = $editCategoryId ? Category::find($editCategoryId) : null;
        $parentCategories = Category::when($editCategory, fn($q) => $q->where('id', '!=', $editCategory->id))
            ->orderBy('name')
            ->get();

        $users = User::with('gender')->latest('id')->get();
        $reviews = Review::with(['film', 'user'])->latest('id')->get();

        return view('admin.dashboard', compact(
            'tab',
            'selectedCategoryId',
            'editCountry',
            'editCategory',
            'parentCategories',
            'films',
            'countries',
            'categories',
            'users',
            'reviews'
        ));
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:categories,name'],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
        ]);

        Category::create($data);

        return redirect()->route('admin.dashboard', ['tab' => 'categories'])
            ->with('success', 'Жанр добавлен.');
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:categories,name,' . $category->id],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id', 'not_in:' . $category->id],
        ]);

        $category->update($data);

        return redirect()->route('admin.dashboard', ['tab' => 'categories'])
            ->with('success', 'Жанр обновлён.');
    }

    public function destroyCategory(Category $category): RedirectResponse
    {
        $category->films()->detach();
        Category::where('parent_id', $category->id)->update(['parent_id' => null]);
        $category->delete();

        return redirect()->route('admin.dashboard', ['tab' => 'categories'])
            ->with('success', 'Жанр удалён.');
    }

    public function storeCountry(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', 'unique:countries,name'],
        ]);

        Country::create($data);

        return redirect()->route('admin.dashboard', ['tab' => 'countries'])
            ->with('success', 'Страна добавлена.');
    }

    public function updateCountry(Request $request, Country $country): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', 'unique:countries,name,' . $country->id],
        ]);

        $country->update($data);

        return redirect()->route('admin.dashboard', ['tab' => 'countries'])
            ->with('success', 'Страна обновлена.');
    }

    public function destroyCountry(Country $country): RedirectResponse
    {
        if ($country->films()->exists()) {
            return redirect()->route('admin.dashboard', ['tab' => 'countries'])
                ->withErrors(['country' => 'Нельзя удалить страну, к которой привязаны фильмы.']);
        }

        $country->delete();

        return redirect()->route('admin.dashboard', ['tab' => 'countries'])
            ->with('success', 'Страна удалена.');
    }

    public function storeFilm(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'country_id' => ['required', 'exists:countries,id'],
            'duration' => ['required', 'integer', 'min:1', 'max:65535'],
            'year_of_issue' => ['required', 'integer', 'min:1901', 'max:' . date('Y')],
            'age' => ['required', 'integer', 'min:0', 'max:255'],
            'link_img' => ['nullable', 'string', 'max:255'],
            'link_kinopoisk' => ['nullable', 'string', 'max:255'],
            'link_video' => ['required', 'string', 'max:255'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['exists:categories,id'],
        ]);

        $film = Film::create($data);
        $film->categories()->sync($data['categories'] ?? []);

        return redirect()->route('admin.dashboard', ['tab' => 'films'])
            ->with('success', 'Фильм добавлен.');
    }

    public function destroyFilm(Film $film): RedirectResponse
    {
        $film->categories()->detach();
        $film->delete();

        return redirect()->route('admin.dashboard', ['tab' => 'films'])
            ->with('success', 'Фильм удалён.');
    }

    public function bulkDestroyFilms(Request $request): RedirectResponse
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

        return redirect()->route('admin.dashboard', ['tab' => 'films'])
            ->with('success', 'Выбранные фильмы удалены.');
    }
}