@extends('layouts.admin')

@section('title', 'Kinotower | Админ-панель')

@section('content')
    @php
        $tab = $tab ?? request()->get('tab', 'main');
        $selectedCategoryId = $selectedCategoryId ?? request()->get('category_id');
        $editCountryId = $editCountryId ?? request()->get('edit_country_id');
        $editCategoryId = $editCategoryId ?? request()->get('edit_category_id');
        $films = $films ?? \App\Models\Film::with(['country', 'categories'])->latest('id')->when($selectedCategoryId, fn($q) => $q->whereHas('categories', fn($c) => $c->where('categories.id', $selectedCategoryId)))->get();
        $countries = $countries ?? \App\Models\Country::withCount('films')->orderBy('name')->get();
        $editCountry = $editCountry ?? ($editCountryId ? \App\Models\Country::find($editCountryId) : null);
        $categories = $categories ?? \App\Models\Category::with('parent')->withCount('films')->orderBy('name')->get();
        $editCategory = $editCategory ?? ($editCategoryId ? \App\Models\Category::find($editCategoryId) : null);
        $parentCategories = $parentCategories ?? \App\Models\Category::when($editCategory, fn($q) => $q->where('id', '!=', $editCategory->id))->orderBy('name')->get();
        $users = $users ?? \App\Models\User::with('gender')->latest('id')->get();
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

    <ul class="nav nav-pills mb-3">
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'main' ? 'active' : '' }}" href="{{ route('admin.dashboard', ['tab' => 'main']) }}">
                <i class="fas fa-tachometer-alt mr-1"></i> Главная
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'films' ? 'active' : '' }}" href="{{ route('admin.dashboard', ['tab' => 'films']) }}">
                <i class="fas fa-film mr-1"></i> Фильмы ({{ $films->count() }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'categories' ? 'active' : '' }}" href="{{ route('admin.dashboard', ['tab' => 'categories']) }}">
                <i class="fas fa-list mr-1"></i> Категории ({{ $categories->count() }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'countries' ? 'active' : '' }}" href="{{ route('admin.dashboard', ['tab' => 'countries']) }}">
                <i class="fas fa-globe mr-1"></i> Страны ({{ $countries->count() }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'users' ? 'active' : '' }}" href="{{ route('admin.dashboard', ['tab' => 'users']) }}">
                <i class="fas fa-users mr-1"></i> Пользователи ({{ $users->count() }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'reviews' ? 'active' : '' }}" href="{{ route('admin.dashboard', ['tab' => 'reviews']) }}">
                <i class="fas fa-comments mr-1"></i> Отзывы ({{ $reviews->count() }})
            </a>
        </li>
    </ul>

    <div class="row">
        <div class="col-lg-3 col-6">
            <a href="{{ route('admin.dashboard', ['tab' => 'films']) }}" class="small-box bg-info d-block">
                <div class="inner">
                    <h3>{{ $films->count() }}</h3>
                    <p>Фильмы</p>
                </div>
                <div class="icon"><i class="fas fa-film"></i></div>
            </a>
        </div>
        <div class="col-lg-3 col-6">
            <a href="{{ route('admin.dashboard', ['tab' => 'categories']) }}" class="small-box bg-success d-block">
                <div class="inner">
                    <h3>{{ $categories->count() }}</h3>
                    <p>Категории</p>
                </div>
                <div class="icon"><i class="fas fa-tags"></i></div>
            </a>
        </div>
        <div class="col-lg-3 col-6">
            <a href="{{ route('admin.dashboard', ['tab' => 'users']) }}" class="small-box bg-warning d-block">
                <div class="inner">
                    <h3>{{ $users->count() }}</h3>
                    <p>Пользователи</p>
                </div>
                <div class="icon"><i class="fas fa-users"></i></div>
            </a>
        </div>
        <div class="col-lg-3 col-6">
            <a href="{{ route('admin.dashboard', ['tab' => 'reviews']) }}" class="small-box bg-danger d-block">
                <div class="inner">
                    <h3>{{ $reviews->where('is_approved', 0)->count() }}</h3>
                    <p>Отзывы на модерации</p>
                </div>
                <div class="icon"><i class="fas fa-comments"></i></div>
            </a>
        </div>
    </div>

    @if ($tab === 'main')
        <div class="card">
            <div class="card-body">
                Добро пожаловать в админ-панель онлайн-кинотеатра Kinotower! Выбери раздел <b>Фильмы</b>, <b>Категории</b> или <b>Страны</b> сверху или нажми на карточку.
            </div>
        </div>
    @endif

    @if ($tab === 'films')
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-plus mr-1"></i> Добавить фильм</h3>
            </div>
            <form action="{{ route('admin.films.store') }}" method="POST">
                @csrf
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label for="name">Название *</label>
                            <input type="text" name="name" id="name" value="{{ old('name') }}" class="form-control" required maxlength="150">
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="country_id">Страна *</label>
                            <select name="country_id" id="country_id" class="form-control" required>
                                <option value="">Выберите страну</option>
                                @foreach ($countries as $country)
                                    <option value="{{ $country->id }}" @selected(old('country_id') == $country->id)>{{ $country->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 form-group">
                            <label for="year_of_issue">Год *</label>
                            <input type="number" name="year_of_issue" id="year_of_issue" value="{{ old('year_of_issue', date('Y')) }}" class="form-control" min="1901" max="{{ date('Y') }}" required>
                        </div>
                        <div class="col-md-2 form-group">
                            <label for="duration">Мин. *</label>
                            <input type="number" name="duration" id="duration" value="{{ old('duration', 90) }}" class="form-control" min="1" max="65535" required>
                        </div>
                        <div class="col-md-1 form-group">
                            <label for="age">0+ *</label>
                            <input type="number" name="age" id="age" value="{{ old('age', 16) }}" class="form-control" min="0" max="255" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label for="link_video">Ссылка на видео *</label>
                            <input type="text" name="link_video" id="link_video" value="{{ old('link_video') }}" class="form-control" required maxlength="255" placeholder="https://...">
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="link_img">Ссылка на постер</label>
                            <input type="text" name="link_img" id="link_img" value="{{ old('link_img') }}" class="form-control" maxlength="255" placeholder="https://...">
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="link_kinopoisk">Ссылка на Кинопоиск</label>
                            <input type="text" name="link_kinopoisk" id="link_kinopoisk" value="{{ old('link_kinopoisk') }}" class="form-control" maxlength="255" placeholder="https://...">
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label>Категории</label>
                        <div class="row">
                            @foreach ($categories as $category)
                                <div class="col-md-3 col-6">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="cat_{{ $category->id }}" name="categories[]" value="{{ $category->id }}" @checked(in_array($category->id, old('categories', [])))>
                                        <label class="custom-control-label" for="cat_{{ $category->id }}">{{ $category->name }}</label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Сохранить фильм</button>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <form method="GET" action="{{ route('admin.dashboard') }}" class="form-inline my-1">
                    <input type="hidden" name="tab" value="films">
                    <label for="filterCategory" class="mr-2">Категория:</label>
                    <select name="category_id" id="filterCategory" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                        <option value="">Все категории</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected($selectedCategoryId == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </form>

                <button type="submit" form="bulkDeleteForm" id="bulkDeleteBtn" class="btn btn-danger btn-sm my-1" disabled
                        onclick="return confirm('Удалить выбранные фильмы?')">
                    <i class="fas fa-trash"></i> Удалить выбранные (<span id="selectedCount">0</span>)
                </button>
            </div>

            <div class="card-body table-responsive p-0">
                <form id="bulkDeleteForm" action="{{ url('/admin/films/bulk-delete') }}" method="POST">
                    @csrf
                    @method('DELETE')
                </form>

                <table class="table table-hover text-nowrap mb-0">
                    <thead>
                    <tr>
                        <th style="width: 40px;"><input type="checkbox" id="selectAll"></th>
                        <th>ID</th>
                        <th>Название</th>
                        <th>Страна</th>
                        <th>Год</th>
                        <th>Мин.</th>
                        <th>Возраст</th>
                        <th>Категории</th>
                        <th style="width: 110px;">Действия</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($films as $film)
                        <tr>
                            <td>
                                <input type="checkbox" name="ids[]" value="{{ $film->id }}" form="bulkDeleteForm" class="film-checkbox">
                            </td>
                            <td>{{ $film->id }}</td>
                            <td>
                                <a href="#" class="open-film-modal"
                                   data-toggle="modal" data-target="#filmModal"
                                   data-name="{{ $film->name }}"
                                   data-country="{{ $film->country->name ?? '—' }}"
                                   data-year="{{ $film->year_of_issue }}"
                                   data-duration="{{ $film->duration }}"
                                   data-age="{{ $film->age }}"
                                   data-img="{{ $film->link_img }}"
                                   data-video="{{ $film->link_video }}"
                                   data-kp="{{ $film->link_kinopoisk }}"
                                   data-categories="{{ $film->categories->pluck('name')->implode(', ') ?: '—' }}">
                                    <strong>{{ $film->name }}</strong>
                                </a>
                            </td>
                            <td>{{ $film->country->name ?? '—' }}</td>
                            <td>{{ $film->year_of_issue }}</td>
                            <td>{{ $film->duration }}</td>
                            <td>{{ $film->age }}+</td>
                            <td>
                                @forelse ($film->categories as $category)
                                    <span class="badge badge-info">{{ $category->name }}</span>
                                @empty
                                    <span class="text-muted">—</span>
                                @endforelse
                            </td>
                            <td>
                                <button type="button" class="btn btn-info btn-sm open-film-modal"
                                        data-toggle="modal" data-target="#filmModal"
                                        data-name="{{ $film->name }}"
                                        data-country="{{ $film->country->name ?? '—' }}"
                                        data-year="{{ $film->year_of_issue }}"
                                        data-duration="{{ $film->duration }}"
                                        data-age="{{ $film->age }}"
                                        data-img="{{ $film->link_img }}"
                                        data-video="{{ $film->link_video }}"
                                        data-kp="{{ $film->link_kinopoisk }}"
                                        data-categories="{{ $film->categories->pluck('name')->implode(', ') ?: '—' }}"
                                        title="Открыть">
                                    <i class="fas fa-eye"></i>
                                </button>

                                <form action="{{ route('admin.films.destroy', $film) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Удалить фильм «{{ $film->name }}»?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm" title="Удалить">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">Фильмов пока нет</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($tab === 'categories')
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-list mr-1"></i>
                    {{ $editCategory ? 'Изменить жанр: ' . $editCategory->name : 'Добавить жанр' }}
                </h3>
            </div>
            <form action="{{ $editCategory ? url('/admin/categories/' . $editCategory->id) : url('/admin/categories') }}" method="POST">
                @csrf
                @if ($editCategory)
                    @method('PUT')
                @endif
                <div class="card-body">
                    <div class="form-group">
                        <label for="category_name">Название жанра *</label>
                        <input type="text" name="name" id="category_name"
                               value="{{ old('name', $editCategory->name ?? '') }}"
                               class="form-control" maxlength="150" required>
                    </div>
                    <div class="form-group mb-0">
                        <label for="category_parent_id">Родительский жанр</label>
                        <select name="parent_id" id="category_parent_id" class="form-control">
                            <option value="">Нет (основной жанр)</option>
                            @foreach ($parentCategories as $parent)
                                <option value="{{ $parent->id }}"
                                    @selected((string) old('parent_id', $editCategory->parent_id ?? '') === (string) $parent->id)>
                                    {{ $parent->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> {{ $editCategory ? 'Сохранить' : 'Добавить' }}
                    </button>
                    @if ($editCategory)
                        <a href="{{ route('admin.dashboard', ['tab' => 'categories']) }}" class="btn btn-secondary">Отмена</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Список жанров</h3>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover text-nowrap mb-0">
                    <thead>
                    <tr>
                        <th style="width: 70px;">ID</th>
                        <th>Название</th>
                        <th>Родительский жанр</th>
                        <th style="width: 110px;">Фильмов</th>
                        <th style="width: 210px;">Действия</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td>{{ $category->id }}</td>
                            <td><strong>{{ $category->name }}</strong></td>
                            <td>{{ $category->parent->name ?? '—' }}</td>
                            <td>{{ $category->films_count }}</td>
                            <td>
                                <a href="{{ route('admin.dashboard', ['tab' => 'films', 'category_id' => $category->id]) }}"
                                   class="btn btn-info btn-sm" title="Фильмы жанра">
                                    <i class="fas fa-film"></i>
                                </a>
                                <a href="{{ route('admin.dashboard', ['tab' => 'categories', 'edit_category_id' => $category->id]) }}"
                                   class="btn btn-warning btn-sm" title="Изменить">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="{{ url('/admin/categories/' . $category->id) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Удалить жанр «{{ $category->name }}»?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm" title="Удалить">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Жанров пока нет</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($tab === 'countries')
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-globe mr-1"></i>
                    {{ $editCountry ? 'Изменить страну: ' . $editCountry->name : 'Добавить страну' }}
                </h3>
            </div>
            <form action="{{ $editCountry ? route('admin.countries.update', $editCountry) : route('admin.countries.store') }}" method="POST">
                @csrf
                @if ($editCountry)
                    @method('PUT')
                @endif
                <div class="card-body">
                    <div class="form-group mb-0">
                        <label for="country_name">Название страны *</label>
                        <input type="text" name="name" id="country_name"
                               value="{{ old('name', $editCountry->name ?? '') }}"
                               class="form-control" maxlength="50" required>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> {{ $editCountry ? 'Сохранить' : 'Добавить' }}
                    </button>
                    @if ($editCountry)
                        <a href="{{ route('admin.dashboard', ['tab' => 'countries']) }}" class="btn btn-secondary">Отмена</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Список стран</h3>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover text-nowrap mb-0">
                    <thead>
                    <tr>
                        <th style="width: 70px;">ID</th>
                        <th>Название</th>
                        <th style="width: 120px;">Фильмов</th>
                        <th style="width: 140px;">Действия</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($countries as $country)
                        <tr>
                            <td>{{ $country->id }}</td>
                            <td><strong>{{ $country->name }}</strong></td>
                            <td>{{ $country->films_count }}</td>
                            <td>
                                <a href="{{ route('admin.dashboard', ['tab' => 'countries', 'edit_country_id' => $country->id]) }}"
                                   class="btn btn-warning btn-sm" title="Изменить">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="{{ route('admin.countries.destroy', $country) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Удалить страну «{{ $country->name }}»?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm" title="Удалить">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">Стран пока нет</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($tab === 'users')
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-users mr-1"></i> Пользователи</h3>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover mb-0">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>ФИО</th>
                        <th>Email</th>
                        <th>Пол</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>{{ $user->id }}</td>
                            <td>{{ $user->fio }}</td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->gender->name ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">Пользователей пока нет</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($tab === 'reviews')
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-comments mr-1"></i> Отзывы</h3>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover mb-0">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Фильм</th>
                        <th>Пользователь</th>
                        <th>Сообщение</th>
                        <th>Статус</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($reviews as $review)
                        <tr>
                            <td>{{ $review->id }}</td>
                            <td>{{ $review->film->name ?? '—' }}</td>
                            <td>{{ $review->user->fio ?? '—' }}</td>
                            <td>{{ $review->message }}</td>
                            <td>{{ $review->is_approved ? 'Одобрен' : 'На модерации' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Отзывов пока нет</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="modal fade" id="filmModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalFilmName"></h5>
                    <button type="button" class="close" data-dismiss="modal"><span>×</span></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4 text-center mb-3" id="modalFilmImgWrap" style="display:none;">
                            <img src="" id="modalFilmImg" alt="" class="img-fluid rounded">
                        </div>
                        <div class="col-md-8" id="modalFilmInfoCol">
                            <p><strong>Страна:</strong> <span id="modalFilmCountry"></span></p>
                            <p><strong>Год выпуска:</strong> <span id="modalFilmYear"></span></p>
                            <p><strong>Длительность:</strong> <span id="modalFilmDuration"></span> мин.</p>
                            <p><strong>Возраст:</strong> <span id="modalFilmAge"></span>+</p>
                            <p><strong>Категории:</strong> <span id="modalFilmCategories"></span></p>
                            <p><strong>Видео:</strong> <a href="#" id="modalFilmVideo" target="_blank" rel="noopener"></a></p>
                            <p id="modalFilmKpWrap"><strong>Кинопоиск:</strong> <a href="#" id="modalFilmKp" target="_blank" rel="noopener"></a></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('.film-checkbox');
            const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
            const selectedCount = document.getElementById('selectedCount');

            function updateState() {
                const checked = document.querySelectorAll('.film-checkbox:checked');
                if (selectedCount) selectedCount.textContent = checked.length;
                if (bulkDeleteBtn) bulkDeleteBtn.disabled = checked.length === 0;

                if (!selectAll) return;
                if (checkboxes.length === 0) {
                    selectAll.checked = false;
                    selectAll.indeterminate = false;
                    return;
                }
                if (checked.length === 0) {
                    selectAll.checked = false;
                    selectAll.indeterminate = false;
                } else if (checked.length === checkboxes.length) {
                    selectAll.checked = true;
                    selectAll.indeterminate = false;
                } else {
                    selectAll.checked = false;
                    selectAll.indeterminate = true;
                }
            }

            if (selectAll) {
                selectAll.addEventListener('change', function () {
                    checkboxes.forEach(cb => cb.checked = selectAll.checked);
                    updateState();
                });
            }

            checkboxes.forEach(cb => cb.addEventListener('change', updateState));
            updateState();

            document.querySelectorAll('.open-film-modal').forEach(btn => {
                btn.addEventListener('click', function () {
                    document.getElementById('modalFilmName').textContent = this.dataset.name;
                    document.getElementById('modalFilmCountry').textContent = this.dataset.country;
                    document.getElementById('modalFilmYear').textContent = this.dataset.year;
                    document.getElementById('modalFilmDuration').textContent = this.dataset.duration;
                    document.getElementById('modalFilmAge').textContent = this.dataset.age;
                    document.getElementById('modalFilmCategories').textContent = this.dataset.categories;

                    const videoLink = document.getElementById('modalFilmVideo');
                    videoLink.href = this.dataset.video || '#';
                    videoLink.textContent = this.dataset.video || '—';

                    const kpWrap = document.getElementById('modalFilmKpWrap');
                    const kpLink = document.getElementById('modalFilmKp');
                    if (this.dataset.kp) {
                        kpWrap.style.display = '';
                        kpLink.href = this.dataset.kp;
                        kpLink.textContent = this.dataset.kp;
                    } else {
                        kpWrap.style.display = 'none';
                    }

                    const imgWrap = document.getElementById('modalFilmImgWrap');
                    const imgEl = document.getElementById('modalFilmImg');
                    const infoCol = document.getElementById('modalFilmInfoCol');
                    if (this.dataset.img) {
                        imgEl.src = this.dataset.img;
                        imgWrap.style.display = '';
                        infoCol.className = 'col-md-8';
                    } else {
                        imgWrap.style.display = 'none';
                        infoCol.className = 'col-md-12';
                    }
                });
            });
        });
    </script>
@endsection