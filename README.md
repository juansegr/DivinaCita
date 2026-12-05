# 💅 DivinaCita

Aplicación web para gestionar un salón de manicure. Reemplaza el agendamiento manual (WhatsApp, llamadas y agenda de papel) por un sistema donde los clientes reservan en línea, las manicuristas ven su agenda y la administración controla pagos e informes.

> Es un proyecto académico desarrollado en pareja con una compañera manicurista que aportó la visión real del negocio. Los datos de ejemplo son ficticios.

## Qué hace

### Usuarios y seguridad
- Registro e inicio de sesión con tres roles: **cliente**, **manicurista** y **administrador**.
- Contraseñas cifradas con `password_hash` (bcrypt).
- Para registrarse como manicurista o administrador se necesita una clave maestra (tablas `roles` y `role_keys`).
- Bloqueo por intentos fallidos y recuperación de contraseña por correo, con un enlace que expira en 5 minutos.
- Token CSRF en el formulario de agendamiento.
- Consultas preparadas y transacciones (`begin_transaction`, `commit`, `rollback`).

### Agendamiento de citas
- El cliente elige manicurista, servicio, un diseño opcional (con precio adicional) y fecha y hora.
- El total se calcula en vivo (servicio + diseño).
- Las citas pasan por estados: Pendiente, Confirmada, En proceso, Completada, Cancelada y No asistió.

### Pagos
- Métodos: efectivo, transferencia, tarjeta crédito/débito, Nequi y Llave Bre.
- El efectivo queda pendiente hasta el servicio; los demás quedan pagados al agendar.
- De la tarjeta solo se guardan los **últimos 4 dígitos**.
- Se envía una factura en HTML por correo cuando el pago es inmediato.

### Informes en PDF (según el rol)
- **Cliente:** historial de citas completadas y próximas.
- **Manicurista:** sus citas del día, la semana o el mes.
- **Administrador:** citas agendadas, ingresos, clientes frecuentes, horarios más y menos ocupados, y cancelaciones.

## Tecnologías

| Capa | Tecnología |
|------|------------|
| Servidor local | XAMPP (Apache 2.4, PHP 8.2) |
| Backend | PHP con sesiones (`$_SESSION`) |
| Base de datos | MariaDB 10.4, administrada con phpMyAdmin 5.2.1 |
| Acceso a datos | `mysqli` con consultas preparadas y transacciones |
| Correo | PHPMailer por SMTP de Gmail (STARTTLS, puerto 587) |
| PDF | TCPDF |
| Frontend | HTML5, CSS3 (Grid y Flexbox) y JavaScript puro, sin frameworks |

## Base de datos

Base `divinacita` (MariaDB). Tiene llaves foráneas entre `cita`, `cliente`, `manicurista`, `detalle_cita` y `pago`.

| Tipo | Tablas |
|------|--------|
| Personas y acceso | `usuarios`, `cliente`, `manicurista`, `roles`, `role_keys` |
| Catálogos | `servicio`, `diseno`, `estado_cita`, `metodo_pago`, `horario_manicurista` |
| Movimiento | `cita`, `detalle_cita`, `pago` |

## Cómo ejecutarlo en local

1. Instala [XAMPP](https://www.apachefriends.org/) (PHP 8.2) e inicia **Apache** y **MySQL/MariaDB**.
2. Copia la carpeta del proyecto dentro de `htdocs`.
3. En phpMyAdmin crea la base `divinacita` e importa el archivo `.sql` de la carpeta `database/`.
4. Copia `config.example.php` como `config.php` y completa tus datos de conexión a la base de datos.
5. Para el envío de correos, configura en `config.php` una cuenta de Gmail con **contraseña de aplicación** (no tu contraseña normal).
6. Abre `http://localhost/<nombre-de-la-carpeta>/` en el navegador.

## Estado y mejoras pendientes

- Se eliminó la tabla `calendario`.
- Falta decidir qué hacer con la tabla `recuperar`.
- Hay campos de pago duplicados en la tabla `cita` que se pueden depurar.

## Autoría

Proyecto académico desarrollado en pareja. Contacto: [LinkedIn](https://www.linkedin.com/in/juan-sebastian-giraldo-roldan-820ba7293)
