<?php

namespace App\Controllers\Security;

use App\Controllers\BaseApiController;
use App\Models\ModuleRoleUserModel;
use App\Models\UserModel;
use App\Models\RoleModel;
use App\Models\ModuleModel;
use App\Models\PermissionModel;

class PermissionAssignmentController extends BaseApiController
{
    protected ModuleRoleUserModel $mruModel;
    protected UserModel $userModel;
    protected RoleModel $roleModel;
    protected ModuleModel $moduleModel;
    protected PermissionModel $permissionModel;

    public function __construct()
    {
        $this->mruModel        = new ModuleRoleUserModel();
        $this->userModel       = new UserModel();
        $this->roleModel       = new RoleModel();
        $this->moduleModel     = new ModuleModel();
        $this->permissionModel = new PermissionModel();
    }

    public function assign()
    {
        $datos = $this->request->getJSON(true);

        $obligatorios = ['user_id', 'role_id', 'module_id', 'permission_ids'];
        foreach ($obligatorios as $campo) {
            if (empty($datos[$campo])) {
                return $this->respondError("El campo {$campo} es requerido.", 400);
            }
        }

        if (!is_array($datos['permission_ids'])) {
            return $this->respondError('El campo permission_ids debe ser un arreglo.', 400);
        }

        if (!$this->userModel->find($datos['user_id'])) {
            return $this->respondError('Usuario no encontrado.', 404);
        }
        if (!$this->roleModel->find($datos['role_id'])) {
            return $this->respondError('Rol no encontrado.', 404);
        }
        if (!$this->moduleModel->find($datos['module_id'])) {
            return $this->respondError('Módulo no encontrado.', 404);
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            $asignados = 0;
            $omitidos  = 0;

            foreach ($datos['permission_ids'] as $permId) {
                if (!$this->permissionModel->find($permId)) {
                    continue;
                }

                $existe = $this->mruModel
                    ->where('user_id', $datos['user_id'])
                    ->where('role_id', $datos['role_id'])
                    ->where('module_id', $datos['module_id'])
                    ->where('permission_id', $permId)
                    ->first();

                if ($existe) {
                    $omitidos++;
                    continue;
                }

                $this->mruModel->insert([
                    'user_id'       => (int) $datos['user_id'],
                    'role_id'       => (int) $datos['role_id'],
                    'module_id'     => (int) $datos['module_id'],
                    'permission_id' => (int) $permId,
                ]);
                $asignados++;
            }

            $db->transCommit();

            return $this->respondSuccess([
                'inserted' => $asignados,
                'skipped'  => $omitidos,
            ], "Proceso finalizado. Asignados: {$asignados}, omitidos: {$omitidos}.", 201);

        } catch (\Exception $e) {
            $db->transRollback();
            return $this->respondError('Error al asignar permisos: ' . $e->getMessage(), 500);
        }
    }

    public function getUserPermissions($userId = null)
    {
        if (!$this->userModel->find($userId)) {
            return $this->respondError('Usuario no encontrado.', 404);
        }

        $permisos = $this->mruModel->getPermissionsByUser((int) $userId);
        return $this->respondSuccess($permisos, 'Permisos del usuario.');
    }

    public function revoke()
    {
        $datos = $this->request->getJSON(true);

        $obligatorios = ['user_id', 'role_id', 'module_id', 'permission_id'];
        foreach ($obligatorios as $campo) {
            if (empty($datos[$campo])) {
                return $this->respondError("El campo {$campo} es requerido.", 400);
            }
        }

        $registro = $this->mruModel
            ->where('user_id', $datos['user_id'])
            ->where('role_id', $datos['role_id'])
            ->where('module_id', $datos['module_id'])
            ->where('permission_id', $datos['permission_id'])
            ->first();

        if (!$registro) {
            return $this->respondError('El usuario no tiene asignado ese permiso.', 404);
        }

        $this->mruModel->delete($registro['id']);
        return $this->respondSuccess(null, 'Permiso revocado.');
    }
}
