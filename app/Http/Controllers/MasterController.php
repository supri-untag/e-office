<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\DispositionAction;
use App\Models\LetterCategory;
use App\Models\Position;
use App\Models\PositionAssignment;
use App\Models\Unit;
use App\Models\User;
use App\Services\ActivityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class MasterController extends Controller
{
    public function index(Request $request, string $section = 'users'): Response
    {
        abort_unless($request->user()->can($section === 'audit' ? 'audit.view' : 'masters.manage'), 403);
        abort_unless(in_array($section, ['users', 'units', 'positions', 'actions', 'roles', 'categories', 'audit']), 404);
        $request->validate(['q' => ['nullable', 'string', 'max:150']]);
        $query = match ($section) {
            'users' => User::with(['roles:id,name', 'unit:id,name']),
            'units' => Unit::query(),
            'positions' => Position::with(['unit:id,name', 'assignments.user:id,name']),
            'actions' => DispositionAction::query(),
            'categories' => LetterCategory::query(),
            'roles' => Role::with('permissions:id,name'),
            'audit' => AuditLog::query()->latest('id'),
        };
        if ($request->filled('q')) {
            $query->where($section === 'audit' ? 'action' : 'name', 'like', '%'.$request->string('q').'%');
        }

        return Inertia::render('Masters', ['section' => $section, 'records' => $query->orderBy('id')->paginate(20)->withQueryString(), 'units' => Unit::orderBy('name')->get(), 'roles' => Role::orderBy('name')->get(['id', 'name']), 'permissions' => Permission::orderBy('name')->get(['id', 'name']), 'directory' => User::where('active', true)->orderBy('name')->get(['id', 'name']), 'filters' => $request->only('q')]);
    }

    public function store(Request $request, ActivityService $activity, string $section): RedirectResponse
    {
        abort_unless($request->user()->can('masters.manage'), 403);
        abort_unless(in_array($section, ['users', 'units', 'positions', 'actions', 'roles', 'categories']), 404);
        $id = $request->input('id');
        $model = match ($section) {
            'users' => User::class, 'units' => Unit::class, 'positions' => Position::class, 'actions' => DispositionAction::class, 'categories' => LetterCategory::class, 'roles' => Role::class
        };
        $common = ['id' => ['nullable', 'integer', Rule::exists((new $model)->getTable(), 'id')], 'name' => ['required', 'string', 'max:255']];
        $rules = match ($section) {
            'users' => ['email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($id)], 'unit_id' => ['nullable', 'integer', 'exists:units,id'], 'active' => ['required', 'boolean'], 'password' => [$id ? 'nullable' : 'required', 'confirmed', Password::min(12)->letters()->numbers()], 'role_ids' => ['required', 'array', 'min:1'], 'role_ids.*' => ['integer', 'exists:roles,id']],
            'units' => ['code' => ['required', 'regex:/^[A-Za-z0-9_-]+$/', 'max:30', Rule::unique('units')->ignore($id)], 'parent_id' => ['nullable', 'integer', 'exists:units,id', Rule::notIn([$id])]],
            'positions' => ['unit_id' => ['required', 'integer', 'exists:units,id'], 'active' => ['required', 'boolean'], 'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('active', true)]],
            'actions' => ['code' => ['required', 'string', 'max:30', Rule::unique('disposition_actions')->ignore($id)], 'active' => ['required', 'boolean'], 'sort' => ['required', 'integer', 'min:0']],
            'categories' => ['name' => ['required', 'string', 'max:80', Rule::unique('letter_categories')->ignore($id)], 'active' => ['required', 'boolean'], 'sort' => ['required', 'integer', 'min:0']],
            'roles' => ['name' => ['required', 'string', 'max:255', Rule::unique('roles')->ignore($id)], 'permission_ids' => ['present', 'array'], 'permission_ids.*' => ['integer', 'exists:permissions,id']],
        };
        $data = $request->validate([...$common, ...$rules]);
        if ($section === 'users' && (int) $id === $request->user()->id) {
            abort_unless($data['active'] && Role::whereIn('id', $data['role_ids'])->whereHas('permissions', fn ($q) => $q->where('name', 'masters.manage'))->exists(), 422, 'Akun sendiri harus tetap aktif dan memiliki akses pengelolaan.');
        }
        if ($section === 'roles' && $id && $request->user()->roles->contains('id', (int) $id)) {
            abort_unless(Permission::whereIn('id', $data['permission_ids'])->where('name', 'masters.manage')->exists(), 422, 'Role Anda harus tetap memiliki akses pengelolaan.');
        }
        DB::transaction(function () use ($request, $data, $section, $model, $id, $activity): void {
            $record = $id ? $model::lockForUpdate()->findOrFail($id) : new $model;
            $fields = collect($data)->except(['id', 'role_ids', 'permission_ids', 'user_id', 'password_confirmation'])->all();
            if ($section === 'users' && empty($fields['password'])) {
                unset($fields['password']);
            }
            $record->forceFill($fields)->save();
            if ($section === 'users') {
                $record->syncRoles(Role::whereIn('id', $data['role_ids'])->get());
                if (! $record->active || ! empty($data['password'])) {
                    DB::table('sessions')->where('user_id', $record->id)->delete();
                }
            }
            if ($section === 'roles') {
                $record->syncPermissions(Permission::whereIn('id', $data['permission_ids'])->get());
            }
            if ($section === 'positions') {
                $record->assignments()->whereNull('end_at')->update(['end_at' => today(config('eoffice.timezone'))->subDay()]);
                if (! empty($data['user_id'])) {
                    PositionAssignment::create(['position_id' => $record->id, 'user_id' => $data['user_id'], 'start_at' => today(config('eoffice.timezone'))]);
                }
            }
            $activity->record($request->user(), 'Master '.$section.' diperbarui', $record);
        });

        return back()->with('success', 'Data berhasil disimpan.');
    }
}
