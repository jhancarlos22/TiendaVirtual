<?php

namespace App\Http\Controllers\Tienda;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Cuenta del cliente en la tienda: registro, ingreso, sus pedidos y sus datos. */
class CuentaController extends Controller
{
    public function ingresar()
    {
        return view('tienda.cuenta.ingresar');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);

        if (! Auth::guard('cliente')->attempt([...$data, 'activo' => true], $request->boolean('recordar'))) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'El correo o la contraseña no son correctos.']);
        }
        $request->session()->regenerate();
        Auth::guard('cliente')->user()->forceFill(['ultimo_acceso' => now()])->save();

        return redirect()->intended(route('tienda.cuenta'));
    }

    public function registro()
    {
        return view('tienda.cuenta.registro');
    }

    public function registrar(Request $request)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:200',
            'tipo_documento' => ['required', Rule::in(array_keys(Cliente::TIPOS_DOCUMENTO))],
            'numero_documento' => ['required', 'string', 'max:20',
                Rule::when($request->tipo_documento === 'DNI', 'digits:8'), Rule::when($request->tipo_documento === 'RUC', 'digits:11')],
            'email' => ['required', 'email', 'max:150', Rule::unique('clientes', 'email')->whereNotNull('password')],
            'telefono' => 'required|string|max:30',
            'password' => ['required', 'confirmed', Password::min(8)],
        ], ['email.unique' => 'Ya existe una cuenta con este correo. Ingresa con tu contraseña.'],
            ['numero_documento' => 'número de documento', 'telefono' => 'celular', 'password' => 'contraseña']);

        // Si ya compró sin cuenta, se usa su registro solo si el correo coincide (evita adueñarse de otro cliente)
        $cliente = Cliente::where('tipo_documento', $data['tipo_documento'])->where('numero_documento', $data['numero_documento'])->first();
        if ($cliente) {
            if ($cliente->tiene_cuenta) {
                return back()->withInput()->withErrors(['numero_documento' => 'Este documento ya tiene una cuenta. Ingresa con tu correo y contraseña.']);
            }
            if ($cliente->email && strcasecmp($cliente->email, $data['email']) !== 0) {
                return back()->withInput()->withErrors(['email' => 'Este documento ya está registrado con otro correo. Escríbenos para ayudarte.']);
            }
            if (! $cliente->activo) {
                return back()->withInput()->withErrors(['numero_documento' => 'No podemos crear una cuenta con este documento. Escríbenos para ayudarte.']);
            }
            $cliente->fill(['email' => $data['email'], 'telefono' => $data['telefono'], 'password' => $data['password']])->save();
        } else {
            $cliente = Cliente::create([...$data, 'activo' => true]);
        }

        Auth::guard('cliente')->login($cliente);
        $request->session()->regenerate();

        return redirect()->intended(route('tienda.cuenta'))->with('success', '¡Bienvenido! Tu cuenta fue creada.');
    }

    public function index()
    {
        $cliente = auth('cliente')->user();

        return view('tienda.cuenta.index', [
            'cliente' => $cliente,
            'pedidos' => $cliente->pedidos()->with('estado')->withCount('items')->latest()->paginate(10),
        ]);
    }

    public function actualizar(Request $request)
    {
        $cliente = auth('cliente')->user();
        $cliente->update($request->validate([
            'telefono' => 'required|string|max:30',
            'direccion' => 'nullable|string|max:255',
            'distrito' => 'nullable|string|max:60',
            'provincia' => 'nullable|string|max:60',
            'departamento' => 'nullable|string|max:60',
        ], [], ['telefono' => 'celular']));

        return back()->with('success', 'Tus datos se guardaron.');
    }

    public function contrasena(Request $request)
    {
        $request->validate([
            'actual' => 'required|string',
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [], ['actual' => 'contraseña actual', 'password' => 'nueva contraseña']);

        $cliente = auth('cliente')->user();
        if (! Hash::check($request->actual, $cliente->password)) {
            return back()->withErrors(['actual' => 'La contraseña actual no es correcta.']);
        }
        $cliente->update(['password' => $request->password]);

        return back()->with('success', 'Contraseña actualizada.');
    }

    public function salir(Request $request)
    {
        Auth::guard('cliente')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('tienda.inicio');
    }
}
