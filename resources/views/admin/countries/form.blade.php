@php
    $isEdit = isset($country);
@endphp

@extends('layouts.admin')

@section('title', $isEdit ? 'Kinotower | Редактировать страну' : 'Kinotower | Добавить страну')

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                {{ $isEdit ? 'Изменение страны: ' . $country->name : 'Добавление новой страны' }}
            </h3>
        </div>

        <form action="{{ $isEdit ? route('admin.countries.update', $country) : route('admin.countries.store') }}" method="POST">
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

                <div class="form-group mb-0">
                    <label for="name">Название страны *</label>
                    <input type="text"
                           name="name"
                           id="name"
                           value="{{ old('name', $country->name ?? '') }}"
                           class="form-control"
                           maxlength="50"
                           required
                           autofocus>
                </div>
            </div>

            <div class="card-footer">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> {{ $isEdit ? 'Сохранить изменения' : 'Добавить' }}
                </button>
                <a href="{{ route('admin.countries.index') }}" class="btn btn-secondary">Назад</a>
            </div>
        </form>
    </div>
@endsection