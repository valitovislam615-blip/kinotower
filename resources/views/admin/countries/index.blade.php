@extends('layouts.admin')

@section('title', 'Kinotower | Страны')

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
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title"><i class="fas fa-globe mr-1"></i> Страны</h3>
            <a href="{{ route('admin.countries.create') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Добавить страну
            </a>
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
                        <td>{{ $country->films_count ?? $country->films()->count() }}</td>
                        <td>
                            <a href="{{ route('admin.countries.edit', $country) }}" class="btn btn-warning btn-sm" title="Изменить">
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

        @if ($countries->hasPages())
            <div class="card-footer clearfix">
                {{ $countries->links() }}
            </div>
        @endif
    </div>
@endsection