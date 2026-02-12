<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RegisterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Register Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles the registration of new users as well as their
    | validation and creation. By default this controller uses a trait to
    | provide this functionality without requiring any additional code.
    |
    */

    use RegistersUsers;

    /**
     * Where to redirect users after registration.
     *
     * @var string
     */
    protected $redirectTo = '/home';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');
    }

    /**
     * Handle a registration request for the application.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
     */
    public function register(Request $request)
    {
        $this->validator($request->all())->validate();

        try {
            DB::beginTransaction();

            $user = $this->create($request->all());

            DB::commit();

            event(new \Illuminate\Auth\Events\Registered($user));

            $this->guard()->login($user);

            if ($response = $this->registered($request, $user)) {
                return $response;
            }

            return $request->wantsJson()
                ? new \Illuminate\Http\JsonResponse([], 201)
                : redirect($this->redirectPath());

        } catch (\Illuminate\Database\QueryException $e) {
            DB::rollBack();

            // Verificar si es un error de duplicado (código 23000 es para violación de integridad)
            if ($e->getCode() == 23000 || strpos($e->getMessage(), 'Duplicate entry') !== false) {
                return back()->withInput($request->except('password', 'password_confirmation'))
                    ->withErrors(['email' => 'Este correo electrónico ya está registrado. Por favor, usa otro correo o intenta iniciar sesión.']);
            }

            // Para otros errores de base de datos
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['error' => 'Ocurrió un error al procesar tu registro. Por favor, intenta nuevamente.']);
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['error' => 'Ocurrió un error inesperado. Por favor, intenta nuevamente.']);
        }
    }


    /**
     * Get a validator for an incoming registration request.
     *
     * @param  array  $data
     * @return \Illuminate\Contracts\Validation\Validator
     */
    protected function validator(array $data)
    {
        return Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
    }

    /**
     * Create a new user instance after a valid registration.
     *
     * @param  array  $data
     * @return \App\Models\User
     */
    protected function create(array $data)
    {
        return User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);
    }
}
