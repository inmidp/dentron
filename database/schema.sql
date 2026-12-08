CREATE DATABASE IF NOT EXISTS dentron CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE dentron;

CREATE TABLE roles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL UNIQUE,
  descripcion VARCHAR(255),
  activo TINYINT(1) DEFAULT 1
);

CREATE TABLE permisos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(80) NOT NULL UNIQUE,
  nombre VARCHAR(120) NOT NULL
);

CREATE TABLE rol_permisos (
  rol_id INT NOT NULL,
  permiso_id INT NOT NULL,
  PRIMARY KEY (rol_id, permiso_id),
  FOREIGN KEY (rol_id) REFERENCES roles(id) ON DELETE CASCADE,
  FOREIGN KEY (permiso_id) REFERENCES permisos(id) ON DELETE CASCADE
);

CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  email VARCHAR(180) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  rol_id INT NOT NULL,
  activo TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (rol_id) REFERENCES roles(id)
);

CREATE TABLE password_resets (
  email VARCHAR(180) PRIMARY KEY,
  token VARCHAR(255) NOT NULL,
  expires_at DATETIME NOT NULL
);

CREATE TABLE categorias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  descripcion VARCHAR(255),
  activo TINYINT(1) DEFAULT 1
);

CREATE TABLE almacenes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  ubicacion VARCHAR(255),
  activo TINYINT(1) DEFAULT 1
);

CREATE TABLE productos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sku VARCHAR(50) NOT NULL UNIQUE,
  nombre VARCHAR(160) NOT NULL,
  categoria_id INT,
  precio DECIMAL(12,2) DEFAULT 0,
  costo DECIMAL(12,2) DEFAULT 0,
  stock_minimo INT DEFAULT 0,
  activo TINYINT(1) DEFAULT 1,
  FOREIGN KEY (categoria_id) REFERENCES categorias(id)
);

CREATE TABLE existencias (
  producto_id INT NOT NULL,
  almacen_id INT NOT NULL,
  cantidad DECIMAL(12,3) DEFAULT 0,
  PRIMARY KEY (producto_id, almacen_id),
  FOREIGN KEY (producto_id) REFERENCES productos(id),
  FOREIGN KEY (almacen_id) REFERENCES almacenes(id)
);

CREATE TABLE movimientos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tipo ENUM('entrada','salida','transferencia') NOT NULL,
  producto_id INT NOT NULL,
  almacen_origen_id INT,
  almacen_destino_id INT,
  cantidad DECIMAL(12,3) NOT NULL,
  referencia VARCHAR(100),
  notas VARCHAR(255),
  usuario_id INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (producto_id) REFERENCES productos(id),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

INSERT INTO roles(nombre, descripcion) VALUES ('Administrador','Acceso total'), ('Operador','Operaciones de inventario');
INSERT INTO permisos(codigo,nombre) VALUES
 ('catalogos.ver','Ver catálogos'), ('catalogos.editar','Editar catálogos'),
 ('movimientos.ver','Ver movimientos'), ('movimientos.crear','Crear movimientos'),
 ('usuarios.gestionar','Gestionar usuarios'), ('roles.gestionar','Gestionar roles'),
 ('evidencias.gestionar','Gestionar evidencias'), ('reportes.exportar','Exportar informes');
INSERT INTO rol_permisos SELECT 2,id FROM permisos WHERE codigo IN ('catalogos.ver','catalogos.editar','movimientos.ver','movimientos.crear','reportes.exportar');
INSERT INTO categorias(nombre,descripcion) VALUES ('Instrumental','Instrumentos dentales'), ('Consumibles','Material clínico');
INSERT INTO almacenes(nombre,ubicacion) VALUES ('Almacén principal','Recepción'), ('Consultorio 1','Primer piso');
INSERT INTO productos(sku,nombre,categoria_id,precio,costo,stock_minimo) VALUES
 ('INS-001','Pinza de algodón',1,180.00,95.00,5),
 ('CON-001','Guantes nitrilo',2,320.00,210.00,20);
INSERT INTO existencias(producto_id,almacen_id,cantidad) VALUES (1,1,24),(1,2,8),(2,1,50),(2,2,16);
INSERT INTO usuarios(nombre,email,password,rol_id) VALUES
 ('Administrador','admin@dentron.local','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',1);
