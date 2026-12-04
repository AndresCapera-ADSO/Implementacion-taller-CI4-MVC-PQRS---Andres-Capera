# Sistema PQRS - Backend API (CodeIgniter 4 + JWT)

Proyecto desarrollado bajo el patrón **Modelo-Vista-Controlador (MVC)** en CodeIgniter 4 para la gestión de usuarios, roles, asignación dinámica de permisos y módulo PQRS.

**Autor:** Andres Capera

## Requisitos
- PHP 8.1+ (XAMPP / WAMP)
- Composer
- MySQL / MariaDB (`pqrs_system`)

## Instalación y Configuración

1. Instalar dependencias del framework y librería JWT:
```bash
composer install
composer require firebase/php-jwt
```

2. Renombrar `env` a `.env` y configurar la conexión a base de datos y firma JWT:
```ini
CI_ENVIRONMENT = development

database.default.hostname = localhost
database.default.database = pqrs_system
database.default.username = root
database.default.password = 
database.default.DBDriver = MySQLi

JWT_SECRET = "ClaveSecretaPQRS_AndresCapera2026*#"
JWT_EXPIRE = 3600
```

3. Importar `database/pqrs_system.sql` en phpMyAdmin o MySQL Workbench.

4. Levantar el servidor de desarrollo:
```bash
php spark serve
```

## Endpoints Principales

### Autenticación (`/api/auth`)
- `POST /api/auth/login` - Inicio de sesión y generación de token JWT.
- `GET /api/auth/me` - Perfil del usuario autenticado.

### Roles (`/api/roles`) - *Requiere Bearer Token*
- `GET /api/roles` - Listar roles.
- `GET /api/roles/{id}` - Consultar rol por ID.
- `POST /api/roles` - Crear rol.
- `PUT /api/roles/{id}` - Actualizar rol.
- `DELETE /api/roles/{id}` - Inactivar rol (borrado lógico).

### Usuarios (`/api/users`) - *Requiere Bearer Token*
- `GET /api/users` - Listar usuarios con perfil y roles.
- `GET /api/users/{id}` - Consultar usuario por ID.
- `POST /api/users` - Crear usuario, perfil y asignar roles.
- `PUT /api/users/{id}` - Actualizar datos de usuario y perfil.
- `DELETE /api/users/{id}` - Inactivar usuario.

### Asignación de Permisos (`/api/permissions`) - *Requiere Bearer Token*
- `POST /api/permissions/assign` - Asignar permisos por usuario, rol y módulo.
- `GET /api/permissions/user/{userId}` - Consultar permisos agrupados por módulo.
- `DELETE /api/permissions/revoke` - Revocar permiso específico.
