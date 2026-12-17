CREATE TABLE personas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(50) NOT NULL,
  codigo_hash CHAR(64) NOT NULL UNIQUE,
  rol ENUM('votante','admin') NOT NULL DEFAULT 'votante',
  ha_votado TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE categorias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(60) NOT NULL,
  orden INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE opciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  categoria_id INT NOT NULL,
  nombre VARCHAR(60) NOT NULL,
  orden INT NOT NULL DEFAULT 0,
  FOREIGN KEY (categoria_id) REFERENCES categorias(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE partidos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  persona_id INT NOT NULL UNIQUE,
  nombre VARCHAR(60) NOT NULL UNIQUE,
  lema VARCHAR(120) NOT NULL DEFAULT '',
  descripcion TEXT,
  estado ENUM('pendiente','aprobado','rechazado') NOT NULL DEFAULT 'pendiente',
  mensaje_admin TEXT NULL,
  creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (persona_id) REFERENCES personas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE partido_atributos (
  partido_id INT NOT NULL,
  categoria_id INT NOT NULL,
  opcion_id INT NOT NULL,
  PRIMARY KEY (partido_id, categoria_id),
  FOREIGN KEY (partido_id) REFERENCES partidos(id) ON DELETE CASCADE,
  FOREIGN KEY (categoria_id) REFERENCES categorias(id),
  FOREIGN KEY (opcion_id) REFERENCES opciones(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE propuestas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  partido_id INT NOT NULL,
  texto VARCHAR(200) NOT NULL,
  orden TINYINT NOT NULL DEFAULT 0,
  FOREIGN KEY (partido_id) REFERENCES partidos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE votos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  partido_id INT NULL,  -- NULL = voto en blanco
  FOREIGN KEY (partido_id) REFERENCES partidos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE ajustes (
  clave VARCHAR(40) PRIMARY KEY,
  valor VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE intentos_login (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ip VARCHAR(45) NOT NULL,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (ip, fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO ajustes VALUES ('fase','propuestas');

INSERT INTO categorias (id,nombre,orden) VALUES
 (1,'Forma de Estado',1),(2,'Sistema económico',2),(3,'Organización del poder',3);

INSERT INTO opciones (categoria_id,nombre,orden) VALUES
 (1,'República',1),(1,'Monarquía parlamentaria',2),(1,'Monarquía absoluta',3),(1,'Teocracia',4),(1,'Sin Estado (anarquía)',5),
 (2,'Capitalismo liberal',1),(2,'Socialdemocracia',2),(2,'Socialismo',3),(2,'Comunismo',4),(2,'Cooperativas y gremios',5),
 (3,'Centralista',1),(3,'Federal',2),(3,'Confederal',3),(3,'Autonómico',4),(3,'Asamblea directa',5);