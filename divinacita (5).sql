-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 01-10-2025 a las 18:59:47
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `divinacita`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `calendario`
--

CREATE TABLE `calendario` (
  `id_calendario` int(11) NOT NULL,
  `fechayhora_calendario` datetime DEFAULT NULL,
  `dia_calendario` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cancelacion`
--

CREATE TABLE `cancelacion` (
  `id_cancelacion` int(11) NOT NULL,
  `id_cita_cancelada` int(11) DEFAULT NULL,
  `motivo_cancelacion` varchar(255) DEFAULT NULL,
  `fecha_cancelacion` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cita`
--

CREATE TABLE `cita` (
  `id_cita` int(11) NOT NULL,
  `id_cliente_cita` int(11) DEFAULT NULL,
  `id_manicurista_cita` int(11) DEFAULT NULL,
  `fechayhora_cita` datetime DEFAULT NULL,
  `estado_cita` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `cita`
--

INSERT INTO `cita` (`id_cita`, `id_cliente_cita`, `id_manicurista_cita`, `fechayhora_cita`, `estado_cita`) VALUES
(3, 3, 2, '2025-09-16 19:02:00', 'Confirmada'),
(7, 5, 2, '2025-09-18 17:08:00', 'Completada'),
(9, 5, 2, '2025-09-25 20:01:00', 'Pendiente'),
(12, 3, 2, '2025-09-25 09:02:00', 'Pendiente'),
(13, 4, 4, '2025-09-30 09:07:00', 'Pendiente'),
(14, 5, 2, '2025-09-30 09:10:00', 'Cancelada'),
(20, 3, 4, '2025-09-24 11:42:00', 'Pendiente'),
(23, 3, 4, '2025-09-27 09:50:00', 'Pendiente'),
(24, 5, 2, '2025-09-27 15:37:00', 'Pendiente'),
(25, 6, 4, '2025-10-09 17:00:00', 'Pendiente');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cliente`
--

CREATE TABLE `cliente` (
  `id_cliente` int(11) NOT NULL,
  `nombre_cliente` varchar(100) DEFAULT NULL,
  `apellido_cliente` varchar(100) DEFAULT NULL,
  `tel_cliente` varchar(15) DEFAULT NULL,
  `correo_cliente` varchar(100) DEFAULT NULL,
  `id_calendario_cliente` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `cliente`
--

INSERT INTO `cliente` (`id_cliente`, `nombre_cliente`, `apellido_cliente`, `tel_cliente`, `correo_cliente`, `id_calendario_cliente`) VALUES
(1, 'Juan Sebastian', 'Giraldo', '321', 'juanse20@elpoli.edu.co', NULL),
(2, 'Luz Adriana', 'Herrera', '312', 'adriana02340@hotmail.com', NULL),
(3, 'Brayan', 'Otalvaro', '324', 'brayan1020@hotmail.com', NULL),
(4, 'Juan', 'Giraldo', '302', 'giraldo@gmail.com', NULL),
(5, 'Adriana', 'Roldan', '2145', 'adri2102@gmail.com', NULL),
(6, 'Mora', 'Reyes', '313', 'morareyes@hotmail.com', NULL),
(7, 'Adriana', 'Herrera', '312', 'adriana02340va@gmail.com', NULL),
(8, 'Mora', 'Hoyos', '345', 'morahoyos@gmail.com', NULL),
(9, 'Henry', 'Villada', '43253', 'luisvillada@elpoli.edu.co', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `comentario`
--

CREATE TABLE `comentario` (
  `id_comentario` int(11) NOT NULL,
  `id_cliente_comentario` int(11) DEFAULT NULL,
  `id_cita_comentario` int(11) DEFAULT NULL,
  `comentario_texto` varchar(255) DEFAULT NULL,
  `calificacion` int(11) DEFAULT NULL,
  `fecha_comentario` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle_cita`
--

CREATE TABLE `detalle_cita` (
  `id_detalle` int(11) NOT NULL,
  `id_cita_detalle` int(11) DEFAULT NULL,
  `id_servicio_detalle` int(11) DEFAULT NULL,
  `id_diseño_detalle` int(11) DEFAULT NULL,
  `subtotal_detalle` float DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `detalle_cita`
--

INSERT INTO `detalle_cita` (`id_detalle`, `id_cita_detalle`, `id_servicio_detalle`, `id_diseño_detalle`, `subtotal_detalle`) VALUES
(25, 25, 5, NULL, 0);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `diseño`
--

CREATE TABLE `diseño` (
  `id_diseño` int(11) NOT NULL,
  `nombre_diseño` varchar(100) DEFAULT NULL,
  `preciadic_diseño` float DEFAULT NULL,
  `id_diseño_diseño` int(11) DEFAULT NULL,
  `foto_diseño` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `factura`
--

CREATE TABLE `factura` (
  `id_factura` int(11) NOT NULL,
  `id_pago_factura` int(11) DEFAULT NULL,
  `fecha_emision_factura` varchar(50) DEFAULT NULL,
  `total_factura` float DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `manicurista`
--

CREATE TABLE `manicurista` (
  `id_manicurista` int(11) NOT NULL,
  `nombre_manicurista` varchar(100) DEFAULT NULL,
  `apellido_manicurista` varchar(100) DEFAULT NULL,
  `tel_manicurista` varchar(15) DEFAULT NULL,
  `especialidad_manicurista` varchar(100) DEFAULT NULL,
  `id_calendario_manicurista` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `manicurista`
--

INSERT INTO `manicurista` (`id_manicurista`, `nombre_manicurista`, `apellido_manicurista`, `tel_manicurista`, `especialidad_manicurista`, `id_calendario_manicurista`) VALUES
(2, 'Sara', 'Marquez', '2145', 'trazos', NULL),
(3, 'Valeria', 'Acevedo', '34353535', '', NULL),
(4, 'Valentina', 'Blandon', '313', 'trazos', NULL),
(5, 'Dulce Maria', 'Rodriguez', '432', 'arabescos', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pago`
--

CREATE TABLE `pago` (
  `id_pago` int(11) NOT NULL,
  `id_cita_pago` int(11) DEFAULT NULL,
  `monto_pago` float DEFAULT NULL,
  `fecha_pago` datetime DEFAULT NULL,
  `medio_pago` varchar(50) DEFAULT NULL,
  `estado_pago` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `recuperar`
--

CREATE TABLE `recuperar` (
  `id` int(11) NOT NULL,
  `correo` varchar(100) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expira` datetime NOT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

--
-- Volcado de datos para la tabla `recuperar`
--

INSERT INTO `recuperar` (`id`, `correo`, `token`, `expira`, `creado_en`) VALUES
(11, 'adri2102@gmail.com', '69022bb0b0533e41f52ff0faef663387', '2025-09-22 05:51:13', '2025-09-22 03:46:13'),
(23, 'giraldoroldanj@gmail.com', '64e2dd168ce2fd31fc6ba78b4ecfe056', '2025-09-23 03:14:33', '2025-09-23 01:09:33'),
(33, 'valentina_blandon82232@elpoli.edu.co', '2584b2c18900965796b79e7a39ddd627', '2025-09-24 19:53:33', '2025-09-24 17:48:33');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `role_keys`
--

CREATE TABLE `role_keys` (
  `id` int(11) NOT NULL,
  `rol` varchar(50) NOT NULL,
  `clave` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;

--
-- Volcado de datos para la tabla `role_keys`
--

INSERT INTO `role_keys` (`id`, `rol`, `clave`) VALUES
(1, 'admin', '0221'),
(2, 'manicurista', '0901');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `servicio`
--

CREATE TABLE `servicio` (
  `id_servicio` int(11) NOT NULL,
  `nombre_servicio` varchar(100) DEFAULT NULL,
  `duracion_servicio` time DEFAULT NULL,
  `precio_servicio` float DEFAULT NULL,
  `descripcion_servicio` text DEFAULT NULL,
  `foto_servicio` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `servicio`
--

INSERT INTO `servicio` (`id_servicio`, `nombre_servicio`, `duracion_servicio`, `precio_servicio`, `descripcion_servicio`, `foto_servicio`) VALUES
(5, 'Uñas acrílicas', '00:00:00', 90000, 'Sistema de uñas artificiales de acuerdo a tu gusto, largor y diseño.', 'imagenes/acrilicas.jpg'),
(6, 'Manicure semipermanente', '00:00:00', 40000, 'Limpieza y cuidado de uñas con esmaltado semipermanente.', 'imagenes/uñas.jpg'),
(7, 'Pedicure spa', '00:00:00', 35000, 'Relajante pedicure con exfoliación e hidratación.', 'imagenes/pies.jpg'),
(8, 'Uñas en gel', '00:00:00', 80000, 'Sistema artificial enfocado al polygel, estructura menos abrasiva con la uña natural, protege.', 'imagenes/poly.jpg'),
(9, 'Dipping', '00:00:00', 65000, 'Forrado de uña natural en sistema dipping, ideal para uñas cortas', 'imagenes/dip.jpg'),
(10, 'Uñas press on', '00:00:00', 80000, 'Sistema artificial donde se pegan uñas a presión con el fin de hacer crecer uña natural.', 'imagenes/press.webp'),
(11, 'Manicure tradicional', '00:00:00', 25000, 'Limpieza y cuidado de uñas con esmaltado básico.', 'imagenes/tradicional.jpg'),
(12, 'Forrado en acrílico', '00:00:00', 65000, 'Forrado en acrílico, duradero especialmente para personas con trabajos especiales.', 'imagenes/forrado.jpg');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id_usuario` int(11) NOT NULL,
  `clave` varchar(255) NOT NULL,
  `token` varchar(255) DEFAULT NULL,
  `rol` text NOT NULL,
  `intentos_fallidos` int(11) DEFAULT 0,
  `bloqueado_hasta` datetime DEFAULT NULL,
  `celular` varchar(30) NOT NULL,
  `correo` varchar(100) NOT NULL,
  `codigo_recuperacion` varchar(6) DEFAULT NULL,
  `codigo_expira` datetime DEFAULT NULL,
  `es_admin` tinyint(1) DEFAULT 0,
  `id_cliente_usuario` int(11) DEFAULT NULL,
  `rol_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `clave`, `token`, `rol`, `intentos_fallidos`, `bloqueado_hasta`, `celular`, `correo`, `codigo_recuperacion`, `codigo_expira`, `es_admin`, `id_cliente_usuario`, `rol_id`) VALUES
(9, '$2y$10$YjQrLamiN8Bm0OpexZuGaO7M2bXkq0vYpOL5hgxCTD4hNUTOgNK/K', NULL, 'cliente', 0, NULL, '321', 'juanse20@elpoli.edu.co', NULL, NULL, 0, NULL, NULL),
(11, '$2y$10$6Ve5M.hZ8wOrYcXjDeNi2uCSllMulvUDUNDCBa/Y1DrKDJlzjKYk2', NULL, 'cliente', 0, NULL, '312', 'adriana02340@hotmail.com', NULL, NULL, 0, NULL, NULL),
(12, '$2y$10$omoOI5M9LNNgRBOSqRYbrewVn.MBwYES9v5.TH.76Z2SdAMAFI4.G', NULL, 'cliente', 0, NULL, '324', 'brayan1020@hotmail.com', NULL, NULL, 0, NULL, NULL),
(14, '$2y$10$O7OI0nyoFrgHaxKneOLi5e/BMXZlEoIbord6Ok5fWiw61aB4vCccG', NULL, 'manicurista', 0, NULL, '2145', 'sara123@hotmail.com', NULL, NULL, 0, NULL, NULL),
(15, '$2y$10$Qh2b88H1KUM0j.QP/fu2qODpxKzsynT9WvE4zAVOx79jKEpbF8n2O', NULL, 'cliente', 0, NULL, '302', 'giraldo@gmail.com', NULL, NULL, 0, NULL, NULL),
(16, '$2y$10$r9FTajtV6pKIQoioN5Ieku5Q6biJmnzq9BUNkp1FqBGdaCqbqqMqm', NULL, 'cliente', 0, NULL, '2145', 'adri2102@gmail.com', NULL, NULL, 0, NULL, NULL),
(19, '$2y$10$IpRJjuDn567mqZS1s3reGeZhQrIv1ubPIhLxX7ekaLqK6sY2ptIlu', NULL, 'manicurista', 0, NULL, '34353535', 'isabella@gmail.com', NULL, NULL, 0, NULL, NULL),
(21, '$2y$10$58Gw80RE8aj.ej2R6SLsBOsBIG8cFwtup3YMFbo0JW5wLS8BoIbvS', NULL, 'manicurista', 0, NULL, '313', 'valee8520@gmail.com', NULL, NULL, 0, NULL, NULL),
(22, '$2y$10$VX.Sd3buFsSql8YJdQKQdeX7W7UMPws4vKDGtYnpc2vJP4CtM1zc2', '51d7b8d78dc7d559bb5df0d61a88665d', 'administrador', 0, NULL, '312', 'valentina_blandon82232@elpoli.edu.co', NULL, '2025-09-24 22:33:02', 1, NULL, NULL),
(23, '$2y$10$Wpw8PGjUAv2R.kEItRa5SeYiUk8rBs0IR0IKGJTCfqZQ58sUH8Hkm', NULL, 'cliente', 0, NULL, '313', 'morareyes@hotmail.com', NULL, NULL, 0, NULL, NULL),
(24, '$2y$10$1VatO7co49bypygolMrqWOsalkfvAA.am/J4H3ZYfNMztZS2IxSNm', NULL, 'cliente', 0, NULL, '312', 'adriana02340va@gmail.com', NULL, NULL, 0, NULL, NULL),
(25, '$2y$10$33DHc0bYU4WxaHLoy5Mih.cSPzM4hFRex5VrAqXGsYoJewFwMNQCq', NULL, 'cliente', 0, NULL, '345', 'morahoyos@gmail.com', NULL, NULL, 0, NULL, NULL),
(26, '$2y$10$Ee1UwyCECCvcUCjZ/.X2hOWhm/M9muF4mTDHIhIZqICRVXn5lJq4m', NULL, 'manicurista', 0, NULL, '432', 'mariar@gmail.com', NULL, NULL, 0, NULL, NULL),
(27, '$2y$10$j1QPqZZNgmUkv3ZfRvrMy.SJwlPC4MUo8Ri8mdzNkpTf5WEW7MeMq', NULL, 'administrador', 0, NULL, '3024133650', 'giraldoroldanj@gmail.com', NULL, NULL, 0, NULL, NULL),
(28, '$2y$10$h8ZdIqUKE2EQs81WP31QourcvPiMkPhG3CQCSphKti19zUMLlOWNe', NULL, 'cliente', 0, '2025-09-25 01:20:35', '43253', 'luisvillada@elpoli.edu.co', NULL, NULL, 0, NULL, NULL);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `calendario`
--
ALTER TABLE `calendario`
  ADD PRIMARY KEY (`id_calendario`);

--
-- Indices de la tabla `cancelacion`
--
ALTER TABLE `cancelacion`
  ADD PRIMARY KEY (`id_cancelacion`),
  ADD KEY `id_cita_cancelada` (`id_cita_cancelada`);

--
-- Indices de la tabla `cita`
--
ALTER TABLE `cita`
  ADD PRIMARY KEY (`id_cita`),
  ADD KEY `id_cliente_cita` (`id_cliente_cita`),
  ADD KEY `id_manicurista_cita` (`id_manicurista_cita`);

--
-- Indices de la tabla `cliente`
--
ALTER TABLE `cliente`
  ADD PRIMARY KEY (`id_cliente`),
  ADD KEY `id_calendario_cliente` (`id_calendario_cliente`);

--
-- Indices de la tabla `comentario`
--
ALTER TABLE `comentario`
  ADD PRIMARY KEY (`id_comentario`),
  ADD KEY `id_cliente_comentario` (`id_cliente_comentario`),
  ADD KEY `id_cita_comentario` (`id_cita_comentario`);

--
-- Indices de la tabla `detalle_cita`
--
ALTER TABLE `detalle_cita`
  ADD PRIMARY KEY (`id_detalle`),
  ADD KEY `id_cita_detalle` (`id_cita_detalle`),
  ADD KEY `id_servicio_detalle` (`id_servicio_detalle`),
  ADD KEY `id_diseño_detalle` (`id_diseño_detalle`);

--
-- Indices de la tabla `diseño`
--
ALTER TABLE `diseño`
  ADD PRIMARY KEY (`id_diseño`),
  ADD KEY `id_diseño_diseño` (`id_diseño_diseño`);

--
-- Indices de la tabla `factura`
--
ALTER TABLE `factura`
  ADD PRIMARY KEY (`id_factura`),
  ADD KEY `factura_ibfk_2` (`id_pago_factura`);

--
-- Indices de la tabla `manicurista`
--
ALTER TABLE `manicurista`
  ADD PRIMARY KEY (`id_manicurista`),
  ADD KEY `id_calendario_manicurista` (`id_calendario_manicurista`);

--
-- Indices de la tabla `pago`
--
ALTER TABLE `pago`
  ADD PRIMARY KEY (`id_pago`),
  ADD KEY `id_cita_pago` (`id_cita_pago`);

--
-- Indices de la tabla `recuperar`
--
ALTER TABLE `recuperar`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `correo` (`correo`);

--
-- Indices de la tabla `role_keys`
--
ALTER TABLE `role_keys`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `servicio`
--
ALTER TABLE `servicio`
  ADD PRIMARY KEY (`id_servicio`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `unique_correo` (`correo`),
  ADD KEY `fk_usuario_cliente` (`id_cliente_usuario`),
  ADD KEY `fk_usuario_rol` (`rol_id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `calendario`
--
ALTER TABLE `calendario`
  MODIFY `id_calendario` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `cancelacion`
--
ALTER TABLE `cancelacion`
  MODIFY `id_cancelacion` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `cita`
--
ALTER TABLE `cita`
  MODIFY `id_cita` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT de la tabla `cliente`
--
ALTER TABLE `cliente`
  MODIFY `id_cliente` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `comentario`
--
ALTER TABLE `comentario`
  MODIFY `id_comentario` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `detalle_cita`
--
ALTER TABLE `detalle_cita`
  MODIFY `id_detalle` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT de la tabla `diseño`
--
ALTER TABLE `diseño`
  MODIFY `id_diseño` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `factura`
--
ALTER TABLE `factura`
  MODIFY `id_factura` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `manicurista`
--
ALTER TABLE `manicurista`
  MODIFY `id_manicurista` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `pago`
--
ALTER TABLE `pago`
  MODIFY `id_pago` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `recuperar`
--
ALTER TABLE `recuperar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT de la tabla `role_keys`
--
ALTER TABLE `role_keys`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `servicio`
--
ALTER TABLE `servicio`
  MODIFY `id_servicio` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `cancelacion`
--
ALTER TABLE `cancelacion`
  ADD CONSTRAINT `cancelacion_ibfk_1` FOREIGN KEY (`id_cita_cancelada`) REFERENCES `cita` (`id_cita`);

--
-- Filtros para la tabla `cita`
--
ALTER TABLE `cita`
  ADD CONSTRAINT `cita_ibfk_1` FOREIGN KEY (`id_cliente_cita`) REFERENCES `cliente` (`id_cliente`),
  ADD CONSTRAINT `cita_ibfk_2` FOREIGN KEY (`id_manicurista_cita`) REFERENCES `manicurista` (`id_manicurista`) ON DELETE CASCADE;

--
-- Filtros para la tabla `cliente`
--
ALTER TABLE `cliente`
  ADD CONSTRAINT `cliente_ibfk_1` FOREIGN KEY (`id_calendario_cliente`) REFERENCES `calendario` (`id_calendario`);

--
-- Filtros para la tabla `comentario`
--
ALTER TABLE `comentario`
  ADD CONSTRAINT `comentario_ibfk_1` FOREIGN KEY (`id_cliente_comentario`) REFERENCES `cliente` (`id_cliente`),
  ADD CONSTRAINT `comentario_ibfk_2` FOREIGN KEY (`id_cita_comentario`) REFERENCES `cita` (`id_cita`);

--
-- Filtros para la tabla `detalle_cita`
--
ALTER TABLE `detalle_cita`
  ADD CONSTRAINT `detalle_cita_ibfk_1` FOREIGN KEY (`id_cita_detalle`) REFERENCES `cita` (`id_cita`),
  ADD CONSTRAINT `detalle_cita_ibfk_2` FOREIGN KEY (`id_servicio_detalle`) REFERENCES `servicio` (`id_servicio`),
  ADD CONSTRAINT `detalle_cita_ibfk_3` FOREIGN KEY (`id_diseño_detalle`) REFERENCES `diseño` (`id_diseño`);

--
-- Filtros para la tabla `diseño`
--
ALTER TABLE `diseño`
  ADD CONSTRAINT `diseño_ibfk_1` FOREIGN KEY (`id_diseño_diseño`) REFERENCES `diseño` (`id_diseño`);

--
-- Filtros para la tabla `factura`
--
ALTER TABLE `factura`
  ADD CONSTRAINT `factura_ibfk_2` FOREIGN KEY (`id_pago_factura`) REFERENCES `pago` (`id_pago`);

--
-- Filtros para la tabla `manicurista`
--
ALTER TABLE `manicurista`
  ADD CONSTRAINT `manicurista_ibfk_1` FOREIGN KEY (`id_calendario_manicurista`) REFERENCES `calendario` (`id_calendario`);

--
-- Filtros para la tabla `pago`
--
ALTER TABLE `pago`
  ADD CONSTRAINT `pago_ibfk_1` FOREIGN KEY (`id_cita_pago`) REFERENCES `cita` (`id_cita`);

--
-- Filtros para la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `fk_usuario_cliente` FOREIGN KEY (`id_cliente_usuario`) REFERENCES `cliente` (`id_cliente`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_usuario_rol` FOREIGN KEY (`rol_id`) REFERENCES `role_keys` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
