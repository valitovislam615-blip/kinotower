@extends('layouts.admin')

@section('title', $film ? 'Kinotower | Рейтинг: ' . $film->name : 'Kinotower | Все оценки')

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

    <div class="card card-primary">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-plus mr-1"></i> Добавить оценку</h3>
        </div>
        <form action="{{ route('admin.ratings.store') }}" method="POST">
            @csrf
            <div class="card-body">
                <div class="row">
                    <div class="col-md-5 form-group">
                        <label for="rating_film_id">Фильм *</label>
                        <select name="film_id" id="rating_film_id" class="form-control" required>
                            <option value="">Выберите фильм</option>
                            @foreach ($films as $item)
                                <option value="{{ $item->id }}" @selected(old('film_id', $filmId) == $item->id)>
                                    {{ $item->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5 form-group">
                        <label for="rating_user_id">Пользователь *</label>
                        <select name="user_id" id="rating_user_id" class="form-control" required>
                            <option value="">Выберите пользователя</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}" @selected(old('user_id') == $user->id)>
                                    {{ $user->fio }} ({{ $user->email }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 form-group">
                        <label for="rating_ball">Оценка (1–10) *</label>
                        <input type="number" name="ball" id="rating_ball" value="{{ old('ball', 8) }}"
                               class="form-control" min="1" max="10" step="1" required>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Добавить оценку
                </button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
            <h3 class="card-title">
                <i class="fas fa-star mr-1"></i>
                {{ $film ? 'Оценки фильма: ' . $film->name : 'Все оценки к фильмам' }}
            </h3>

            <form method="GET" action="{{ route('admin.ratings.index') }}" class="form-inline my-1">
                <label for="film_id" class="mr-2">Фильм:</label>
                <select name="film_id" id="film_id" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                    <option value="">Все фильмы</option>
                    @foreach ($films as $item)
                        <option value="{{ $item->id }}" @selected((string) $filmId === (string) $item->id)>
                            {{ $item->name }}
                        </option>
                    @endforeach
                </select>
                @if ($filmId)
                    <a href="{{ route('admin.ratings.index') }}" class="btn btn-secondary btn-sm">Сбросить</a>
                @endif
            </form>
        </div>

        <div class="card-body table-responsive p-0">
            <table class="table table-hover text-nowrap mb-0">
                <thead>
                <tr>
                    <th style="width: 70px;">ID</th>
                    <th>Фильм</th>
                    <th>Пользователь</th>
                    <th style="width: 120px;">Оценка</th>
                    <th style="width: 120px;">Действия</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($ratings as $rating)
                    <tr>
                        <td>{{ $rating->id }}</td>
                        <td>
                            <a href="{{ route('admin.ratings.index', ['film_id' => $rating->film_id]) }}">
                                {{ $rating->film->name ?? '—' }}
                            </a>
                        </td>
                        <td>{{ $rating->user->fio ?? '—' }}</td>
                        <td><span class="badge badge-info">{{ $rating->ball ?? $rating->rating ?? $rating->value ?? '—' }}</span></td>
                        <td>
                            <form action="{{ route('admin.ratings.destroy', $rating) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Удалить эту оценку?')">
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
                        <td colspan="5" class="text-center text-muted py-4">Оценок пока нет</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($ratings->hasPages())
            <div class="card-footer clearfix">
                {{ $ratings->links() }}
            </div>
        @endif
    </div>
@endsection