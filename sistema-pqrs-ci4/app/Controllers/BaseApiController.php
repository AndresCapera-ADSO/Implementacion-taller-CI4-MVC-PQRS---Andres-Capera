<?php

namespace App\Controllers;

use CodeIgniter\Controller;

class BaseApiController extends Controller
{
    protected function respondSuccess($data = null, string $message = 'Operación exitosa', int $code = 200)
    {
        $respuesta = [
            'status'  => 'success',
            'message' => $message
        ];

        if ($data !== null) {
            $respuesta['data'] = $data;
        }

        return $this->response->setStatusCode($code)->setJSON($respuesta);
    }

    protected function respondError(string $message, int $code = 400, $errors = null)
    {
        $respuesta = [
            'status'  => 'error',
            'message' => $message
        ];

        if ($errors !== null) {
            $respuesta['errors'] = $errors;
        }

        return $this->response->setStatusCode($code)->setJSON($respuesta);
    }
}
