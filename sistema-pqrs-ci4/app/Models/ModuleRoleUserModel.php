<?php

namespace App\Models;

use CodeIgniter\Model;

class ModuleRoleUserModel extends Model
{
    protected $table            = 'module_role_user';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['module_id', 'role_id', 'user_id', 'permission_id'];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    public function getPermissionsByUser(int $userId)
    {
        $filas = $this->select('module.id as module_id, module.name as module_name, module.route, module.icon, permission.id as permission_id, permission.name as permission_name, role.name as role_name')
                      ->join('module', 'module.id = module_role_user.module_id')
                      ->join('permission', 'permission.id = module_role_user.permission_id')
                      ->join('role', 'role.id = module_role_user.role_id')
                      ->where('module_role_user.user_id', $userId)
                      ->orderBy('module.name', 'ASC')
                      ->findAll();

        $agrupados = [];
        foreach ($filas as $fila) {
            $modId = $fila['module_id'];
            if (!isset($agrupados[$modId])) {
                $agrupados[$modId] = [
                    'module_id'   => $fila['module_id'],
                    'module_name' => $fila['module_name'],
                    'route'       => $fila['route'],
                    'icon'        => $fila['icon'],
                    'permissions' => [],
                    'roles'       => [],
                ];
            }
            if (!in_array($fila['permission_name'], $agrupados[$modId]['permissions'])) {
                $agrupados[$modId]['permissions'][] = $fila['permission_name'];
            }
            if (!in_array($fila['role_name'], $agrupados[$modId]['roles'])) {
                $agrupados[$modId]['roles'][] = $fila['role_name'];
            }
        }

        return array_values($agrupados);
    }
}
