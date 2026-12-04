SET sql_require_primary_key = 0;

CREATE TABLE `administradores` (
  `id_admin` int(11) NOT NULL,
  `usuario` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `estado` tinyint(4) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `banners` (
  `id_banner` int(11) NOT NULL,
  `titulo` varchar(150) NOT NULL,
  `ruta_imagen` varchar(255) NOT NULL,
  `ruta_imagen_mobile` varchar(255) DEFAULT NULL,
  `enlace` varchar(255) DEFAULT '#',
  `estado` tinyint(4) DEFAULT 1,
  `orden` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `categorias` (
  `id_categoria` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `estado` tinyint(4) DEFAULT 1,
  `imagen` varchar(255) DEFAULT NULL,
  `img_scale` decimal(5,2) DEFAULT 1.00,
  `img_pos_x` decimal(5,2) DEFAULT 50.00,
  `img_pos_y` decimal(5,2) DEFAULT 50.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `especificaciones` (
  `id_especificacion` int(11) NOT NULL,
  `id_producto` int(11) DEFAULT NULL,
  `nombre_atributo` varchar(150) NOT NULL,
  `valor_atributo` varchar(200) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `estadisticas` (
  `clave` varchar(50) NOT NULL,
  `valor` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `filtros_categoria` (
  `id_filtro` int(11) NOT NULL,
  `id_categoria` int(11) NOT NULL,
  `campo` varchar(50) NOT NULL,
  `label` varchar(100) NOT NULL,
  `tipo` varchar(20) NOT NULL DEFAULT 'checkbox',
  `orden` int(11) NOT NULL DEFAULT 0,
  `estado` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `filtro_opciones` (
  `id_opcion` int(11) NOT NULL,
  `id_filtro` int(11) NOT NULL,
  `valor` varchar(100) NOT NULL,
  `orden` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `galeria_imagenes` (
  `id_imagen` int(11) NOT NULL,
  `id_producto` int(11) DEFAULT NULL,
  `ruta_imagen` varchar(255) NOT NULL,
  `img_principal` tinyint(4) DEFAULT 0,
  `orden` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `marcas` (
  `id_marca` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `estado` tinyint(4) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `productos` (
  `id_producto` int(11) NOT NULL,
  `sku` varchar(100) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `id_categoria` int(11) DEFAULT NULL,
  `id_marca` int(11) DEFAULT NULL,
  `precio_regular` decimal(10,2) NOT NULL,
  `precio_oferta` decimal(10,2) DEFAULT NULL,
  `stock` int(11) DEFAULT 0,
  `estado` tinyint(4) DEFAULT 1,
  `atributos` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `visitas_diarias` (
  `fecha` date NOT NULL,
  `cantidad` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE `administradores`
  ADD PRIMARY KEY (`id_admin`),
  ADD UNIQUE KEY `usuario` (`usuario`);

ALTER TABLE `banners`
  ADD PRIMARY KEY (`id_banner`);

ALTER TABLE `categorias`
  ADD PRIMARY KEY (`id_categoria`);

ALTER TABLE `especificaciones`
  ADD PRIMARY KEY (`id_especificacion`),
  ADD KEY `id_producto` (`id_producto`),
  ADD KEY `id_producto_2` (`id_producto`),
  ADD KEY `id_producto_3` (`id_producto`);

ALTER TABLE `estadisticas`
  ADD PRIMARY KEY (`clave`);

ALTER TABLE `filtros_categoria`
  ADD PRIMARY KEY (`id_filtro`),
  ADD KEY `id_categoria` (`id_categoria`);

ALTER TABLE `filtro_opciones`
  ADD PRIMARY KEY (`id_opcion`),
  ADD KEY `id_filtro` (`id_filtro`);

ALTER TABLE `galeria_imagenes`
  ADD PRIMARY KEY (`id_imagen`),
  ADD KEY `id_producto` (`id_producto`);

ALTER TABLE `marcas`
  ADD PRIMARY KEY (`id_marca`);

ALTER TABLE `productos`
  ADD PRIMARY KEY (`id_producto`),
  ADD UNIQUE KEY `sku` (`sku`),
  ADD KEY `id_categoria` (`id_categoria`),
  ADD KEY `id_marca` (`id_marca`),
  ADD KEY `id_categoria_2` (`id_categoria`),
  ADD KEY `id_marca_2` (`id_marca`);

ALTER TABLE `visitas_diarias`
  ADD PRIMARY KEY (`fecha`);

ALTER TABLE `administradores`
  MODIFY `id_admin` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

ALTER TABLE `banners`
  MODIFY `id_banner` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

ALTER TABLE `categorias`
  MODIFY `id_categoria` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

ALTER TABLE `especificaciones`
  MODIFY `id_especificacion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13751;

ALTER TABLE `filtros_categoria`
  MODIFY `id_filtro` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=128;

ALTER TABLE `filtro_opciones`
  MODIFY `id_opcion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=256;

ALTER TABLE `galeria_imagenes`
  MODIFY `id_imagen` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=618;

ALTER TABLE `marcas`
  MODIFY `id_marca` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

ALTER TABLE `productos`
  MODIFY `id_producto` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=390;

ALTER TABLE `especificaciones`
  ADD CONSTRAINT `especificaciones_ibfk_1` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON DELETE CASCADE;

ALTER TABLE `filtros_categoria`
  ADD CONSTRAINT `filtros_categoria_ibfk_1` FOREIGN KEY (`id_categoria`) REFERENCES `categorias` (`id_categoria`);

ALTER TABLE `filtro_opciones`
  ADD CONSTRAINT `filtro_opciones_ibfk_1` FOREIGN KEY (`id_filtro`) REFERENCES `filtros_categoria` (`id_filtro`);

ALTER TABLE `galeria_imagenes`
  ADD CONSTRAINT `galeria_imagenes_ibfk_1` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON DELETE CASCADE;
COMMIT;
