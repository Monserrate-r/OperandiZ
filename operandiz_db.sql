-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 24-10-2025 a las 12:28:13
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `operandiz_db`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `exportaciones`
--

CREATE TABLE `exportaciones` (
  `exportacion_id` int(11) NOT NULL,
  `exportador_id` int(11) NOT NULL,
  `productor_id` int(11) NOT NULL,
  `dae_numero` varchar(100) NOT NULL,
  `marca` varchar(100) DEFAULT NULL,
  `pais_destino` varchar(100) NOT NULL,
  `total_cajas` int(11) NOT NULL,
  `fecha_embarque` date NOT NULL,
  `certificado_agrocalidad` varchar(100) DEFAULT NULL,
  `estado` enum('Borrador','Enviada','Aprobada','Rechazada','Anulada') NOT NULL DEFAULT 'Borrador',
  `motivo_anulacion` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `exportaciones`
--

INSERT INTO `exportaciones` (`exportacion_id`, `exportador_id`, `productor_id`, `dae_numero`, `marca`, `pais_destino`, `total_cajas`, `fecha_embarque`, `certificado_agrocalidad`, `estado`, `motivo_anulacion`) VALUES
(1, 1, 1, '080-2025-DAE-000100', 'Gold Premium', 'Bélgica', 1200, '2025-10-28', 'FITO-2025-001A', 'Aprobada', NULL),
(2, 1, 2, '080-2025-DAE-000101', 'Best Banano', 'Alemania', 850, '2025-10-29', 'FITO-2025-0123', 'Aprobada', NULL),
(3, 2, 1, '080-2025-DAE-000102', 'El Oro', 'Canadá', 1500, '2025-11-01', NULL, 'Anulada', 'Cargamento rechazo por sospecha de portacion de sustancias ilegales'),
(4, 1, 2, '080-2025-DAE-000103', 'Gold Premium', '0', 499, '2025-11-05', NULL, 'Anulada', 'sospecha de narcotrafico'),
(5, 1, 2, '080-20-3-DAE-201', 'sisda', '0', 600, '2025-10-08', NULL, 'Rechazada', 'Producto muestra deterioramiento'),
(7, 4, 1, '090-2025-DAE-000103', 'AEBE', '0', 900, '2025-09-12', NULL, 'Borrador', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `exportadores`
--

CREATE TABLE `exportadores` (
  `exportador_id` int(11) NOT NULL,
  `razon_social` varchar(255) NOT NULL,
  `ruc_exportador` varchar(20) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `estado_registro` enum('Activo','Inactivo') NOT NULL DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `exportadores`
--

INSERT INTO `exportadores` (`exportador_id`, `razon_social`, `ruc_exportador`, `email`, `estado_registro`) VALUES
(1, 'Exportadora BANANO CORP S.A.', '0990001110001', 'contacto@bananocorp.com', 'Activo'),
(2, 'El Oro Exportaciones CIA. LTDA.', '0990002220001', 'info@eloroexport.com', 'Activo'),
(3, 'MENDOEXPORT', '124421245675', 'MENDOEXPORT@GMAIL.COM', 'Activo'),
(4, 'MENDOEXPORT', '09182374829', 'MENDOEXPORT@GMAIL.COM', 'Activo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `productores`
--

CREATE TABLE `productores` (
  `productor_id` int(11) NOT NULL,
  `nombre_finca` varchar(255) NOT NULL,
  `ruc_productor` varchar(20) NOT NULL,
  `codigo_mag` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `estado_registro` enum('Activo','Inactivo') NOT NULL DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `productores`
--

INSERT INTO `productores` (`productor_id`, `nombre_finca`, `ruc_productor`, `codigo_mag`, `email`, `estado_registro`) VALUES
(1, 'Finca El Triunfo', '1234567890001', 'MAG-001', 'fincatriunfo@mail.com', 'Activo'),
(2, 'Hacienda La Gloria', '9876543210001', 'MAG-002', 'gloriahacienda@mail.com', 'Activo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `usuario_id` int(11) NOT NULL,
  `nombre_usuario` varchar(50) NOT NULL,
  `contrasena` varchar(255) NOT NULL,
  `rol` enum('Administrador','Exportador','MAG_Agrocalidad') NOT NULL,
  `exportador_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`usuario_id`, `nombre_usuario`, `contrasena`, `rol`, `exportador_id`) VALUES
(1, 'admin', '123', 'Administrador', NULL),
(2, 'exportador1', '123', 'Exportador', 1),
(3, 'agroinspector', '123', 'MAG_Agrocalidad', NULL),
(4, 'MENDO', '1234', 'Exportador', 3),
(5, 'Monserrate', '1234', 'Administrador', NULL),
(6, 'CHICHARITO', '1234', 'Exportador', 4),
(7, 'Ignasio', '1234', 'MAG_Agrocalidad', NULL);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `exportaciones`
--
ALTER TABLE `exportaciones`
  ADD PRIMARY KEY (`exportacion_id`),
  ADD UNIQUE KEY `dae_numero` (`dae_numero`),
  ADD KEY `exportador_id` (`exportador_id`),
  ADD KEY `productor_id` (`productor_id`);

--
-- Indices de la tabla `exportadores`
--
ALTER TABLE `exportadores`
  ADD PRIMARY KEY (`exportador_id`),
  ADD UNIQUE KEY `ruc_exportador` (`ruc_exportador`);

--
-- Indices de la tabla `productores`
--
ALTER TABLE `productores`
  ADD PRIMARY KEY (`productor_id`),
  ADD UNIQUE KEY `ruc_productor` (`ruc_productor`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`usuario_id`),
  ADD UNIQUE KEY `nombre_usuario` (`nombre_usuario`),
  ADD KEY `exportador_id` (`exportador_id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `exportaciones`
--
ALTER TABLE `exportaciones`
  MODIFY `exportacion_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `exportadores`
--
ALTER TABLE `exportadores`
  MODIFY `exportador_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `productores`
--
ALTER TABLE `productores`
  MODIFY `productor_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `usuario_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `exportaciones`
--
ALTER TABLE `exportaciones`
  ADD CONSTRAINT `exportaciones_ibfk_1` FOREIGN KEY (`exportador_id`) REFERENCES `exportadores` (`exportador_id`),
  ADD CONSTRAINT `exportaciones_ibfk_2` FOREIGN KEY (`productor_id`) REFERENCES `productores` (`productor_id`);

--
-- Filtros para la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `usuarios_ibfk_1` FOREIGN KEY (`exportador_id`) REFERENCES `exportadores` (`exportador_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
