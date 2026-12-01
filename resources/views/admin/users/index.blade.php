@extends('layouts.admin')

@section('title', 'Kinotower | Пользователи')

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
            <h3 class="card-title"><i class="fas fa-user-plus mr-1"></i> Добавить пользователя</h3>
        </div>
        <form action="{{ route('admin.users.store') }}" method="POST">
            @csrf
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label for="fio">ФИО *</label>
                        <input type="text" name="fio" id="fio" value="{{ old('fio') }}" class="form-control" required>
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="email">Email *</label>
                        <input type="email" name="email" id="email" value="{{ old('email') }}" class="form-control" required>
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="password">Пароль *</label>
                        <input type="password" name="password" id="password" class="form-control" minlength="6" required>
                    </div>
                </div>

                @if ($genders->isNotEmpty())
                    <div class="form-group mb-0">
                        <label for="gender_id">Пол</label>
                        <select name="gender_id" id="gender_id" class="form-control">
                            <option value="">Не указан</option>
                            @foreach ($genders as $gender)
                                <option value="{{ $gender->id }}" @selected(old('gender_id') == $gender->id)>
                                    {{ $gender->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Добавить пользователя
                </button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
            <h3 class="card-title"><i class="fas fa-users mr-1"></i> Пользователи</h3>
            <div>
                <a href="{{ route('admin.users.index', ['status' => 'all']) }}"
                   class="btn btn-sm {{ $status === 'all' ? 'btn-primary' : 'btn-default' }}">Все</a>
                <a href="{{ route('admin.users.index', ['status' => 'active']) }}"
                   class="btn btn-sm {{ $status === 'active' ? 'btn-primary' : 'btn-default' }}">Активные</a>
                <a href="{{ route('admin.users.index', ['status' => 'trashed']) }}"
                   class="btn btn-sm {{ $status === 'trashed' ? 'btn-primary' : 'btn-default' }}">Удалённые</a>
            </div>
        </div>

        <div class="card-body table-responsive p-0">
            <table class="table table-hover text-nowrap mb-0">
                <thead>
                <tr>
                    <th style="width: 70px;">ID</th>
                    <th>ФИО</th>
                    <th>Email</th>
                    <th>Пол</th>
                    <th>Статус</th>
                    <th style="width: 170px;">Действия</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($users as $user)
                    @php $isTrashed = method_exists($user, 'trashed') ? $user->trashed() : false; @endphp
                    <tr class="{{ $isTrashed ? 'table-secondary' : '' }}">
                        <td>{{ $user->id }}</td>
                        <td><strong>{{ $user->fio }}</strong></td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->gender->name ?? '—' }}</td>
                        <td>
                            @if ($isTrashed)
                                <span class="badge badge-danger">Удалён</span>
                            @else
                                <span class="badge badge-success">Активен</span>
                            @endif
                        </td>
                        <td>
                            @if ($isTrashed)
                                <form action="{{ route('admin.users.restore', $user->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-success btn-sm" title="Восстановить">
                                        <i class="fas fa-undo"></i> Восстановить
                                    </button>
                                </form>
                            @else
                                <form action="{{ route('admin.users.destroy', $user->id) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Удалить пользователя «{{ $user->fio }}»?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm" title="Удалить">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Пользователей пока нет</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="card-footer clearfix">
                {{ $users->links() }}
            </div>
        @endif
    </div>
@endsection