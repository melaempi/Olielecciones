DELETE FROM votos;
ALTER TABLE votos AUTO_INCREMENT = 1;
UPDATE personas SET ha_votado = 0;
UPDATE ajustes SET valor = 'votacion' WHERE clave = 'fase';