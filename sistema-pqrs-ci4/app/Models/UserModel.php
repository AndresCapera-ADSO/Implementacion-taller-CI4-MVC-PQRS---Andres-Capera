<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'user';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['username', 'email', 'password_hash', 'status_id', 'last_login'];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    public function getAllWithProfile()
    {
        $lista = $this->select('user.id, user.username, user.email, user.status_id, user.last_login, user.created_at, user.updated_at, user_status.name as status_name')
                      ->join('user_status', 'user_status.id = user.status_id')
                      ->orderBy('user.id', 'ASC')
                      ->findAll();

        $profileModel = new ProfileModel();
        $userRoleModel = new UserRoleModel();

        foreach ($lista as &$item) {
            $item['profile'] = $profileModel->getByUserId($item['id']);
            $item['roles']   = $userRoleModel->getRolesByUserId($item['id']);
        }

        return $lista;
    }

    public function getUserWithProfile(int $id)
    {
        $usuario = $this->select('user.id, user.username, user.email, user.status_id, user.last_login, user.created_at, user.updated_at, user_status.name as status_name')
                        ->join('user_status', 'user_status.id = user.status_id')
                        ->where('user.id', $id)
                        ->first();

        if (!$usuario) {
            return null;
        }

        $profileModel = new ProfileModel();
        $userRoleModel = new UserRoleModel();

        $usuario['profile'] = $profileModel->getByUserId($id);
        $usuario['roles']   = $userRoleModel->getRolesByUserId($id);

        return $usuario;
    }
}
