<?php

namespace App\Controllers\Security;

use App\Controllers\BaseApiController;
use App\Models\UserModel;
use App\Models\ProfileModel;
use App\Models\UserRoleModel;

class UserController extends BaseApiController
{
    protected UserModel $userModel;
    protected ProfileModel $profileModel;
    protected UserRoleModel $userRoleModel;

    public function __construct()
    {
        $this->userModel     = new UserModel();
        $this->profileModel  = new ProfileModel();
        $this->userRoleModel = new UserRoleModel();
    }

    public function showAll()
    {
        return $this->respondSuccess($this->userModel->getAllWithProfile(), 'Listado de usuarios.');
    }

    public function showId($id = null)
    {
        $usuario = $this->userModel->getUserWithProfile((int) $id);
        if (!$usuario) {
            return $this->respondError('Usuario no encontrado.', 404);
        }

        return $this->respondSuccess($usuario, 'Detalle del usuario.');
    }

    public function create()
    {
        $datos = $this->request->getJSON(true);

        $obligatorios = ['username', 'email', 'password', 'status_id', 'first_name', 'last_name', 'document_type_id', 'document_number'];
        foreach ($obligatorios as $campo) {
            if (empty($datos[$campo])) {
                return $this->respondError("Falta el campo obligatorio: {$campo}.", 400);
            }
        }

        if (empty($datos['role_ids']) || !is_array($datos['role_ids'])) {
            return $this->respondError('Debe seleccionar al menos un rol para el usuario.', 400);
        }

        if ($this->userModel->where('username', $datos['username'])->first()) {
            return $this->respondError('El username ya está en uso.', 409);
        }
        if ($this->userModel->where('email', $datos['email'])->first()) {
            return $this->respondError('El correo electrónico ya está registrado.', 409);
        }
        if ($this->profileModel->where('document_number', $datos['document_number'])->first()) {
            return $this->respondError('El número de documento ya existe.', 409);
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            $userId = $this->userModel->insert([
                'username'      => $datos['username'],
                'email'         => $datos['email'],
                'password_hash' => password_hash($datos['password'], PASSWORD_DEFAULT),
                'status_id'     => (int) $datos['status_id'],
            ]);

            $this->profileModel->insert([
                'user_id'          => $userId,
                'first_name'       => $datos['first_name'],
                'last_name'        => $datos['last_name'],
                'address'          => $datos['address'] ?? null,
                'phone'            => $datos['phone'] ?? null,
                'document_type_id' => (int) $datos['document_type_id'],
                'document_number'  => $datos['document_number'],
                'photo_url'        => $datos['photo_url'] ?? null,
                'birth_date'       => $datos['birth_date'] ?? null,
            ]);

            foreach ($datos['role_ids'] as $rolId) {
                $this->userRoleModel->insert([
                    'user_id'   => $userId,
                    'role_id'   => (int) $rolId,
                    'status_id' => 1,
                ]);
            }

            $db->transCommit();
            return $this->respondSuccess($this->userModel->getUserWithProfile($userId), 'Usuario registrado correctamente.', 201);

        } catch (\Exception $e) {
            $db->transRollback();
            return $this->respondError('No se pudo registrar el usuario: ' . $e->getMessage(), 500);
        }
    }

    public function update($id = null)
    {
        $usuario = $this->userModel->find($id);
        if (!$usuario) {
            return $this->respondError('Usuario no encontrado.', 404);
        }

        $datos = $this->request->getJSON(true);
        if (empty($datos)) {
            return $this->respondError('No se recibieron datos para modificar.', 400);
        }

        if (isset($datos['username']) && $datos['username'] !== $usuario['username']) {
            if ($this->userModel->where('username', $datos['username'])->where('id !=', $id)->first()) {
                return $this->respondError('El username ya pertenece a otro usuario.', 409);
            }
        }
        if (isset($datos['email']) && $datos['email'] !== $usuario['email']) {
            if ($this->userModel->where('email', $datos['email'])->where('id !=', $id)->first()) {
                return $this->respondError('El correo ya pertenece a otro usuario.', 409);
            }
        }
        if (isset($datos['document_number'])) {
            $perfil = $this->profileModel->getByUserId((int) $id);
            if ($perfil && $datos['document_number'] !== $perfil['document_number']) {
                if ($this->profileModel->where('document_number', $datos['document_number'])->first()) {
                    return $this->respondError('El documento ya pertenece a otro perfil.', 409);
                }
            }
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            $datosUsuario = [];
            if (isset($datos['username']))  $datosUsuario['username'] = $datos['username'];
            if (isset($datos['email']))     $datosUsuario['email'] = $datos['email'];
            if (isset($datos['status_id'])) $datosUsuario['status_id'] = (int) $datos['status_id'];
            if (!empty($datos['password'])) $datosUsuario['password_hash'] = password_hash($datos['password'], PASSWORD_DEFAULT);

            if (!empty($datosUsuario)) {
                $this->userModel->update($id, $datosUsuario);
            }

            $datosPerfil = [];
            if (isset($datos['first_name']))       $datosPerfil['first_name'] = $datos['first_name'];
            if (isset($datos['last_name']))        $datosPerfil['last_name'] = $datos['last_name'];
            if (isset($datos['address']))          $datosPerfil['address'] = $datos['address'];
            if (isset($datos['phone']))            $datosPerfil['phone'] = $datos['phone'];
            if (isset($datos['document_type_id'])) $datosPerfil['document_type_id'] = (int) $datos['document_type_id'];
            if (isset($datos['document_number']))  $datosPerfil['document_number'] = $datos['document_number'];
            if (isset($datos['photo_url']))        $datosPerfil['photo_url'] = $datos['photo_url'];
            if (isset($datos['birth_date']))       $datosPerfil['birth_date'] = $datos['birth_date'];

            if (!empty($datosPerfil)) {
                $this->profileModel->where('user_id', $id)->set($datosPerfil)->update();
            }

            $db->transCommit();
            return $this->respondSuccess($this->userModel->getUserWithProfile((int) $id), 'Usuario actualizado.');

        } catch (\Exception $e) {
            $db->transRollback();
            return $this->respondError('Error al actualizar: ' . $e->getMessage(), 500);
        }
    }

    public function delete($id = null)
    {
        if (!$this->userModel->find($id)) {
            return $this->respondError('Usuario no encontrado.', 404);
        }

        $this->userModel->update($id, ['status_id' => 2]);
        return $this->respondSuccess(null, 'Usuario inactivado correctamente.');
    }
}
