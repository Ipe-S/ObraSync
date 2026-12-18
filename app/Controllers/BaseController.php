<?php
/**
 * SGR - Controlador Base
 * Todos los controladores extienden de esta clase.
 */

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Database;

abstract class BaseController
{
    protected Request $request;
    protected Response $response;
    protected Database $db;

    public function __construct(Request $request, Response $response)
    {
        $this->request  = $request;
        $this->response = $response;
        $this->db       = Database::getInstance();
    }

    /**
     * Obtener ID del usuario autenticado
     */
    protected function getUserId(): ?string
    {
        return Session::getUserId();
    }

    /**
     * Obtener rol del usuario autenticado
     */
    protected function getUserRole(): ?string
    {
        return Session::getUserRole();
    }

    /**
     * Validar campos requeridos en el body
     * 
     * @param array $fields Campos requeridos
     * @return array|null Datos validados o null si falla
     */
    protected function validateRequired(array $fields): ?array
    {
        $body = $this->request->getBody();
        $errors = [];

        foreach ($fields as $field) {
            if (!isset($body[$field]) || (is_string($body[$field]) && trim($body[$field]) === '')) {
                $errors[] = "El campo '{$field}' es obligatorio.";
            }
        }

        if (!empty($errors)) {
            $this->response->error('Datos incompletos.', 422, $errors);
            return null;
        }

        return $body;
    }

    /**
     * Sanitizar string de entrada
     */
    protected function sanitize(string $value): string
    {
        return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Validar formato UUID
     */
    protected function isValidUuid(string $value): bool
    {
        return (bool) preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i',
            $value
        );
    }
}
