<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Film;
use App\Models\Review;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'filmsCount' => Film::count(),
            'usersCount' => User::count(),
            'categoriesCount' => Category::count(),
            'pendingReviewsCount' => Review::where('is_approved', false)->count(),
        ]);
    }
}
