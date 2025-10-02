<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Str;
class UsuariosController extends Controller
{
    public function listar_roles(Request $request)
    {
        $roles = Role::query()->orderBy('name')->paginate(50);
        return view('usuarios.index', [
            'roles' => $roles,
            'permissions' => collect(),
            'currentRole' => null,
        ]);
    }

    public function get_role_permissions(Request $request, Role $role)
    {
        $permissions = Permission::query()
            ->when($request->filled('q'), fn($q)=>$q->where('name','like','%'.$request->q.'%'))
            ->orderBy('name')->get(['id','name']);
        $assigned = $role->permissions()->pluck('id');
        return response()->json([
            'role' => ['id'=>$role->id,'name'=>$role->name],
            'permissions' => $permissions,
            'assigned' => $assigned,
        ]);
    }

    public function crear_roles(Request $request)
    {
        $data = $request->validate([
            'name' => ['required','string','max:100','unique:roles,name'],
        ]);

        Role::create(['name' => $data['name']]);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true], 201);
        }
        return redirect()->route('roles.listar')->with('ok', 'Rol creado');
    }

    public function roles_actualizar(Request $request, Role $role)
    {
        $data = $request->validate([
            'name' => ['required','string','max:100', Rule::unique('roles','name')->ignore($role->id)],
        ]);

        $role->update(['name' => $data['name']]);
        return redirect()->route('roles.listar', ['role' => $role->id])->with('ok', 'Rol actualizado');
    }

    public function roles_eliminar(Role $role)
    {
        $role->permissions()->detach();
        $role->delete();

        return redirect()->route('roles.listar')->with('ok', 'Rol eliminado');
    }

    public function update_role_permissions(Request $request, Role $role)
    {
        $ids = $request->input('permissions', []);
        $perms = Permission::query()->whereIn('id', $ids)->pluck('name')->all();

        $role->syncPermissions($perms);

        return redirect()->route('roles.listar', ['role' => $role->id])->with('ok', 'Permisos actualizados');
    }

 public function index(Request $request)
    {
        // Eager load de roles de Spatie
        $users = User::with('roles:id,name')
            ->select('id','name','email','status','username')
            ->latest()->get();

        // Lista de roles desde Spatie
        $roles = Role::query()->orderBy('name')->pluck('name');

        return view('usuarios.usuarios', compact('users','roles'));
    }


public function store(Request $request)
{
    $guard = config('auth.defaults.guard', 'web');

    $data = $request->validate([
        'name'     => ['required','string','max:120'],
        'username' => ['nullable','string','max:60'],
        'email'    => ['required','email','max:190','unique:users,email'],
        'role'     => [
            'required','string',
            Rule::exists('roles','name')->where('guard_name', $guard), // Spatie
        ],
        'status'   => ['required', Rule::in(['active','inactive'])],
        'password' => ['nullable','string','min:8'],
    ]);

    return DB::transaction(function () use ($data) {
        $user = new User();
        $user->name     = $data['name'];
        $user->username = $data['username'] ?? Str::slug($data['name']).rand(10,99);
        $user->email    = $data['email'];
        $user->status   = $data['status'];          // asegúrate que la columna acepte 'active'/'inactive' (ENUM o VARCHAR)
        $user->password = bcrypt($data['password'] ?? Str::random(12));
        $user->save();

        // Spatie
        $user->syncRoles([$data['role']]);

        $roleName = $user->getRoleNames()->first();     // p.ej. "admin"
        $roleSlug = Str::of($roleName ?? '')->lower();  // "admin" en minúsculas

        return response()->json([
            'ok'    => true,
            'user'  => [
                'id'        => $user->id,
                'name'      => $user->name,
                'username'  => $user->username,
                'email'     => $user->email,
                'status'    => $user->status,               // 'active' | 'inactive'
                'created_at'=> $user->created_at?->toISOString(),
            ],
            'role_name' => $roleName,                        // para mostrar badge
            'role_slug' => (string) $roleSlug,              // para data-rol y filtros
            'message'   => 'Usuario creado',
        ], 201);
    });
}


    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name'   => ['required','string','max:120'],
            'email'  => ['required','email','max:190', Rule::unique('users','email')->ignore($user->id)],
            'role'   => ['required','string', Rule::exists('roles','name')], // Spatie
            'status' => ['required', Rule::in(['active','inactive'])],
        ]);

        $user->update([
            'name'   => $data['name'],
            'email'  => $data['email'],
            'status' => $data['status'],
        ]);

        // Sincronizar rol
        $user->syncRoles([$data['role']]);

        return response()->json([
            'ok'      => true,
            'user'    => $user->load('roles:id,name'),
            'message' => 'Usuario actualizado'
        ]);
    }

    public function activate(User $user)
    {
        $user->update(['status'=>'active']);
        return response()->json(['ok'=>true,'message'=>'Usuario activado']);
    }

    public function deactivate(User $user)
    {
        $user->update(['status'=>'inactive']);
        return response()->json(['ok'=>true,'message'=>'Usuario desactivado']);
    }

    public function bulkStatus(Request $request)
    {
        $data = $request->validate([
            'ids'    => ['required','array','min:1'],
            'ids.*'  => ['integer','exists:users,id'],
            'status' => ['required', Rule::in(['active','inactive'])],
        ]);

        User::whereIn('id', $data['ids'])->update(['status'=>$data['status']]);

        return response()->json([
            'ok'=>true,
            'count'=>count($data['ids']),
            'message'=> $data['status']==='active' ? 'Usuarios activados' : 'Usuarios desactivados'
        ]);
    }

    public function sendResetLink(User $user)
    {
        $status = Password::sendResetLink(['email'=>$user->email]);

        return response()->json([
            'ok'      => $status === Password::RESET_LINK_SENT,
            'message' => __($status),
        ], $status === Password::RESET_LINK_SENT ? 200 : 422);
    }
}