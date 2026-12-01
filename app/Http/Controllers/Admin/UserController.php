<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $status =$request->get('status', 'all');

        $query = User::latest('id');

        if (method_exists(User::class, 'bootSoftDeletes') && Schema::hasColumn((new User)->getTable(), 'deleted_at')) {
            if ($status === 'trashed') {$query->onlyTrashed();
            } elseif ($status === 'all') {$query->withTrashed();
            }
        }

        if (Schema::hasColumn((new User)->getTable(), 'gender_id')) {
            $query->with('gender');
        }

        $users =$query->paginate(15)->withQueryString();
        $genders =$this->getGenders();

        return view('admin.users.index', compact('users', 'status', 'genders'));
    }

    public function store(Request $request): RedirectResponse
    {
        $rules = [
            'fio' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
        ];

        if (Schema::hasColumn((new User)->getTable(), 'gender_id')) {
            $rules['gender_id'] = ['nullable', 'integer'];
        }

        $data = $request->validate($rules);
        $data['password'] = Hash::make($data['password']);

        User::create($data);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Пользователь добавлен.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $user = method_exists(User::class, 'bootSoftDeletes')
            ? User::withTrashed()->findOrFail($id)
            : User::findOrFail($id);

        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Пользователь удалён.');
    }

    public function restore(int $id): RedirectResponse
    {
        if (method_exists(User::class, 'bootSoftDeletes')) {
            $user = User::withTrashed()->findOrFail($id);$user->restore();
        }

        return redirect()
            ->route('admin.users.index', ['status' => 'trashed'])
            ->with('success', 'Пользователь восстановлен.');
    }

    private function getGenders()
    {
        if (class_exists(\App\Models\Gender::class)) {
            return \App\Models\Gender::orderBy('name')->get();
        }

        return collect();
    }
}