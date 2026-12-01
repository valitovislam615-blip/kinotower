@extends('layouts.admin')

@section('title', 'Kinotower | Админ-панель')

@section('content')
    @php
        $films = $films ?? \App\Models\Film::with(['country', 'categories'])->latest('id')->get();
        $countries = $countries ?? \App\Models\Country::withCount('films')->orderBy('name')->get();
        $categories = $categories ?? \App\Models\Category::with('parent')->withCount('films')->orderBy('name')->get();
        $users = $users ?? \App\Models\User::withTrashed()->with('gender')->latest('id')->get();
        $reviews = $reviews ?? \App\Models\Review::with(['film', 'user'])->latest('id')->get();
    @endphp

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert"><span>×</span></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0 pl-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row">
        <div class="col-lg-3 col-6">
            <a href="{{ route('admin.films.index') }}" class="small-box bg-info d-block">
                <div class="inner">
                    <h3>{{ $films->count() }}</h3>
                    <p>Фильмы</p>
                </div>
                <div class="icon"><i class="fas fa-film"></i></div>
            </a>
        </div>
        <div class="col-lg-3 col-6">
            <a href="{{ route('admin.categories.index') }}" class="small-box bg-success d-block">
                <div class="inner">
                    <h3>{{ $categories->count() }}</h3>
                    <p>Категории</p>
                </div>
                <div class="icon"><i class="fas fa-tags"></i></div>
            </a>
        </div>
        <div class="col-lg-3 col-6">
            <a href="{{ route('admin.users.index') }}" class="small-box bg-warning d-block">
                <div class="inner">
                    <h3>{{ $users->count() }}</h3>
                    <p>Пользователи</p>
                </div>
                <div class="icon"><i class="fas fa-users"></i></div>
            </a>
        </div>
        <div class="col-lg-3 col-6">
            <a href="{{ route('admin.reviews.index') }}" class="small-box bg-danger d-block">
                <div class="inner">
                    <h3>{{ $reviews->where('is_approved', 0)->count() }}</h3>
                    <p>Отзывы на модерации</p>
                </div>
                <div class="icon"><i class="fas fa-comments"></i></div>
            </a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            Добро пожаловать в админ-панель онлайн-кинотеатра Kinotower! Выбери нужный раздел в боковом меню слева или нажми на карточку сверху.
        </div>
    </div>
@endsection