<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Film;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReviewController extends Controller
{
    public function filmReviews(int $filmId): JsonResponse
    {
        $film = Film::find($filmId);

        if (! $film) {
            return response()->json([
                'message' => 'Film not found',
            ], 404);
        }

        $reviews = Review::query()
            ->with('user')
            ->where('film_id', $film->id)
            ->where('is_approved', 1)
            ->orderBy('id')
            ->get()
            ->map(fn (Review $review) => [
                'id' => $review->id,
                'user' => $review->user ? [
                    'id' => $review->user->id,
                    'fio' => $review->user->fio,
                ] : null,
                'message' => $review->message,
                'created_at' => $review->created_at?->utc()->format('Y-m-d\TH:i:s.000\Z'),
            ])
            ->values();

        return response()->json([
            'reviews' => $reviews,
        ], 200);
    }

    public function store(Request $request, int $userId): JsonResponse
    {
        $user = User::find($userId);

        if (! $user) {
            return response()->json([
                'message' => 'User not found',
            ], 404);
        }

        $validated = $request->validate([
            'film_id' => ['required', 'integer', 'exists:films,id'],
            'message' => ['required', 'string', 'min:4', 'max:1024'],
        ]);

        $review = Review::create([
            'film_id' => $validated['film_id'],
            'user_id' => $user->id,
            'message' => $validated['message'],
            'is_approved' => 0,
        ]);

        $review->load('film');

        return response()->json([
            'id' => $review->id,
            'film' => $review->film ? [
                'id' => $review->film->id,
                'name' => $review->film->name,
            ] : null,
            'message' => $review->message,
            'is_approved' => (int) $review->is_approved,
            'created_at' => $review->created_at?->utc()->format('Y-m-d\TH:i:s.000\Z'),
        ], 201);
    }

    public function userReviews(int $userId): JsonResponse
    {
        $user = User::find($userId);

        if (! $user) {
            return response()->json([
                'message' => 'User not found',
            ], 404);
        }

        $reviews = Review::query()
            ->with('film')
            ->where('user_id', $user->id)
            ->orderBy('id')
            ->get()
            ->map(fn (Review $review) => [
                'id' => $review->id,
                'film' => $review->film ? [
                    'id' => $review->film->id,
                    'name' => $review->film->name,
                ] : null,
                'message' => $review->message,
                'is_approved' => (int) $review->is_approved,
                'created_at' => $review->created_at?->utc()->format('Y-m-d\TH:i:s.000\Z'),
            ])
            ->values();

        return response()->json([
            'reviews' => $reviews,
        ], 200);
    }

    public function destroy(int $userId, int $id): JsonResponse|Response
    {
        $user = User::find($userId);

        if (! $user) {
            return response()->json([
                'message' => 'User not found',
            ], 404);
        }

        $review = Review::where('user_id', $user->id)->where('id', $id)->first();

        if (! $review) {
            return response()->json([
                'message' => 'Review not found',
            ], 404);
        }

        $review->delete();

        return response()->noContent(204);
    }
}