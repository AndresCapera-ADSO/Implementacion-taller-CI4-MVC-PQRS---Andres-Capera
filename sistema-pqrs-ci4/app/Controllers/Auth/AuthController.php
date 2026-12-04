<?php

namespace App\Controllers\Auth;

use App\Controllers\BaseApiController;
use App\Models\UserModel;
use App\Libraries\JwtService;

class AuthController extends BaseApiController
{
    protected JwtService $jwt;

    public function __construct()
    {
        $this->jwt = new JwtService();
    }

    public function login()
    {
        $datos = $this->request->getJSON(true);

        if (empty($datos['username']) || empty($datos['password'])) {
            return $this->respondError('Debe ingresar usuario y contraseña.', 400);
        }

        $userModel = new UserModel();
        $usuario = $userModel->groupStart()
                             ->where('username', $datos['username'])
                             ->orWhere('email', $datos['username'])
                             ->groupEnd()
                             ->first();

        if (!$usuario || !password_verify($datos['password'], $usuario['password_hash'])) {
            return $this->respondError('Usuario o contraseña incorrectos.', 401);
        }

        if ((int) $usuario['status_id'] !== 1) {
            return $this->respondError('La cuenta de usuario se encuentra inactiva.', 403);
        }

        $userModel->update($usuario['id'], ['last_login' => date('Y-m-d H:i:s')]);

        $token = $this->jwt->generate([
            'id'       => $usuario['id'],
            'username' => $usuario['username'],
            'email'    => $usuario['email']
        ]);

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => 'Inicio de sesión correcto.',
            'token'   => $token,
            'user'    => [
                'id'       => $usuario['id'],
                'username' => $usuario['username'],
                'email'    => $usuario['email']
            ]
        ]);
    }

    public function me()
    {
        $token = $this->jwt->getBearerToken();
        if (!$token) {
            return $this->respondError('Token no enviado.', 401);
        }

        $payload = $this->jwt->validate($token);
        if (!$payload) {
            return $this->respondError('Token inválido o vencido.', 401);
        }

        $userModel = new UserModel();
        $usuario = $userModel->find($payload['id']);

        if (!$usuario) {
            return $this->respondError('El usuario no existe.', 404);
        }

        return $this->respondSuccess([
            'id'       => $usuario['id'],
            'username' => $usuario['username'],
            'email'    => $usuario['email']
        ], 'Perfil autenticado.');
    }
}
