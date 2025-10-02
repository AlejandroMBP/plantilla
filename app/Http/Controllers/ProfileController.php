<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        return view('perfil.show', ['user'=>$request->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name'  => ['required','string','max:120'],
            'email' => ['required','email','max:190','unique:users,email,'.$user->id],
            'phone' => ['nullable','string','max:40'],
            'username'=>['nullable','string','max:60'],
        ]);

        $user->update($data);

        return response()->json(['ok'=>true,'message'=>'Perfil actualizado']);
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required','current_password'],
            'password' => ['required','string','min:8','confirmed'],
        ]);

        $user = $request->user();
        $user->password = Hash::make($request->password);
        $user->save();

        return response()->json(['ok'=>true,'message'=>'Contraseña actualizada']);
    }
}