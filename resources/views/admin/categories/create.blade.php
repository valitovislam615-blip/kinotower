@extends('layouts.admin')

@section('title', 'Kinotower | Добавить жанр к фильму')

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                Добавление жанра к фильму: <strong>{{ $film->name }}</strong>
            </h3>
        </div>

        <form action="{{ route('admin.films.categories.store', $film) }}" method="POST">
            @csrf

            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0 pl-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="form-group mb-0">
                    <label for="category_id">Жанр *</label>
                    <select name="category_id" id="category_id" class="form-control" required>
                        <option value="">Выберите жанр</option>
                        @foreach ($availableCategories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="card-footer">
                <button type="submit" class="btn btn-primary" @disabled($availableCategories->isEmpty())>
                    <i class="fas fa-save"></i> Добавить
                </button>
                <a href="{{ route('admin.films.categories.index', $film) }}" class="btn btn-secondary">Назад</a>
            </div>
        </form>
    </div>
@endsection