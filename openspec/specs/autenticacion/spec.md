# Spec: Autenticación y perfil

**Slug:** `autenticacion` · **Ruta:** `/login`, `/api/auth/*` · **Schema:** `sis`
**Código:** `AuthController`, `AuthModel`, `AuthMiddleware`, `sis.LoginIntentosFallidos`

## Propósito
Permitir el acceso seguro al sistema y la gestión del perfil propio.

## Requirements

### Requirement: Inicio y cierre de sesión
El sistema DEBE autenticar por email y contraseña y emitir un token Bearer firmado (HMAC-SHA256 con `TOKEN_SECRET`); logout invalida la sesión del cliente.

### Requirement: Bloqueo anti fuerza bruta
El sistema DEBE bloquear intentos fallidos repetidos por email e IP, registrándolos en `sis.LoginIntentosFallidos`.

### Requirement: Cambio de contraseña forzado
El sistema DEBE exigir cambiar la contraseña en el primer ingreso cuando el usuario tenga ese indicador activo.

### Requirement: Perfil y avatar
El usuario autenticado DEBE poder ver su perfil, cambiar su contraseña y su avatar (rutas "auth-only").
