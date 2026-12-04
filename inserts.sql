SET sql_require_primary_key = 0;

-- Categorías
INSERT INTO `categorias` (`id_categoria`, `nombre`, `estado`) VALUES
  (1, 'Audífonos a cable', 1),
  (2, 'Audífonos inalámbricos', 1),
  (3, 'Equipos de sonido', 1),
  (4, 'Cables', 1),
  (5, 'Cargadores', 1),
  (6, 'Power banks', 1);

-- Marcas
INSERT INTO `marcas` (`id_marca`, `nombre`, `estado`) VALUES
  (1, 'JBL', 1),
  (2, 'SOUNDCORE', 1),
  (3, 'SOUNDPEATS', 1);

-- Productos
INSERT INTO `productos` (`id_producto`, `sku`, `nombre`, `id_categoria`, `id_marca`, `precio_regular`, `precio_oferta`, `stock`, `estado`, `atributos`) VALUES
  (1, 'jbl-310c', 'JBL Tune 310C', 1, 1, 115, NULL, 100, 1, '{"icon":"cable","feat":["Conector USB-C","Micrófono y control en el cable","Certificación Hi-RESS"]}'),
  (2, 'jbl-run2', 'JBL Endurance Run 2', 1, 1, 105, NULL, 100, 1, '{"icon":"cable","feat":["Diseño deportivo","Ajuste seguro para correr"]}'),
  (3, 'jbl-q50', 'JBL Quantum 50', 1, 1, 115, NULL, 100, 1, '{"icon":"gamer","feat":["Audífono gamer in-ear","Micrófono en el cable"]}'),
  (4, 'jbl-t110', 'JBL Tune 110', 1, 1, 45, NULL, 100, 1, '{"icon":"cable","feat":["Conector de 3.5 mm","Micrófono y control en el cable"]}'),
  (5, 'endurance-pace', 'Endurance Pace', 2, 1, 0, NULL, 100, 1, '{"icon":"cable","feat":["Monitor in-ear (IEM)","Cable desmontable"]}'),
  (6, 'endurance-race2', 'Endurance Race 2', 2, 1, 0, NULL, 100, 1, '{"icon":"cable","feat":["Monitor in-ear (IEM)"]}'),
  (7, 'jbl-endurance-run-3', 'JBL Endurance Run 3', 1, 1, 0, NULL, 100, 1, '{"icon":"hook","feat":["Ganchos Bluetooth para tus IEM","Convierte tu audífono en inalámbrico"]}'),
  (8, 'jbl-sense-lite', 'JBL Sense Lite', 2, 1, 0, NULL, 100, 1, '{"icon":"hook","feat":["Ganchos Bluetooth para tus IEM","Convierte tu audífono en inalámbrico"]}'),
  (9, 'jbl-tune-770nc', 'JBL Tune 770NC', 2, 1, 0, NULL, 100, 1, '{"icon":"tws","feat":null}'),
  (10, 'jbl-vibe-beam-2', 'JBL Vibe Beam 2', 2, 1, 0, NULL, 100, 1, '{"icon":"tws","feat":null}'),
  (11, 'jbl-vibe-buds-2', 'JBL Vibe Buds 2', 2, 1, 0, NULL, 100, 1, '{"icon":"tws","feat":null}'),
  (12, 'jbl-tune-730nc', 'JBL Tune 730NC', 2, 1, 0, NULL, 100, 1, '{"icon":"tws","feat":null}'),
  (13, 'jbl-tune-780nc', 'JBL Tune 780NC', 2, 1, 0, NULL, 100, 1, '{"icon":"tws","feat":null}'),
  (14, 'jbl-tune-beam-2', 'JBL Tune Beam 2', 2, 1, 0, NULL, 100, 1, '{"icon":"open","feat":["Diseño open-ear","Deja tus oídos libres"]}'),
  (15, 'soundcore-a25', 'SOUNDCORE A25', 2, 2, 0, NULL, 100, 1, '{"icon":"tws","feat":null}'),
  (16, 'soundcore-a11i-2', 'SOUNDCORE A11i-2', 2, 2, 0, NULL, 100, 1, '{"icon":"tws","feat":null}'),
  (17, 'soundcore-aeroclip-a3388', 'SOUNDCORE Aeroclip A3388', 2, 2, 0, NULL, 100, 1, '{"icon":"tws","feat":null}'),
  (18, 'soundcore-h30i', 'SOUNDCORE Cove', 2, 2, 0, NULL, 100, 1, '{"icon":"tws","feat":null}'),
  (19, 'soundcore-liberty4nc-a3947', 'SOUNDCORE Liberty 4 NC', 2, 2, 0, NULL, 100, 1, '{"icon":"tws","feat":null}'),
  (20, 'soundcore-liberty5', 'SOUNDCORE Liberty 5', 2, 2, 0, NULL, 100, 1, '{"icon":"tws","feat":null}'),
  (21, 'soundcore-life-q30', 'SOUNDCORE Life Q30', 2, 2, 0, NULL, 100, 1, '{"icon":"tws","feat":null}'),
  (22, 'soundcore-p25', 'SOUNDCORE P25', 2, 2, 0, NULL, 100, 1, '{"icon":"tws","feat":null}'),
  (23, 'soundcore-p30i', 'SOUNDCORE P30i', 2, 2, 0, NULL, 100, 1, '{"icon":"tws","feat":null}'),
  (24, 'soundcore-p31i', 'SOUNDCORE P31i', 2, 2, 0, NULL, 100, 1, '{"icon":"tws","feat":null}'),
  (25, 'soundcore-p40i', 'SOUNDCORE P40i', 2, 2, 0, NULL, 100, 1, '{"icon":"tws","feat":null}'),
  (26, 'soundcore-space-one', 'SOUNDCORE SPACE ONE', 2, 2, 0, NULL, 100, 1, '{"icon":"tws","feat":null}'),
  (27, 'soundcore-p41i', 'SOUNDCORE P41i', 2, 2, 0, NULL, 100, 1, '{"icon":"tws","feat":null}'),
  (28, 'soundcore-q11i', 'SOUNDCORE Q11i', 2, 2, 0, NULL, 100, 1, '{"icon":"tws","feat":null}'),
  (29, 'soundcore-sport-x20-a3968', 'SOUNDCORE Sport X20', 2, 2, 0, NULL, 100, 1, '{"icon":"tws","feat":null}'),
  (30, 'soundpeats-air-4-pro', 'Soundpeats Air 4 pro', 2, 3, 0, NULL, 100, 1, '{"icon":"tws","feat":null}'),
  (31, 'soundpeats-air-5-pro', 'Soundpeats Air 5 pro', 2, 3, 0, NULL, 100, 1, '{"icon":"tws","feat":null}'),
  (32, 'soundpeats-air6-hs', 'Soundpeats Air 6 HS', 2, 3, 0, NULL, 100, 1, '{"icon":"tws","feat":null}'),
  (33, 'soundpeats-c30', 'Soundpeats C30', 2, 3, 0, NULL, 100, 1, '{"icon":"tws","feat":null}'),
  (34, 'soundpeats-space-pro', 'Soundpeats Space Pro', 2, 3, 0, NULL, 100, 1, '{"icon":"tws","feat":null}'),
  (35, 'soundpeats-t3-pro-negro', 'Soundpeats T3 Pro Negro', 2, 3, 0, NULL, 100, 1, '{"icon":"tws","feat":null}'),
  (36, 'sounpeats-pop-clip-30hrs', 'Soundpeats Pop Clip 30hrs', 2, 3, 0, NULL, 100, 1, '{"icon":"tws","feat":null}');

-- Galería de imágenes (principal)
INSERT INTO `galeria_imagenes` (`id_imagen`, `id_producto`, `ruta_imagen`, `img_principal`, `orden`) VALUES
  (1, 1, 'img/jbl-tune-310c.png', 1, 1),
  (2, 2, 'img/jbl-endurance-run2.png', 1, 1),
  (3, 3, 'img/jbl-quantum50.png', 1, 1),
  (4, 4, 'img/jbl-tune-110.png', 1, 1),
  (5, 5, 'img/jbl-endurance-pace.jpeg', 1, 1),
  (6, 6, 'img/jbl-endurance-race-2.jpeg', 1, 1),
  (7, 7, 'img/jbl-endurance-run-3.jpeg', 1, 1),
  (8, 8, 'img/jbl-sense-lite.png', 1, 1),
  (9, 9, 'img/jbl-tune-770nc.png', 1, 1),
  (10, 10, 'img/jbl-vibe-beam-2.png', 1, 1),
  (11, 11, 'img/jbl-vibe-buds-2.png', 1, 1),
  (12, 12, 'img/jbl-tune-730nc.png', 1, 1),
  (13, 13, 'img/jbl-tune-780nc.png', 1, 1),
  (14, 14, 'img/jbl-tune-beam-2.png', 1, 1),
  (15, 15, 'img/soundcore-a25.png', 1, 1),
  (16, 16, 'img/soundcore-a11i-2.jpeg', 1, 1),
  (17, 17, 'img/soundcore-aeroclip-a3388.jpeg', 1, 1),
  (18, 18, 'img/soundcore-cove.jpeg', 1, 1),
  (19, 19, 'img/soundcore-liberty4nc-a3947.jpeg', 1, 1),
  (20, 20, 'img/soundcore-liberty5.jpeg', 1, 1),
  (21, 21, 'img/soundcore-life-q30.jpeg', 1, 1),
  (22, 22, 'img/soundcore-p25.png', 1, 1),
  (23, 23, 'img/soundcore-p30i.jpeg', 1, 1),
  (24, 24, 'img/soundcore-p31i.jpeg', 1, 1),
  (25, 25, 'img/soundcore-p40i.jpeg', 1, 1),
  (26, 26, 'img/soundcore-space-one.jpeg', 1, 1),
  (27, 27, 'img/soundcore-p41i.jpeg', 1, 1),
  (28, 28, 'img/soundcore-q11i.jpeg', 1, 1),
  (29, 29, 'img/soundcore-sport-x20-a3968.jpeg', 1, 1),
  (30, 30, 'img/soundpeats-air-4-pro.jpeg', 1, 1),
  (31, 31, 'img/soundpeats-air-5-por.jpeg', 1, 1),
  (32, 32, 'img/soundpeats-air-5-por.jpeg', 1, 1),
  (33, 33, 'img/soundpeats-air-5-por.jpeg', 1, 1),
  (34, 34, 'img/soundpeats-air-5-por.jpeg', 1, 1),
  (35, 35, 'img/soundpeats-air-5-por.jpeg', 1, 1),
  (36, 36, 'img/soundpeats-air-5-por.jpeg', 1, 1);

-- Especificaciones (características)
INSERT INTO `especificaciones` (`id_especificacion`, `id_producto`, `nombre_atributo`, `valor_atributo`) VALUES
  (1, 1, 'Característica', 'Conector USB-C'),
  (2, 1, 'Característica', 'Micrófono y control en el cable'),
  (3, 1, 'Característica', 'Certificación Hi-RESS'),
  (4, 2, 'Característica', 'Diseño deportivo'),
  (5, 2, 'Característica', 'Ajuste seguro para correr'),
  (6, 3, 'Característica', 'Audífono gamer in-ear'),
  (7, 3, 'Característica', 'Micrófono en el cable'),
  (8, 4, 'Característica', 'Conector de 3.5 mm'),
  (9, 4, 'Característica', 'Micrófono y control en el cable'),
  (10, 5, 'Característica', 'Monitor in-ear (IEM)'),
  (11, 5, 'Característica', 'Cable desmontable'),
  (12, 6, 'Característica', 'Monitor in-ear (IEM)'),
  (13, 7, 'Característica', 'Ganchos Bluetooth para tus IEM'),
  (14, 7, 'Característica', 'Convierte tu audífono en inalámbrico'),
  (15, 8, 'Característica', 'Ganchos Bluetooth para tus IEM'),
  (16, 8, 'Característica', 'Convierte tu audífono en inalámbrico'),
  (17, 14, 'Característica', 'Diseño open-ear'),
  (18, 14, 'Característica', 'Deja tus oídos libres');

-- Estadísticas iniciales
INSERT INTO `estadisticas` (`clave`, `valor`) VALUES ('visitas', 0);

-- Administrador (descomenta y ajusta el hash de contraseña según tu backend)
-- INSERT INTO `administradores` (`id_admin`, `usuario`, `password_hash`, `estado`) VALUES (1, 'admin', '<hash>', 1);
