-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost:3307:3307
-- Tiempo de generación: 17-12-2025 a las 05:40:11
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
-- Base de datos: `sistema_agenda`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `alumnos`
--

CREATE TABLE `alumnos` (
  `id` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(50) NOT NULL,
  `apellido` varchar(50) NOT NULL,
  `dni` varchar(20) NOT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `alumnos`
--

INSERT INTO `alumnos` (`id`, `nombre`, `apellido`, `dni`, `direccion`, `email`) VALUES
(1, 'vic', 'Go', '40073193', 'av congreso 4732', 'javgodev@gmail.com'),
(2, 'victoria milagros', 'Gomez Espinola', '40000', 'av congreso 4732', 'javgodev@gmail.com'),
(3, 'victoria milagros', 'Gomez Espinola', '40079', 'av congreso 4732', 'javgodev@gmail.com'),
(5, 'victoria milagros', 'Gomez Espinola', '4007319', 'SAN MARTÍN 260', NULL),
(6, 'victoria milagros', 'Gomez Espinola', '2213', 'SAN MARTÍN 260', NULL),
(7, 'victoria milagros', 'Gomez Espinola', '123123', 'SAN MARTÍN 260', NULL),
(9, 'victoria milagros', 'Gomez Espinola', '111', 'SAN MARTÍN 260', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cursos`
--

CREATE TABLE `cursos` (
  `id` int(10) UNSIGNED NOT NULL,
  `docente_id` int(10) UNSIGNED DEFAULT NULL,
  `nombre_curso` varchar(100) NOT NULL,
  `escuela` varchar(100) NOT NULL,
  `anio_curso` varchar(10) NOT NULL,
  `materia` varchar(100) NOT NULL,
  `cant_alumnos` int(10) UNSIGNED DEFAULT 30,
  `direccion_escuela` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `cursos`
--

INSERT INTO `cursos` (`id`, `docente_id`, `nombre_curso`, `escuela`, `anio_curso`, `materia`, `cant_alumnos`, `direccion_escuela`) VALUES
(2, 2, 'Curso 2025', 'asd', 'sad', 'matematica 2', 5, 'sad'),
(3, 2, 'Curso 2025', 'es 3', '3ro', 'matematica 1', 3, 'peru 775');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cursos_horarios`
--

CREATE TABLE `cursos_horarios` (
  `id` int(11) NOT NULL,
  `curso_id` int(10) UNSIGNED NOT NULL,
  `dia_semana` enum('Lunes','Martes','Miércoles','Jueves','Viernes','Sábado') NOT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fin` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `cursos_horarios`
--

INSERT INTO `cursos_horarios` (`id`, `curso_id`, `dia_semana`, `hora_inicio`, `hora_fin`) VALUES
(6, 2, 'Lunes', '14:00:00', '16:00:00'),
(7, 3, 'Martes', '10:00:00', '12:03:00');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `inscripciones`
--

CREATE TABLE `inscripciones` (
  `id` int(11) NOT NULL,
  `alumno_id` int(10) UNSIGNED NOT NULL,
  `curso_id` int(10) UNSIGNED NOT NULL,
  `fecha_inscripcion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `inscripciones`
--

INSERT INTO `inscripciones` (`id`, `alumno_id`, `curso_id`, `fecha_inscripcion`) VALUES
(9, 5, 2, '2025-12-17 02:05:27'),
(10, 1, 2, '2025-12-17 02:16:17'),
(11, 6, 2, '2025-12-17 02:19:01'),
(12, 7, 2, '2025-12-17 02:19:07'),
(14, 1, 3, '2025-12-17 02:51:52'),
(15, 9, 2, '2025-12-17 02:52:54');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `notas`
--

CREATE TABLE `notas` (
  `id` int(11) NOT NULL,
  `inscripcion_id` int(11) NOT NULL,
  `nota` decimal(4,2) DEFAULT NULL,
  `instancia` varchar(50) DEFAULT 'Parcial',
  `fecha_nota` date DEFAULT curdate()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `notas`
--

INSERT INTO `notas` (`id`, `inscripcion_id`, `nota`, `instancia`, `fecha_nota`) VALUES
(1, 10, 10.00, 'Parcial 1', '2025-12-16'),
(2, 9, 8.00, 'Parcial 1', '2025-12-16'),
(3, 11, 7.00, 'Parcial 1', '2025-12-16'),
(4, 12, 6.00, 'Parcial 1', '2025-12-16'),
(5, 10, 4.00, 'Recuperatorio 2', '2025-12-16'),
(6, 9, 5.00, 'Recuperatorio 2', '2025-12-16'),
(7, 11, 5.00, 'Recuperatorio 2', '2025-12-16'),
(8, 12, 4.00, 'Recuperatorio 2', '2025-12-16');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(10) UNSIGNED NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `rol` enum('admin','docente') NOT NULL DEFAULT 'docente',
  `nombre` varchar(50) NOT NULL,
  `apellido` varchar(50) NOT NULL,
  `dni` varchar(20) NOT NULL,
  `direccion` varchar(255) NOT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `email`, `password`, `rol`, `nombre`, `apellido`, `dni`, `direccion`, `fecha_registro`) VALUES
(1, 'admin@sistema.com', 'admin123', 'admin', 'Super', 'Admin', '00000000', 'Sistema', '2025-12-17 00:12:55'),
(2, 'javgodev@gmail.com', 'docente123', 'docente', 'victoria milagros', 'Gomez Espinola', '40073193', 'SAN MARTÍN 260', '2025-12-17 00:25:44'),
(3, 'admin@escuela.com', 'docente123', 'docente', 'victoria milagros', 'Gomez Espinola', '40073193', 'SAN MARTÍN 260', '2025-12-17 01:06:43');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `alumnos`
--
ALTER TABLE `alumnos`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `cursos`
--
ALTER TABLE `cursos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `docente_id` (`docente_id`);

--
-- Indices de la tabla `cursos_horarios`
--
ALTER TABLE `cursos_horarios`
  ADD PRIMARY KEY (`id`),
  ADD KEY `curso_id` (`curso_id`);

--
-- Indices de la tabla `inscripciones`
--
ALTER TABLE `inscripciones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `alumno_id` (`alumno_id`),
  ADD KEY `curso_id` (`curso_id`);

--
-- Indices de la tabla `notas`
--
ALTER TABLE `notas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `inscripcion_id` (`inscripcion_id`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `alumnos`
--
ALTER TABLE `alumnos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `cursos`
--
ALTER TABLE `cursos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `cursos_horarios`
--
ALTER TABLE `cursos_horarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `inscripciones`
--
ALTER TABLE `inscripciones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT de la tabla `notas`
--
ALTER TABLE `notas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `cursos`
--
ALTER TABLE `cursos`
  ADD CONSTRAINT `cursos_ibfk_1` FOREIGN KEY (`docente_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `cursos_horarios`
--
ALTER TABLE `cursos_horarios`
  ADD CONSTRAINT `horarios_curso_fk` FOREIGN KEY (`curso_id`) REFERENCES `cursos` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `inscripciones`
--
ALTER TABLE `inscripciones`
  ADD CONSTRAINT `inscripciones_alumno_fk` FOREIGN KEY (`alumno_id`) REFERENCES `alumnos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `inscripciones_curso_fk` FOREIGN KEY (`curso_id`) REFERENCES `cursos` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `notas`
--
ALTER TABLE `notas`
  ADD CONSTRAINT `notas_inscripcion_fk` FOREIGN KEY (`inscripcion_id`) REFERENCES `inscripciones` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
