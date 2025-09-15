<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use JWTAuth;
use Tymon\JWTAuth\Contracts\JWTSubject;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;

class UserController extends Controller
{

    //User logeado
    public function myProfile()
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado en el token',
                    'timestamp' => now(),
                ], 401);
            }

            // Obtener roles del usuario
            $roles = $user->roles;

            if ($roles->isEmpty()) {
                // Caso especial: nosotros
                if (strpos($user->email, 'safekidsandrea@gmail.com') !== false) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Perfil del usuario obtenido exitosamente (sin rol asignado) porque somos nosotos da',
                        'data' => $user->makeHidden(['password', '2facode', 'created_at']),
                        'timestamp' => now(),
                    ], 200);
                }

                // Cualquier otro usuario sin rol sí se bloquea
                return response()->json([
                    'success' => false,
                    'message' => 'El usuario no tiene rol asignado',
                    'timestamp' => now(),
                ], 403);
            }

            // Si el usuario tiene roles, devolverlos
            return response()->json([
                'success' => true,
                'message' => 'Perfil del usuario obtenido exitosamente',
                'data' => $user->makeHidden(['password', '2facode', 'created_at']),
                'role_info' => $roles->map(function ($role) {
                    return [
                        'id' => $role->id,
                        'name' => $role->name,
                    ];
                }),
                'timestamp' => now(),
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener perfil: ' . $e->getMessage(),
                'timestamp' => now(),
            ], 500);
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function registerAdmin(Request $request)
    {
        try{

            $validator = Validator::make($request->all(), [
                'first_name' => 'required|string|max:100',
                'last_name'  => 'required|string|max:100',
                'phone'      => 'required|string|max:10',
                'email'      => 'required|string|email|max:100|unique:users,email',
                'password'   => 'required|string|min:8',
            ]);

             if ($validator->fails()) {
                $errors = $validator->errors();
                if ($errors->has('first_name')) {
                    $msg = 'El nombre es obligatorio y debe tener máximo 100 caracteres.';
                } elseif ($errors->has('last_name')) {
                    $msg = 'El apellido es obligatorio y debe tener máximo 100 caracteres.';
                } elseif ($errors->has('phone')) {
                    $msg = 'El teléfono es obligatorio y debe tener máximo 10 dígitos.';
                } elseif ($errors->has('email')) {
                    $msg = 'El correo es obligatorio, debe ser válido y único.';
                } elseif ($errors->has('password')) {
                    $msg = 'La contraseña es obligatoria y debe tener mínimo 8 caracteres.';
                } else {
                    $msg = 'Datos inválidos.';
                }
                return response()->json([
                    'success'   => false,
                    'message'   => $msg,
                    'errors'    => $errors,
                    'timestamp' => now(),
                ], 400);
            }

            //Validamos al creador
            $creatorUser = JWTAuth::parseToken()->authenticate();
        
            if (!$creatorUser) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado en el token',
                    'timestamp' => now(),
                ], 401);
            }
            $creatorId = $creatorUser->id;

            if ($creatorId == 1)
            {
                 // Guardar usuario
                $user = User::create([
                    'first_name' => $request->first_name,
                    'last_name'  => $request->last_name,
                    'phone'      => $request->phone,
                    'email'      => $request->email,
                    'password'   => \Hash::make($request->password),
                    'status'     => 'active',
                ]);
                // Asignar el primer rol al usuario (Admin)
                $adminRole = Role::where('name', 'admin')->first();
                $user->roles()->attach($adminRole->id);

                return response()->json([
                    'success'   => true,
                    'message'   => 'Usuario creado correctamente y se le asignó el rol: ' . ($adminRole->name ?? 'N/A'),
                    'data'      => [
                        'createdUser' => $user->makeHidden(['password', '2facode', 'created_at']),
                    ],
                    'timestamp' => now()
                ], 201);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'El rol del usuario creador no es válido.',
                    'timestamp' => now(),
                ], 400);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Server failed: ' . $e->getMessage(),
                'timestamp' => now(),
            ], 500);
        }

    }

        public function registerVisit(Request $request)
    {
        try{

            $validator = Validator::make($request->all(), [
                'first_name' => 'required|string|max:100',
                'last_name'  => 'required|string|max:100',
                'phone'      => 'required|string|max:10',
                'email'      => 'required|string|email|max:100|unique:users,email',
                'password'   => 'required|string|min:8',
            ]);

             if ($validator->fails()) {
                $errors = $validator->errors();
                if ($errors->has('first_name')) {
                    $msg = 'El nombre es obligatorio y debe tener máximo 100 caracteres.';
                } elseif ($errors->has('last_name')) {
                    $msg = 'El apellido es obligatorio y debe tener máximo 100 caracteres.';
                } elseif ($errors->has('phone')) {
                    $msg = 'El teléfono es obligatorio y debe tener máximo 10 dígitos.';
                } elseif ($errors->has('email')) {
                    $msg = 'El correo es obligatorio, debe ser válido y único.';
                } elseif ($errors->has('password')) {
                    $msg = 'La contraseña es obligatoria y debe tener mínimo 8 caracteres.';
                } else {
                    $msg = 'Datos inválidos.';
                }
                return response()->json([
                    'success'   => false,
                    'message'   => $msg,
                    'errors'    => $errors,
                    'timestamp' => now(),
                ], 400);
            }

            //Validamos al creador
            $creatorUser = JWTAuth::parseToken()->authenticate();
        
            if (!$creatorUser) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado en el token',
                    'timestamp' => now(),
                ], 401);
            }
            // Obtener los roles del usuario creador
            $creatorRoles = $creatorUser->roles()->pluck('name')->toArray(); // devuelve un array de nombres de rol

            if (!in_array('admin', $creatorRoles)) {
                return response()->json([
                    'success' => false,
                    'message' => 'El usuario creador no tiene permiso para registrar visitantes',
                    'timestamp' => now(),
                ], 403);
            }
             // Guardar usuario
            $user = User::create([
                'first_name' => $request->first_name,
                'last_name'  => $request->last_name,
                'phone'      => $request->phone,
                'email'      => $request->email,
                'password'   => \Hash::make($request->password),
                'status'     => 'active',
            ]);
            // Asignar el primer rol al usuario (visitor)
            $visitorRole = Role::where('name', 'visitor')->first();
            $user->roles()->attach($visitorRole->id);
            return response()->json([
                'success'   => true,
                'message'   => 'Usuario creado correctamente y se le asignó el rol: ' . ($visitorRole->name ?? 'N/A'),
                'data'      => [
                    'createdUser' => $user->makeHidden(['password', '2facode', 'created_at']),
                ],
                'timestamp' => now()
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Server failed: ' . $e->getMessage(),
                'timestamp' => now(),
            ], 500);
        }
    }

     /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //return response()->json(User::all(), 200);
    }
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
