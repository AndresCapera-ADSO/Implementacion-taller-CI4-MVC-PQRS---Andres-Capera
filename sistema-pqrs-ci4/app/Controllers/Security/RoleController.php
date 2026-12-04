<?php

namespace App\Controllers\Security;

use App\Controllers\BaseApiController;
use App\Models\RoleModel;

class RoleController extends BaseApiController
{
    protected RoleModel $roleModel;

    public function __construct()
    {
        $this->roleModel = new RoleModel();
    }

    public function showAll()
    {
        return $this->respondSuccess($this->roleModel->getAll(), 'Listado de roles.');
    }

    public function showId($id = null)
    {
        $rol = $this->roleModel->find($id);
        if (!$rol) {
            return $this->respondError('El rol solicitado no existe.', 404);
        }

        return $this->respondSuccess($rol, 'Detalle del rol.');
    }

    public function create()
    {
        $datos = $this->request->getJSON(true);

        if (empty($datos['name'])) {
            return $this->respondError('El nombre del rol es requerido.', 400);
        }

        if ($this->roleModel->where('name', $datos['name'])->first()) {
            return $this->respondError('Ya existe un rol registrado con ese nombre.', 409);
        }

        $nuevoId = $this->roleModel->insert([
            'name'        => $datos['name'],
            'description' => $datos['description'] ?? null,
            'is_active'   => isset($datos['is_active']) ? (int) $datos['is_active'] : 1,
        ]);

        return $this->respondSuccess($this->roleModel->find($nuevoId), 'Rol registrado exitosamente.', 201);
    }

    public function update($id = null)
    {
        $rol = $this->roleModel->find($id);
        if (!$rol) {
            return $this->respondError('El rol solicitado no existe.', 404);
        }

        $datos = $this->request->getJSON(true);
        if (empty($datos)) {
            return $this->respondError('No hay datos para actualizar.', 400);
        }

        if (isset($datos['name']) && $datos['name'] !== $rol['name']) {
            if ($this->roleModel->where('name', $datos['name'])->where('id !=', $id)->first()) {
                return $this->respondError('Otro rol ya tiene asignado ese nombre.', 409);
            }
        }

        $camposActualizar = [];
        if (isset($datos['name']))        $camposActualizar['name'] = $datos['name'];
        if (isset($datos['description'])) $camposActualizar['description'] = $datos['description'];
        if (isset($datos['is_active']))   $camposActualizar['is_active'] = (int) $datos['is_active'];

        $this->roleModel->update($id, $camposActualizar);

        return $this->respondSuccess($this->roleModel->find($id), 'Rol actualizado.');
    }

    public function delete($id = null)
    {
        if (!$this->roleModel->find($id)) {
            return $this->respondError('El rol solicitado no existe.', 404);
        }

        $this->roleModel->update($id, ['is_active' => 0]);
        return $this->respondSuccess(null, 'Rol inactivado correctamente.');
    }
}
