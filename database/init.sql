-- ============================================================
-- SGR Base - Esquema inicial (SQL Server 2022)
--
-- Contenido: seguridad/RBAC (schema sis), bloqueo de login, auditoría y
-- el seed mínimo (roles, usuario admin, módulos de Administración y
-- Auditoría). NO incluye ningún módulo de negocio.
--
-- Cómo aplicarlo (la base de datos debe existir; el script no hace USE):
--   * Recomendado:  php scripts/apply_migrations.php   (la crea si falta)
--   * Con sqlcmd:   sqlcmd -S <srv> -d <bd> -E -f 65001 -i database/init.sql
--     (-f 65001 es obligatorio: el archivo está en UTF-8)
--
-- Después de aplicarlo, fijar la contraseña del admin:
--   php scripts/seed_admin.php
--
-- Schemas: sis (seguridad, PK UNIQUEIDENTIFIER) y prc (procesos de los
-- módulos de negocio que se agreguen; PK INT IDENTITY). prc queda vacío.
-- ============================================================

IF NOT EXISTS (SELECT * FROM sys.schemas WHERE name = 'sis') EXEC('CREATE SCHEMA sis');
GO
IF NOT EXISTS (SELECT * FROM sys.schemas WHERE name = 'prc') EXEC('CREATE SCHEMA prc');
GO

-- ============================================================
-- 1. TABLAS
-- ============================================================

-- Credenciales de acceso
CREATE TABLE sis.Usuarios (
    IdUsuario               UNIQUEIDENTIFIER PRIMARY KEY DEFAULT NEWID(),
    Email                   NVARCHAR(255) NOT NULL,
    PasswordHash            NVARCHAR(255) NOT NULL,
    RequiereCambioPassword  BIT NOT NULL DEFAULT 0,
    Activo                  BIT NOT NULL DEFAULT 1,
    FechaCreacion           DATETIMEOFFSET NOT NULL DEFAULT SYSDATETIMEOFFSET(),
    FechaActualizacion      DATETIMEOFFSET NOT NULL DEFAULT SYSDATETIMEOFFSET(),
    UsuarioCreacion         NVARCHAR(150) NOT NULL DEFAULT 'SYSTEM',
    CONSTRAINT UQ_Usuarios_Email UNIQUE (Email)
);
GO

-- Datos personales (1:1 con Usuarios)
CREATE TABLE sis.UsuariosPerfiles (
    IdUsuarioPerfil     UNIQUEIDENTIFIER PRIMARY KEY DEFAULT NEWID(),
    IdUsuario           UNIQUEIDENTIFIER NOT NULL,
    Nombres             NVARCHAR(150) NOT NULL,
    Apellidos           NVARCHAR(150) NOT NULL,
    Telefono            NVARCHAR(20) NULL,
    AvatarUrl           NVARCHAR(500) NULL,
    Metadata            NVARCHAR(MAX) NULL DEFAULT '{}',
    Activo              BIT NOT NULL DEFAULT 1,
    FechaCreacion       DATETIMEOFFSET NOT NULL DEFAULT SYSDATETIMEOFFSET(),
    FechaActualizacion  DATETIMEOFFSET NOT NULL DEFAULT SYSDATETIMEOFFSET(),
    UsuarioCreacion     NVARCHAR(150) NOT NULL DEFAULT 'SYSTEM',
    CONSTRAINT UQ_UsuariosPerfiles_IdUsuario UNIQUE (IdUsuario),
    CONSTRAINT FK_UsuariosPerfiles_Usuarios FOREIGN KEY (IdUsuario)
        REFERENCES sis.Usuarios(IdUsuario) ON DELETE CASCADE
);
GO

CREATE TABLE sis.Roles (
    IdRol               UNIQUEIDENTIFIER PRIMARY KEY DEFAULT NEWID(),
    Nombre              NVARCHAR(100) NOT NULL,
    Descripcion         NVARCHAR(MAX) NULL,
    Activo              BIT NOT NULL DEFAULT 1,
    FechaCreacion       DATETIMEOFFSET NOT NULL DEFAULT SYSDATETIMEOFFSET(),
    FechaActualizacion  DATETIMEOFFSET NOT NULL DEFAULT SYSDATETIMEOFFSET(),
    UsuarioCreacion     NVARCHAR(150) NOT NULL DEFAULT 'SYSTEM',
    CONSTRAINT UQ_Roles_Nombre UNIQUE (Nombre)
);
GO

CREATE TABLE sis.UsuariosRoles (
    IdUsuarioRol        UNIQUEIDENTIFIER PRIMARY KEY DEFAULT NEWID(),
    IdUsuario           UNIQUEIDENTIFIER NOT NULL,
    IdRol               UNIQUEIDENTIFIER NOT NULL,
    Activo              BIT NOT NULL DEFAULT 1,
    FechaCreacion       DATETIMEOFFSET NOT NULL DEFAULT SYSDATETIMEOFFSET(),
    FechaActualizacion  DATETIMEOFFSET NOT NULL DEFAULT SYSDATETIMEOFFSET(),
    UsuarioCreacion     NVARCHAR(150) NOT NULL DEFAULT 'SYSTEM',
    CONSTRAINT UQ_UsuariosRoles_Usuario_Rol UNIQUE (IdUsuario, IdRol),
    CONSTRAINT FK_UsuariosRoles_Usuarios FOREIGN KEY (IdUsuario)
        REFERENCES sis.Usuarios(IdUsuario) ON DELETE CASCADE,
    CONSTRAINT FK_UsuariosRoles_Roles FOREIGN KEY (IdRol)
        REFERENCES sis.Roles(IdRol) ON DELETE CASCADE
);
GO
CREATE INDEX IX_UsuariosRoles_IdUsuario ON sis.UsuariosRoles(IdUsuario);
CREATE INDEX IX_UsuariosRoles_IdRol ON sis.UsuariosRoles(IdRol);
GO

-- Secciones del menú lateral (agrupan módulos raíz)
CREATE TABLE sis.BloquesModulos (
    IdBloque            UNIQUEIDENTIFIER PRIMARY KEY DEFAULT NEWID(),
    Nombre              NVARCHAR(100) NOT NULL,
    Orden               INT NOT NULL DEFAULT 0,
    Activo              BIT NOT NULL DEFAULT 1,
    FechaCreacion       DATETIMEOFFSET NOT NULL DEFAULT SYSDATETIMEOFFSET(),
    FechaActualizacion  DATETIMEOFFSET NOT NULL DEFAULT SYSDATETIMEOFFSET(),
    UsuarioCreacion     NVARCHAR(150) NOT NULL DEFAULT 'SYSTEM',
    CONSTRAINT UQ_BloquesModulos_Nombre UNIQUE (Nombre)
);
CREATE INDEX IX_BloquesModulos_Activo ON sis.BloquesModulos(Activo);
GO

-- Módulos/rutas del sistema (jerárquico vía IdPadre)
CREATE TABLE sis.ModulosRutas (
    IdModuloRuta        UNIQUEIDENTIFIER PRIMARY KEY DEFAULT NEWID(),
    Nombre              NVARCHAR(150) NOT NULL,
    Ruta                NVARCHAR(255) NOT NULL,
    Endpoint            NVARCHAR(255) NULL,
    Icono               NVARCHAR(100) NULL,
    Orden               INT NOT NULL DEFAULT 0,
    IdPadre             UNIQUEIDENTIFIER NULL,
    IdBloque            UNIQUEIDENTIFIER NULL,
    Habilitado          BIT NOT NULL DEFAULT 1,
    Activo              BIT NOT NULL DEFAULT 1,
    FechaCreacion       DATETIMEOFFSET NOT NULL DEFAULT SYSDATETIMEOFFSET(),
    FechaActualizacion  DATETIMEOFFSET NOT NULL DEFAULT SYSDATETIMEOFFSET(),
    UsuarioCreacion     NVARCHAR(150) NOT NULL DEFAULT 'SYSTEM',
    CONSTRAINT FK_ModulosRutas_Padre FOREIGN KEY (IdPadre)
        REFERENCES sis.ModulosRutas(IdModuloRuta),
    CONSTRAINT FK_ModulosRutas_Bloque FOREIGN KEY (IdBloque)
        REFERENCES sis.BloquesModulos(IdBloque)
);
GO
CREATE INDEX IX_ModulosRutas_IdPadre ON sis.ModulosRutas(IdPadre);
CREATE INDEX IX_ModulosRutas_IdBloque ON sis.ModulosRutas(IdBloque);
CREATE INDEX IX_ModulosRutas_Ruta ON sis.ModulosRutas(Ruta);
CREATE INDEX IX_ModulosRutas_Habilitado ON sis.ModulosRutas(Habilitado);
GO

-- Métodos HTTP que existen por módulo
CREATE TABLE sis.PermisosAcciones (
    IdPermisoAccion     UNIQUEIDENTIFIER PRIMARY KEY DEFAULT NEWID(),
    IdModuloRuta        UNIQUEIDENTIFIER NOT NULL,
    MetodoHttp          NVARCHAR(10) NOT NULL,
    Descripcion         NVARCHAR(255) NULL,
    Activo              BIT NOT NULL DEFAULT 1,
    FechaCreacion       DATETIMEOFFSET NOT NULL DEFAULT SYSDATETIMEOFFSET(),
    FechaActualizacion  DATETIMEOFFSET NOT NULL DEFAULT SYSDATETIMEOFFSET(),
    UsuarioCreacion     NVARCHAR(150) NOT NULL DEFAULT 'SYSTEM',
    CONSTRAINT UQ_PermisosAcciones_Modulo_Metodo UNIQUE (IdModuloRuta, MetodoHttp),
    CONSTRAINT CK_PermisosAcciones_MetodoHttp CHECK (MetodoHttp IN ('GET', 'POST', 'PUT', 'PATCH', 'DELETE')),
    CONSTRAINT FK_PermisosAcciones_ModulosRutas FOREIGN KEY (IdModuloRuta)
        REFERENCES sis.ModulosRutas(IdModuloRuta) ON DELETE CASCADE
);
GO
CREATE INDEX IX_PermisosAcciones_IdModuloRuta ON sis.PermisosAcciones(IdModuloRuta);
GO

-- Qué rol puede ejecutar qué acción
CREATE TABLE sis.RolesPermisos (
    IdRolPermiso        UNIQUEIDENTIFIER PRIMARY KEY DEFAULT NEWID(),
    IdRol               UNIQUEIDENTIFIER NOT NULL,
    IdPermisoAccion     UNIQUEIDENTIFIER NOT NULL,
    Activo              BIT NOT NULL DEFAULT 1,
    FechaCreacion       DATETIMEOFFSET NOT NULL DEFAULT SYSDATETIMEOFFSET(),
    FechaActualizacion  DATETIMEOFFSET NOT NULL DEFAULT SYSDATETIMEOFFSET(),
    UsuarioCreacion     NVARCHAR(150) NOT NULL DEFAULT 'SYSTEM',
    CONSTRAINT UQ_RolesPermisos_Rol_Permiso UNIQUE (IdRol, IdPermisoAccion),
    CONSTRAINT FK_RolesPermisos_Roles FOREIGN KEY (IdRol)
        REFERENCES sis.Roles(IdRol) ON DELETE CASCADE,
    CONSTRAINT FK_RolesPermisos_PermisosAcciones FOREIGN KEY (IdPermisoAccion)
        REFERENCES sis.PermisosAcciones(IdPermisoAccion) ON DELETE CASCADE
);
GO
CREATE INDEX IX_RolesPermisos_IdRol ON sis.RolesPermisos(IdRol);
CREATE INDEX IX_RolesPermisos_IdPermisoAccion ON sis.RolesPermisos(IdPermisoAccion);
GO

-- Log de intentos de login fallidos (ventana deslizante, por email y por IP)
CREATE TABLE sis.LoginIntentosFallidos (
    IdIntento       INT IDENTITY(1,1) PRIMARY KEY,
    Email           NVARCHAR(255) NOT NULL,
    IpCliente       NVARCHAR(45) NOT NULL,
    FechaIntento    DATETIMEOFFSET NOT NULL DEFAULT SYSDATETIMEOFFSET()
);
CREATE INDEX IX_LoginIntentosFallidos_Email ON sis.LoginIntentosFallidos(Email, FechaIntento);
CREATE INDEX IX_LoginIntentosFallidos_Ip ON sis.LoginIntentosFallidos(IpCliente, FechaIntento);
GO

-- Auditoría de acciones de usuario (append-only, sin FK a Usuarios a propósito)
CREATE TABLE sis.Auditoria (
    IdAuditoria    INT IDENTITY(1,1) PRIMARY KEY,
    IdUsuario      UNIQUEIDENTIFIER NULL,
    Email          NVARCHAR(255) NULL,
    Accion         NVARCHAR(100) NOT NULL,
    Entidad        NVARCHAR(100) NULL,
    IdEntidad      NVARCHAR(100) NULL,
    Detalle        NVARCHAR(MAX) NULL,
    IpCliente      NVARCHAR(45) NULL,
    FechaCreacion  DATETIMEOFFSET NOT NULL DEFAULT SYSDATETIMEOFFSET()
);
CREATE INDEX IX_Auditoria_Usuario ON sis.Auditoria(IdUsuario, FechaCreacion DESC);
CREATE INDEX IX_Auditoria_Accion  ON sis.Auditoria(Accion, FechaCreacion DESC);
CREATE INDEX IX_Auditoria_Fecha   ON sis.Auditoria(FechaCreacion DESC);
GO

-- ============================================================
-- 2. TRIGGERS: FechaActualizacion automática
-- ============================================================
CREATE TRIGGER trg_Usuarios_Updated ON sis.Usuarios AFTER UPDATE AS
BEGIN
    SET NOCOUNT ON;
    UPDATE t SET FechaActualizacion = SYSDATETIMEOFFSET()
    FROM sis.Usuarios t INNER JOIN inserted i ON t.IdUsuario = i.IdUsuario;
END;
GO
CREATE TRIGGER trg_UsuariosPerfiles_Updated ON sis.UsuariosPerfiles AFTER UPDATE AS
BEGIN
    SET NOCOUNT ON;
    UPDATE t SET FechaActualizacion = SYSDATETIMEOFFSET()
    FROM sis.UsuariosPerfiles t INNER JOIN inserted i ON t.IdUsuarioPerfil = i.IdUsuarioPerfil;
END;
GO
CREATE TRIGGER trg_Roles_Updated ON sis.Roles AFTER UPDATE AS
BEGIN
    SET NOCOUNT ON;
    UPDATE t SET FechaActualizacion = SYSDATETIMEOFFSET()
    FROM sis.Roles t INNER JOIN inserted i ON t.IdRol = i.IdRol;
END;
GO
CREATE TRIGGER trg_UsuariosRoles_Updated ON sis.UsuariosRoles AFTER UPDATE AS
BEGIN
    SET NOCOUNT ON;
    UPDATE t SET FechaActualizacion = SYSDATETIMEOFFSET()
    FROM sis.UsuariosRoles t INNER JOIN inserted i ON t.IdUsuarioRol = i.IdUsuarioRol;
END;
GO
CREATE TRIGGER trg_BloquesModulos_Updated ON sis.BloquesModulos AFTER UPDATE AS
BEGIN
    SET NOCOUNT ON;
    UPDATE t SET FechaActualizacion = SYSDATETIMEOFFSET()
    FROM sis.BloquesModulos t INNER JOIN inserted i ON t.IdBloque = i.IdBloque;
END;
GO
CREATE TRIGGER trg_ModulosRutas_Updated ON sis.ModulosRutas AFTER UPDATE AS
BEGIN
    SET NOCOUNT ON;
    UPDATE t SET FechaActualizacion = SYSDATETIMEOFFSET()
    FROM sis.ModulosRutas t INNER JOIN inserted i ON t.IdModuloRuta = i.IdModuloRuta;
END;
GO
CREATE TRIGGER trg_PermisosAcciones_Updated ON sis.PermisosAcciones AFTER UPDATE AS
BEGIN
    SET NOCOUNT ON;
    UPDATE t SET FechaActualizacion = SYSDATETIMEOFFSET()
    FROM sis.PermisosAcciones t INNER JOIN inserted i ON t.IdPermisoAccion = i.IdPermisoAccion;
END;
GO
CREATE TRIGGER trg_RolesPermisos_Updated ON sis.RolesPermisos AFTER UPDATE AS
BEGIN
    SET NOCOUNT ON;
    UPDATE t SET FechaActualizacion = SYSDATETIMEOFFSET()
    FROM sis.RolesPermisos t INNER JOIN inserted i ON t.IdRolPermiso = i.IdRolPermiso;
END;
GO

-- ============================================================
-- 3. SEED: roles, usuario admin, módulos y permisos
-- ============================================================
INSERT INTO sis.Roles (IdRol, Nombre, Descripcion) VALUES
    ('A0EEBC99-9C0B-4EF8-BB6D-6BB9BD380A11', N'admin',    N'Administrador del sistema con acceso total'),
    ('B0EEBC99-9C0B-4EF8-BB6D-6BB9BD380A22', N'operador', N'Usuario operativo con acceso limitado'),
    ('C0EEBC99-9C0B-4EF8-BB6D-6BB9BD380A33', N'auditor', N'Solo lectura para auditoría');
GO

-- La contraseña real se fija con scripts/seed_admin.php (este hash NO sirve para entrar)
INSERT INTO sis.Usuarios (IdUsuario, Email, PasswordHash, Activo) VALUES
    ('D0EEBC99-9C0B-4EF8-BB6D-6BB9BD380A44', N'admin@sgr.local',
     N'$2y$12$placeholder.hash.will.be.set.by.seed.script000000000000', 1);
INSERT INTO sis.UsuariosPerfiles (IdUsuario, Nombres, Apellidos) VALUES
    ('D0EEBC99-9C0B-4EF8-BB6D-6BB9BD380A44', N'Administrador', N'Sistema');
INSERT INTO sis.UsuariosRoles (IdUsuario, IdRol) VALUES
    ('D0EEBC99-9C0B-4EF8-BB6D-6BB9BD380A44', 'A0EEBC99-9C0B-4EF8-BB6D-6BB9BD380A11');
GO

-- Módulos raíz
INSERT INTO sis.ModulosRutas (IdModuloRuta, Nombre, Ruta, Endpoint, Icono, Orden, IdPadre, Habilitado) VALUES
    ('E0EEBC99-9C0B-4EF8-BB6D-6BB9BD380A55', N'Dashboard',      '/dashboard', '/api/dashboard', 'dashboard', 1, NULL, 1),
    ('F0EEBC99-9C0B-4EF8-BB6D-6BB9BD380A66', N'Administración', '/admin',     NULL,             'settings',  2, NULL, 1),
    ('10EEBC99-9C0B-4EF8-BB6D-6BB9BD380A77', N'Auditoría',      '/auditoria', '/api/auditoria', 'shield',    3, NULL, 1);
-- Submódulos de Administración
INSERT INTO sis.ModulosRutas (IdModuloRuta, Nombre, Ruta, Endpoint, Icono, Orden, IdPadre, Habilitado) VALUES
    ('20EEBC99-9C0B-4EF8-BB6D-6BB9BD380A88', N'Gestión de Usuarios', '/admin/usuarios', '/api/admin/usuarios', 'users', 1, 'F0EEBC99-9C0B-4EF8-BB6D-6BB9BD380A66', 1),
    ('30EEBC99-9C0B-4EF8-BB6D-6BB9BD380A99', N'Gestión de Roles',    '/admin/roles',    '/api/admin/roles',    'key',   2, 'F0EEBC99-9C0B-4EF8-BB6D-6BB9BD380A66', 1),
    ('40EEBC99-9C0B-4EF8-BB6D-6BB9BD380AAA', N'Gestor de Módulos',   '/admin/modulos',  '/api/admin/modulos',  'grid',  3, 'F0EEBC99-9C0B-4EF8-BB6D-6BB9BD380A66', 1);
GO

-- Permisos (métodos HTTP por módulo). Las subrutas (p. ej. /admin/usuarios/roles,
-- /admin/modulos/bloques) heredan el permiso del módulo por prefijo (RBACMiddleware).
INSERT INTO sis.PermisosAcciones (IdPermisoAccion, IdModuloRuta, MetodoHttp, Descripcion) VALUES
    ('50EEBC99-9C0B-4EF8-BB6D-6BB9BD380BBB', 'E0EEBC99-9C0B-4EF8-BB6D-6BB9BD380A55', 'GET',    N'Ver dashboard'),
    ('60EEBC99-9C0B-4EF8-BB6D-6BB9BD380CCC', '20EEBC99-9C0B-4EF8-BB6D-6BB9BD380A88', 'GET',    N'Listar usuarios'),
    ('70EEBC99-9C0B-4EF8-BB6D-6BB9BD380DDD', '20EEBC99-9C0B-4EF8-BB6D-6BB9BD380A88', 'POST',   N'Crear usuario'),
    ('80EEBC99-9C0B-4EF8-BB6D-6BB9BD380EEE', '20EEBC99-9C0B-4EF8-BB6D-6BB9BD380A88', 'PUT',    N'Editar usuario'),
    ('90EEBC99-9C0B-4EF8-BB6D-6BB9BD380FFF', '20EEBC99-9C0B-4EF8-BB6D-6BB9BD380A88', 'PATCH',  N'Bloquear/Desbloquear usuario'),
    ('91EEBC99-9C0B-4EF8-BB6D-6BB9BD380F01', '20EEBC99-9C0B-4EF8-BB6D-6BB9BD380A88', 'DELETE', N'Eliminar usuario'),
    ('A1EEBC99-9C0B-4EF8-BB6D-6BB9BD381AAA', '30EEBC99-9C0B-4EF8-BB6D-6BB9BD380A99', 'GET',    N'Listar roles'),
    ('B1EEBC99-9C0B-4EF8-BB6D-6BB9BD381BBB', '30EEBC99-9C0B-4EF8-BB6D-6BB9BD380A99', 'POST',   N'Crear rol'),
    ('C1EEBC99-9C0B-4EF8-BB6D-6BB9BD381CCC', '30EEBC99-9C0B-4EF8-BB6D-6BB9BD380A99', 'PUT',    N'Editar rol'),
    ('D1EEBC99-9C0B-4EF8-BB6D-6BB9BD381DDD', '30EEBC99-9C0B-4EF8-BB6D-6BB9BD380A99', 'PATCH',  N'Activar/Desactivar rol'),
    ('D2EEBC99-9C0B-4EF8-BB6D-6BB9BD381DE1', '30EEBC99-9C0B-4EF8-BB6D-6BB9BD380A99', 'DELETE', N'Eliminar rol'),
    ('E1EEBC99-9C0B-4EF8-BB6D-6BB9BD381EEE', '40EEBC99-9C0B-4EF8-BB6D-6BB9BD380AAA', 'GET',    N'Listar módulos'),
    ('F1EEBC99-9C0B-4EF8-BB6D-6BB9BD381FFF', '40EEBC99-9C0B-4EF8-BB6D-6BB9BD380AAA', 'POST',   N'Crear módulo'),
    ('A2EEBC99-9C0B-4EF8-BB6D-6BB9BD382AAA', '40EEBC99-9C0B-4EF8-BB6D-6BB9BD380AAA', 'PUT',    N'Editar módulo'),
    ('B2EEBC99-9C0B-4EF8-BB6D-6BB9BD382BBB', '40EEBC99-9C0B-4EF8-BB6D-6BB9BD380AAA', 'PATCH',  N'Habilitar/deshabilitar módulo'),
    ('C2EEBC99-9C0B-4EF8-BB6D-6BB9BD382CCC', '40EEBC99-9C0B-4EF8-BB6D-6BB9BD380AAA', 'DELETE', N'Eliminar módulo'),
    ('D3EEBC99-9C0B-4EF8-BB6D-6BB9BD382DDD', '10EEBC99-9C0B-4EF8-BB6D-6BB9BD380A77', 'GET',    N'Ver registros de auditoría');
GO

-- admin: acceso total a todo lo sembrado
INSERT INTO sis.RolesPermisos (IdRol, IdPermisoAccion)
SELECT 'A0EEBC99-9C0B-4EF8-BB6D-6BB9BD380A11', IdPermisoAccion FROM sis.PermisosAcciones;
-- operador: Dashboard + Usuarios (solo lectura)
INSERT INTO sis.RolesPermisos (IdRol, IdPermisoAccion) VALUES
    ('B0EEBC99-9C0B-4EF8-BB6D-6BB9BD380A22', '50EEBC99-9C0B-4EF8-BB6D-6BB9BD380BBB'),
    ('B0EEBC99-9C0B-4EF8-BB6D-6BB9BD380A22', '60EEBC99-9C0B-4EF8-BB6D-6BB9BD380CCC');
-- auditor: Dashboard + Auditoría (solo lectura)
INSERT INTO sis.RolesPermisos (IdRol, IdPermisoAccion) VALUES
    ('C0EEBC99-9C0B-4EF8-BB6D-6BB9BD380A33', '50EEBC99-9C0B-4EF8-BB6D-6BB9BD380BBB'),
    ('C0EEBC99-9C0B-4EF8-BB6D-6BB9BD380A33', 'D3EEBC99-9C0B-4EF8-BB6D-6BB9BD382DDD');
GO

-- ============================================================
-- 4. VISTAS
-- ============================================================
CREATE OR ALTER VIEW sis.vw_ResumenUsuarios AS
SELECT u.IdUsuario, u.Email, u.Activo, up.Nombres, up.Apellidos, up.Telefono,
       u.FechaCreacion, u.FechaActualizacion
FROM sis.Usuarios u
LEFT JOIN sis.UsuariosPerfiles up ON up.IdUsuario = u.IdUsuario;
GO

CREATE OR ALTER VIEW sis.vw_MatrizPermisos AS
SELECT r.IdRol, r.Nombre AS NombreRol, mr.IdModuloRuta, mr.Nombre AS NombreModulo, mr.Ruta,
       pa.MetodoHttp, pa.Descripcion AS DescripcionPermiso,
       CASE WHEN rp.IdRolPermiso IS NOT NULL THEN 1 ELSE 0 END AS TienePermiso
FROM sis.Roles r
CROSS JOIN sis.PermisosAcciones pa
JOIN sis.ModulosRutas mr ON mr.IdModuloRuta = pa.IdModuloRuta
LEFT JOIN sis.RolesPermisos rp ON rp.IdRol = r.IdRol AND rp.IdPermisoAccion = pa.IdPermisoAccion
WHERE r.Activo = 1 AND mr.Activo = 1 AND pa.Activo = 1;
GO
