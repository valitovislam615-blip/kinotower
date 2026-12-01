<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Film;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryFilmController extends Controller
{
    public function index(Film $film): View
    {
        $categories = $film->categories()->orderBy('name')->get();

        return view('admin.films.categories.index', compact('film', 'categories'));
    }

    public function create(Film $film): View
    {
        $assignedIds = $film->categories()->pluck('categories.id');
        $availableCategories = Category::whereNotIn('id', $assignedIds)
            ->orderBy('name')
            ->get();

        return view('admin.films.categories.create', compact('film', 'availableCategories'));
    }

    public function store(Request $request, Film $film): RedirectResponse
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
        ]);

        $film->categories()->syncWithoutDetaching([$data['category_id']]);

        return redirect()
            ->route('admin.films.categories.index', $film)
            ->with('success', 'Жанр добавлен к фильму.');
    }

    public function destroy(Film $film, Category $category): RedirectResponse
    {
        $film->categories()->detach($category->id);

        return redirect()
            ->route('admin.films.categories.index', $film)
            ->with('success', 'Жанр удалён у фильма.');
    }
}