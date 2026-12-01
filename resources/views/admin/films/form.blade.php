@php
    $isEdit = isset($film);
    $selectedCategoryIds = old('categories', $isEdit ? $film->categories->pluck('id')->all() : []);
@endphp

@extends('layouts.admin')

@section('title', $isEdit ? 'Kinotower | Изменить фильм' : 'Kinotower | Добавить фильм')

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                {{ $isEdit ? 'Изменение фильма: ' . $film->name : 'Добавление нового фильма' }}
            </h3>
        </div>

        <form action="{{ $isEdit ? route('admin.films.update', $film) : route('admin.films.store') }}" method="POST">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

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

                <div class="row">
                    <div class="col-md-5 form-group">
                        <label for="name">Название *</label>
                        <input type="text" name="name" id="name"
                               value="{{ old('name', $film->name ?? '') }}"
                               class="form-control" maxlength="150" required autofocus>
                    </div>

                    <div class="col-md-3 form-group">
                        <label for="country_id">Страна *</label>
                        <select name="country_id" id="country_id" class="form-control" required>
                            <option value="">Выберите страну</option>
                            @foreach ($countries as $country)
                                <option value="{{ $country->id }}"
                                    @selected((string) old('country_id', $film->country_id ?? '') === (string) $country->id)>
                                    {{ $country->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2 form-group">
                        <label for="year_of_issue">Год *</label>
                        <input type="number" name="year_of_issue" id="year_of_issue"
                               value="{{ old('year_of_issue', $film->year_of_issue ?? date('Y')) }}"
                               class="form-control" min="1901" max="{{ date('Y') }}" required>
                    </div>

                    <div class="col-md-1 form-group">
                        <label for="duration">Мин. *</label>
                        <input type="number" name="duration" id="duration"
                               value="{{ old('duration', $film->duration ?? 90) }}"
                               class="form-control" min="1" max="65535" required>
                    </div>

                    <div class="col-md-1 form-group">
                        <label for="age">0+ *</label>
                        <input type="number" name="age" id="age"
                               value="{{ old('age', $film->age ?? 16) }}"
                               class="form-control" min="0" max="255" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 form-group">
                        <label for="link_video">Ссылка на видео *</label>
                        <input type="text" name="link_video" id="link_video"
                               value="{{ old('link_video', $film->link_video ?? '') }}"
                               class="form-control" maxlength="255" required placeholder="https://...">
                    </div>

                    <div class="col-md-4 form-group">
                        <label for="link_img">Ссылка на постер</label>
                        <input type="text" name="link_img" id="link_img"
                               value="{{ old('link_img', $film->link_img ?? '') }}"
                               class="form-control" maxlength="255" placeholder="https://...">
                    </div>

                    <div class="col-md-4 form-group">
                        <label for="link_kinopoisk">Ссылка на Кинопоиск</label>
                        <input type="text" name="link_kinopoisk" id="link_kinopoisk"
                               value="{{ old('link_kinopoisk', $film->link_kinopoisk ?? '') }}"
                               class="form-control" maxlength="255" placeholder="https://...">
                    </div>
                </div>

                <div class="form-group mb-0">
                    <label>Жанры</label>
                    <div class="row">
                        @foreach ($categories as $category)
                            <div class="col-md-3 col-6">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input"
                                           id="cat_{{ $category->id }}"
                                           name="categories[]"
                                           value="{{ $category->id }}"
                                           @checked(in_array($category->id, $selectedCategoryIds))>
                                    <label class="custom-control-label" for="cat_{{ $category->id }}">
                                        {{ $category->name }}
                                    </label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="card-footer">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> {{ $isEdit ? 'Сохранить изменения' : 'Добавить' }}
                </button>
                <a href="{{ route('admin.films.index') }}" class="btn btn-secondary">Назад</a>
            </div>
        </form>
    </div>
@endsection