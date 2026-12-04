<?php

namespace App\Models;

use CodeIgniter\Model;

class PqrsStatusModel extends Model
{
    protected $table            = 'pqrs_status';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['name', 'description', 'color'];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
}
