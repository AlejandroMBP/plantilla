<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RoutingController;
use App\Http\Controllers\UsuariosController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

require __DIR__ . '/auth.php';

Route::group(['prefix' => '/', 'middleware' => 'auth'], function () {
    //permisos
    Route::get('roles', [UsuariosController::class,'listar_roles'])->name('roles.listar');
    Route::post('roles', [UsuariosController::class,'crear_roles'])->name('roles.store');
    Route::put('roles/{role}', [UsuariosController::class,'roles_actualizar'])->name('roles.update');
    Route::delete('roles/{role}', [UsuariosController::class,'roles_eliminar'])->name('roles.eliminar');
    Route::get('roles/{role}/permissions/json', [UsuariosController::class,'get_role_permissions'])
        ->name('roles.permissions.json'); // AJAX
    Route::put('roles/{role}/permissions', [UsuariosController::class,'update_role_permissions'])
        ->name('roles.permissions.update');  //usuarios
    //usuarios
    Route::get('usuarios', [UsuariosController::class,'index'])->name('usuarios.index');
    // Usuarios CRUD básico
    Route::post('/usuarios',            [UsuariosController::class, 'store'])->name('usuarios.store');
    Route::put('/usuarios/{user}',      [UsuariosController::class, 'update'])->name('usuarios.update');
    // Estado individual
    Route::patch('/usuarios/{user}/activate',   [UsuariosController::class, 'activate'])->name('usuarios.activate');
    Route::patch('/usuarios/{user}/deactivate', [UsuariosController::class, 'deactivate'])->name('usuarios.deactivate');
    // Estado masivo
    Route::post('/usuarios/bulk/status', [UsuariosController::class, 'bulkStatus'])->name('usuarios.bulk.status');
    // Reset de contraseña por correo
    Route::post('/usuarios/{user}/password/reset-link', [UsuariosController::class, 'sendResetLink'])->name('usuarios.resetlink');

    // Perfil
    Route::get('/mi-perfil',        [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/mi-perfil',        [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/mi-perfil/password', [ProfileController::class, 'changePassword'])->name('profile.password');




    Route::get('', [RoutingController::class, 'index'])->name('root');
    Route::get('{first}/{second}/{third}', [RoutingController::class, 'thirdLevel'])->name('third');
    Route::get('{first}/{second}', [RoutingController::class, 'secondLevel'])->name('second');
    Route::get('{any}', [RoutingController::class, 'root'])->name('any');
});
