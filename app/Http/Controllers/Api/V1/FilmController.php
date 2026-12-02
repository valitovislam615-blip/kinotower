<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Film;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FilmController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->query('page', 1));
        $size = max(1, (int) $request->query('size', 10));
        $sortBy = $request->query('sortBy', 'name');
        $sortDir = strtolower((string) $request->query('sortDir', 'asc')) === 'desc' ? 'desc' : 'asc';
        $categoryId = (int) $request->query('category', 0);
        $countryId = (int) $request->query('country', 0);
        $search = $request->query('search');

        if (! in_array($sortBy, ['name', 'year', 'rating'], true)) {
            $sortBy = 'name';
        }

        $query = Film::query()
            ->with(['country', 'categories'])
            ->withAvg('ratings as ratingAvg', 'ball')
            ->withCount('reviews as reviewCount');

        if ($categoryId > 0) {
            $query->whereHas('categories', function ($q) use ($categoryId) {
                $q->where('categories.id', $categoryId);
            });
        }

        if ($countryId > 0) {
            $query->where('country_id', $countryId);
        }

        if ($search !== null && trim((string) $search) !== '') {
            $query->where('name', 'like', '%' . trim((string) $search) . '%');
        }

        if ($sortBy === 'name') {
            $query->orderBy('name', $sortDir);
        } elseif ($sortBy === 'year') {
            $query->orderBy('year_of_issue', $sortDir);
        } elseif ($sortBy === 'rating') {
            $query->orderBy('ratingAvg', $sortDir)->orderBy('id', 'asc');
        }

        $total = (clone $query)->count();
        $items = $query->forPage($page, $size)->get();

        return response()->json([
            'page' => $page,
            'size' => $items->count(),
            'total' => $total,
            'films' => $items->map(fn (Film $film) => $this->formatFilm($film))->values(),
        ], 200);
    }

    public function show(int $id): JsonResponse
    {
        $film = Film::query()
            ->with(['country', 'categories'])
            ->withAvg('ratings as ratingAvg', 'ball')
            ->withCount('reviews as reviewCount')
            ->find($id);

        if (! $film) {
            return response()->json([
                'message' => 'Film not found',
            ], 404);
        }

        return response()->json($this->formatFilm($film), 200);
    }

    private function formatFilm(Film $film): array
    {
        return [
            'id' => $film->id,
            'name' => $film->name,
            'duration' => (int) $film->duration,
            'year_of_issue' => (int) $film->year_of_issue,
            'age' => (int) $film->age,
            'link_img' => $film->link_img,
            'link_kinopoisk' => $film->link_kinopoisk,
            'link_video' => $film->link_video,
            'created_at' => $film->created_at?->utc()->format('Y-m-d\TH:i:s.000\Z'),
            'country' => $film->country ? [
                'id' => $film->country->id,
                'name' => $film->country->name,
            ] : null,
            'categories' => $film->categories->map(fn ($category) => [
                'id' => $category->id,
                'name' => $category->name,
            ])->values(),
            'ratingAvg' => $film->ratingAvg !== null ? round((float) $film->ratingAvg, 2) : 0.0,
            'reviewCount' => (int) ($film->reviewCount ?? 0),
        ];
    }
}