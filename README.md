# Dentron Inventario

Sistema web MVC/DAO para gestión de inventario y movimientos operativos.

## Requisitos
- PHP 8.1+
- MySQL/MariaDB
- Apache con mod_rewrite
- Extensiones PDO MySQL

## Instalación
1. Copie el proyecto en la carpeta `htdocs/dentron`.
2. Importe `database/schema.sql` desde phpMyAdmin o la línea de comandos.
3. Ajuste `.env.example` como `.env` si requiere credenciales distintas.
4. Abra `http://localhost/dentron/public/`.

Usuario de demostración: `admin@dentron.local`  
Contraseña: `password`

La recuperación de contraseña genera un token visible en la interfaz para pruebas locales. En producción, configure SMTP y envíe el enlace por correo.
