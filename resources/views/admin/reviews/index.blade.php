@extends('layouts.admin')

@section('title', $film ? 'Kinotower | Отзывы: ' . $film->name : 'Kinotower | Все отзывы')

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
            <h3 class="card-title"><i class="fas fa-plus mr-1"></i> Добавить отзыв</h3>
        </div>
        <form action="{{ route('admin.reviews.store') }}" method="POST">
            @csrf
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label for="review_film_id">Фильм *</label>
                        <select name="film_id" id="review_film_id" class="form-control" required>
                            <option value="">Выберите фильм</option>
                            @foreach ($films as $item)
                                <option value="{{ $item->id }}" @selected(old('film_id', $filmId) == $item->id)>
                                    {{ $item->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="review_user_id">Пользователь *</label>
                        <select name="user_id" id="review_user_id" class="form-control" required>
                            <option value="">Выберите пользователя</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}" @selected(old('user_id') == $user->id)>
                                    {{ $user->fio }} ({{ $user->email }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 form-group d-flex align-items-end">
                        <div class="custom-control custom-checkbox mb-2">
                            <input type="checkbox" class="custom-control-input" id="is_approved" name="is_approved" value="1" @checked(old('is_approved', 1))>
                            <label class="custom-control-label" for="is_approved">Одобрен сразу</label>
                        </div>
                    </div>
                </div>

                <div class="form-group mb-0">
                    <label for="message">Текст отзыва *</label>
                    <textarea name="message" id="message" rows="2" class="form-control" maxlength="2000" required>{{ old('message') }}</textarea>
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Добавить отзыв
                </button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
            <h3 class="card-title">
                <i class="fas fa-comments mr-1"></i>
                {{ $film ? 'Отзывы к фильму: ' . $film->name : 'Все отзывы к фильмам' }}
            </h3>

            <form method="GET" action="{{ route('admin.reviews.index') }}" class="form-inline my-1">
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
                    <a href="{{ route('admin.reviews.index') }}" class="btn btn-secondary btn-sm">Сбросить</a>
                @endif
            </form>
        </div>

        <div class="card-body table-responsive p-0">
            <table class="table table-hover mb-0">
                <thead>
                <tr>
                    <th style="width: 70px;">ID</th>
                    <th>Фильм</th>
                    <th>Пользователь</th>
                    <th>Отзыв</th>
                    <th style="width: 140px;">Статус</th>
                    <th style="width: 160px;">Действия</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($reviews as $review)
                    <tr>
                        <td>{{ $review->id }}</td>
                        <td>
                            <a href="{{ route('admin.reviews.index', ['film_id' => $review->film_id]) }}">
                                {{ $review->film->name ?? '—' }}
                            </a>
                        </td>
                        <td>{{ $review->user->fio ?? '—' }}</td>
                        <td>{{ $review->message }}</td>
                        <td>
                            @if ($review->is_approved)
                                <span class="badge badge-success">Одобрен</span>
                            @else
                                <span class="badge badge-warning">На модерации</span>
                            @endif
                        </td>
                        <td>
                            @if (! $review->is_approved)
                                <form action="{{ route('admin.reviews.approved', $review) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-success btn-sm" title="Одобрить">
                                        <i class="fas fa-check"></i>
                                    </button>
                                </form>
                            @endif

                            <form action="{{ route('admin.reviews.destroy', $review) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Удалить этот отзыв?')">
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
                        <td colspan="6" class="text-center text-muted py-4">Отзывов пока нет</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($reviews->hasPages())
            <div class="card-footer clearfix">
                {{ $reviews->links() }}
            </div>
        @endif
    </div>
@endsection