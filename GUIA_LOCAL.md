# Cómo instalar y correr el proyecto en tu PC (sin Codespaces)

## 1. Archivos nuevos/modificados que debes copiar a tu proyecto

Copia estos archivos a la raíz del proyecto (reemplazan a los que ya tenías, excepto los marcados como nuevos):

- `auth.php` **(nuevo)** — login, sesión y registro en bitácora
- `login.php` **(nuevo)**
- `registro.php` **(nuevo)**
- `logout.php` **(nuevo)**
- `bitacora.php` **(nuevo, opcional)** — para ver la tabla `log`
- `header.php` (reemplaza al tuyo)
- `index.php` (reemplaza al tuyo)
- `listar.php` (reemplaza al tuyo)
- `crear.php` (reemplaza al tuyo)
- `editar.php` (reemplaza al tuyo)
- `eliminar.php` (reemplaza al tuyo)
- `schema.sql` → guárdalo como `db/schema.sql` (reemplaza al tuyo)

No toques `conexion.php` ni `footer.php`.

## 2. Instalar PHP y PostgreSQL localmente

**Windows:** instala [PHP](https://windows.php.net/download) (8.x, agrégalo al PATH) y [PostgreSQL](https://www.postgresql.org/download/windows/). Durante la instalación de PostgreSQL define una contraseña para el usuario `postgres`.

**macOS:** `brew install php postgresql@16` y luego `brew services start postgresql@16`.

**Linux (Debian/Ubuntu):** `sudo apt install php php-pgsql postgresql`.

Verifica que `php -v` y `psql --version` funcionen en la terminal.

## 3. Crear la base de datos y las tablas

```bash
# crea la base de datos
createdb -U postgres tienda

# carga el esquema (productos, usuarios, log)
psql -U postgres -d tienda -f db/schema.sql
```

Si tu usuario/clave de PostgreSQL no son `postgres`/`postgres`, define variables de entorno antes de levantar PHP (o edita los valores por defecto en `conexion.php`):

```bash
export DB_HOST=localhost
export DB_PORT=5432
export DB_NAME=tienda
export DB_USER=postgres
export DB_PASS=tu_password
```

En Windows (PowerShell): `$env:DB_PASS="tu_password"` (y equivalentes para las demás).

## 4. Levantar el servidor PHP

Desde la carpeta raíz del proyecto:

```bash
php -S localhost:8080
```

Abre `http://localhost:8080/index.php` en el navegador.

## 5. Primer uso

1. Entra a `http://localhost:8080/registro.php` y crea tu primer usuario.
2. Inicia sesión en `http://localhost:8080/login.php`.
3. Usa el menú (Crear, Consultar, Modificar, Eliminar, Cerrar sesión).
4. Verifica la bitácora en `http://localhost:8080/bitacora.php` — debe mostrar cada acción con fecha/hora, usuario, tipo, detalle e IP.

## 6. Qué cambió respecto al proyecto original

| Requisito | Implementación |
|---|---|
| Login propio con contraseña encriptada | `login.php` + `password_verify()`, hash bcrypt guardado en `usuarios.password_hash` |
| Registro de usuario | `registro.php` + `password_hash()` |
| CRUD funcionando | Igual que antes (`crear.php`, `listar.php`, `editar.php`, `eliminar.php`), ahora protegido por sesión |
| Menú con 5 opciones | `header.php`: Crear / Consultar / Modificar / Eliminar / Cerrar sesión (solo visible con sesión activa) |
| Base de datos operativa | PostgreSQL, sin cambios de motor |
| Tabla Log / bitácora | Tabla `log` (`db/schema.sql`) + función `registrar_log()` en `auth.php`, llamada desde cada operación |

## 7. Roles: cliente y admin

Todo usuario que se registra en `registro.php` queda con rol **cliente** por defecto (solo puede usar Consultar y Cerrar sesión). Para tener un **admin** (acceso a Crear, Modificar, Eliminar y a la bitácora), regístrate normalmente y luego asciende ese usuario directo en la base de datos:

```bash
sudo -u postgres psql -d tienda -c "UPDATE usuarios SET rol = 'admin' WHERE nombre_usuario = 'tu_usuario';"
```

Cierra sesión y vuelve a entrar para que el cambio de rol se refleje (el rol se guarda en la sesión al hacer login).

### Sobre "contraseña encriptada"

`password_hash()` no es encriptación reversible, es **hashing** (bcrypt) — es la práctica recomendada porque ni siquiera el desarrollador puede recuperar la contraseña original, solo verificarla con `password_verify()`. Esto es más seguro que un cifrado reversible y cumple el requisito de "no guardar contraseñas en texto plano".
