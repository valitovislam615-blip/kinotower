@extends('layouts.admin')

@section('title', 'Kinotower | Фильмы')

@section('content')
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

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
            <h3 class="card-title"><i class="fas fa-film mr-1"></i> Список фильмов</h3>
            <a href="{{ route('admin.films.create') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Добавить фильм
            </a>
        </div>

        <div class="card-body border-bottom">
            <form method="GET" action="{{ route('admin.films.index') }}" class="form-inline">
                <div class="form-group mr-3 mb-2">
                    <label for="country_id" class="mr-2">Страна:</label>
                    <select name="country_id" id="country_id" class="form-control form-control-sm">
                        <option value="">Все страны</option>
                        @foreach ($countries as $country)
                            <option value="{{ $country->id }}" @selected((string) $countryId === (string) $country->id)>
                                {{ $country->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group mr-3 mb-2">
                    <label for="category_id" class="mr-2">Жанр:</label>
                    <select name="category_id" id="category_id" class="form-control form-control-sm">
                        <option value="">Все жанры</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) $categoryId === (string) $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-2">
                    <button type="submit" class="btn btn-info btn-sm">
                        <i class="fas fa-filter"></i> Фильтровать
                    </button>
                    <a href="{{ route('admin.films.index') }}" class="btn btn-secondary btn-sm">Сбросить</a>
                </div>
            </form>
        </div>

        <div class="card-body table-responsive p-0">
            <table class="table table-hover text-nowrap mb-0">
                <thead>
                <tr>
                    <th style="width: 70px;">ID</th>
                    <th>Название</th>
                    <th>Страна</th>
                    <th>Год</th>
                    <th>Мин.</th>
                    <th>Возраст</th>
                    <th>Жанры</th>
                    <th style="width: 210px;">Действия</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($films as $film)
                    <tr>
                        <td>{{ $film->id }}</td>
                        <td><strong>{{ $film->name }}</strong></td>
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
                            <a href="{{ route('admin.films.categories.index', $film) }}"
                               class="btn btn-info btn-sm" title="Жанры фильма">
                                <i class="fas fa-tags"></i>
                            </a>

                            <a href="{{ route('admin.films.edit', $film) }}"
                               class="btn btn-warning btn-sm" title="Изменить">
                                <i class="fas fa-edit"></i>
                            </a>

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
                        <td colspan="8" class="text-center text-muted py-4">Фильмов пока нет</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($films->hasPages())
            <div class="card-footer clearfix">
                {{ $films->links() }}
            </div>
        @endif
    </div>
@endsection