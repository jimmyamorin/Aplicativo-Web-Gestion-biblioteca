<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UsuarioController extends Controller
{
    // ✅ Listar usuarios
    public function index()
    {
        $usuarios = User::paginate(10);
        return view('usuarios.index', compact('usuarios'));
    }

    // ✅ Formulario para crear usuario
    public function create()
    {
        return view('usuarios.create');
    }

    // ✅ Guardar usuario nuevo
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6|confirmed',
            'rol' => 'required|in:secretaria,encargado',
        ]);

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'rol' => $request->rol,
        ]);

        return redirect()->route('usuarios.index')
            ->with('success', '✅ Usuario creado correctamente.');
    }

    // ✅ Editar usuario
    public function edit($id)
    {
        $usuario = User::findOrFail($id);
        return view('usuarios.edit', compact('usuario'));
    }

    // ✅ Actualizar usuario
    public function update(Request $request, $id)
    {
        $usuario = User::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => "required|email|unique:users,email,{$usuario->id}",
            'rol' => 'required|in:secretaria,encargado',
            'password' => 'nullable|min:6|confirmed',
        ]);

        $usuario->update([
            'name' => $request->name,
            'email' => $request->email,
            'rol' => $request->rol,
            'password' => $request->filled('password') 
                ? Hash::make($request->password) 
                : $usuario->password,
        ]);

        return redirect()->route('usuarios.index')
            ->with('success', '✅ Usuario actualizado correctamente.');
    }

    // ✅ Eliminar usuario
    public function destroy($id)
    {
        User::findOrFail($id)->delete();

        return redirect()->route('usuarios.index')
            ->with('success', '🗑 Usuario eliminado correctamente.');
    }
}
