@php
    $isEdit = isset($category);
@endphp

@extends('layouts.admin')

@section('title', $isEdit ? 'Kinotower | Изменить жанр' : 'Kinotower | Добавить жанр')

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                {{ $isEdit ? 'Изменение жанра: ' . $category->name : 'Добавление жанра' }}
            </h3>
        </div>

        <form action="{{ $isEdit ? route('admin.categories.update', $category) : route('admin.categories.store') }}" method="POST">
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

                <div class="form-group">
                    <label for="name">Название жанра *</label>
                    <input type="text"
                           name="name"
                           id="name"
                           value="{{ old('name', $category->name ?? '') }}"
                           class="form-control"
                           maxlength="150"
                           required
                           autofocus>
                </div>

                <div class="form-group mb-0">
                    <label for="parent_id">Родительский жанр</label>
                    <select name="parent_id" id="parent_id" class="form-control">
                        <option value="">Нет (основной жанр)</option>
                        @foreach ($parentCategories as $parent)
                            <option value="{{ $parent->id }}"
                                @selected((string) old('parent_id', $category->parent_id ?? '') === (string) $parent->id)>
                                {{ $parent->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="card-footer">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> {{ $isEdit ? 'Сохранить' : 'Добавить' }}
                </button>
                <a href="{{ route('admin.categories.index') }}" class="btn btn-secondary">Назад</a>
            </div>
        </form>
    </div>
@endsection