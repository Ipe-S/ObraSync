<?php
/**
 * SGR - Objeto Request
 * Encapsula la solicitud HTTP entrante.
 */

namespace App\Core;

class Request
{
    private string $method;
    private string $uri;
    private string $path;
    private array $query;
    private array $body;
    private array $headers;

    public function __construct()
    {
        $this->method  = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $this->uri     = $_SERVER['REQUEST_URI'] ?? '/';
        $this->path    = $this->parsePath();
        $this->query   = $_GET;
        $this->body    = $this->parseBody();
        $this->headers = $this->parseHeaders();
    }

    /**
     * Extraer path limpio sin query string
     */
    private function parsePath(): string
    {
        $path = parse_url($this->uri, PHP_URL_PATH) ?: '/';
        // Remover trailing slash excepto en root
        return $path !== '/' ? rtrim($path, '/') : $path;
    }

    /**
     * Parsear body según content-type
     */
    private function parseBody(): array
    {
        if (in_array($this->method, ['POST', 'PUT', 'PATCH', 'DELETE'])) {
            $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

            if (str_contains($contentType, 'application/json')) {
                $raw = file_get_contents('php://input');
                $decoded = json_decode($raw, true);
                return is_array($decoded) ? $decoded : [];
            }

            return $_POST;
        }
        return [];
    }

    /**
     * Extraer headers HTTP
     */
    private function parseHeaders(): array
    {
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $headerName = str_replace('_', '-', substr($key, 5));
                $headers[strtolower($headerName)] = $value;
            }
        }
        return $headers;
    }

    // ========================================================
    // GETTERS
    // ========================================================

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getUri(): string
    {
        return $this->uri;
    }

    public function getQuery(string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->query;
        }
        return $this->query[$key] ?? $default;
    }

    public function getBody(string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->body;
        }
        return $this->body[$key] ?? $default;
    }

    public function getHeader(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    public function getAllHeaders(): array
    {
        return $this->headers;
    }

    /**
     * Obtener token Bearer del header Authorization
     */
    public function getBearerToken(): ?string
    {
        $auth = $this->getHeader('authorization');
        if ($auth && str_starts_with($auth, 'Bearer ')) {
            return substr($auth, 7);
        }
        return null;
    }

    /**
     * Verificar si la solicitud espera JSON
     */
    public function expectsJson(): bool
    {
        $accept = $this->getHeader('accept') ?? '';
        return str_contains($accept, 'application/json') 
            || str_contains($accept, '*/*')
            || $this->isAjax();
    }

    /**
     * Verificar si es una solicitud AJAX/Fetch
     */
    public function isAjax(): bool
    {
        return $this->getHeader('x-requested-with') === 'XMLHttpRequest'
            || $this->getHeader('accept') === 'application/json';
    }

    /**
     * Obtener IP del cliente.
     *
     * Solo se confía en REMOTE_ADDR (la IP real de la conexión TCP vista por
     * Apache/Docker). NO se usan X-Forwarded-For / X-Real-IP: en el
     * despliegue actual no hay ningún reverse proxy de confianza delante de
     * Apache, por lo que esos headers los puede enviar el propio cliente con
     * cualquier valor arbitrario — confiar en ellos permitiría evadir por
     * completo cualquier control basado en IP (ej. rate limiting de login)
     * con solo cambiar el header en cada request.
     *
     * Si en el futuro se agrega un reverse proxy de confianza (ej. para
     * terminar TLS), esta función debe actualizarse para validar que
     * REMOTE_ADDR sea ese proxy antes de confiar en el header que reenvía.
     */
    public function getClientIp(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
}
