-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 03-11-2025 a las 01:06:23
-- Versión del servidor: 11.8.3-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `vectorsystem`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `encuestas`
--

CREATE TABLE `encuestas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `id_usuario` bigint(20) UNSIGNED NOT NULL,
  `titulo` varchar(255) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `estado` enum('borrador','publicada','archivada') NOT NULL DEFAULT 'borrador',
  `inicia_en` datetime DEFAULT NULL,
  `termina_en` datetime DEFAULT NULL,
  `id_plantilla` bigint(20) UNSIGNED DEFAULT NULL,
  `token_publico` varchar(64) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Volcado de datos para la tabla `encuestas`
--

INSERT INTO `encuestas` (`id`, `id_usuario`, `titulo`, `descripcion`, `estado`, `inicia_en`, `termina_en`, `id_plantilla`, `token_publico`, `created_at`, `updated_at`) VALUES
(2, 1, 'Hola', NULL, 'publicada', '2025-10-10 09:12:00', NULL, 1, '2757159d8e0661e65b2799b7effa4be6', '2025-10-10 15:12:41', '2025-10-18 07:10:44'),
(4, 2, 'Proyecto VectorSystem', 'Es una encuesta para saber si te gustó el programa', 'publicada', '2025-10-10 11:24:00', '2025-10-30 11:24:00', 2, '46834241d69c1c32b2d54f26cd1d2d88', '2025-10-10 17:24:49', '2025-10-18 07:10:44'),
(10, 2, 'satisfacción sobre uso correcto de herramientas', NULL, 'publicada', '2025-10-11 12:47:00', '2025-10-13 12:47:00', 8, '496cec091df6bf01a3392889c83b37cd', '2025-10-10 18:48:25', '2025-10-18 07:10:44'),
(11, 1, 'SATISFACCIÓN SOBRE LA ZONA BIBLIOTECARIA', NULL, 'publicada', '2025-10-12 12:47:00', '2025-10-14 12:47:00', 9, '008dd89bcaae7991e4f2e75d02c19e85', '2025-10-10 18:49:41', '2025-10-18 07:10:44'),
(15, 2, 'SATISFACCIÓN SOBRE EL AREA DE DORMITORIOS', NULL, 'publicada', '2025-10-10 12:52:00', '2025-10-11 12:52:00', 13, '300f62def5bb0843858a14fd1c66e3ad', '2025-10-10 18:55:57', '2025-10-18 07:10:44'),
(16, 1, 'Prueba', 'Esta es una prueba de operación', 'publicada', '2025-10-17 17:11:00', '2025-10-31 17:11:00', 14, '7986bc656c3b0dfa2bcab28ede154c37', '2025-10-17 23:14:22', '2025-10-18 07:10:44'),
(19, 1, 'Nueva prueba', 'Es una prueba operacional', 'publicada', '2025-10-17 21:02:00', '2026-12-31 21:02:00', 18, '6090bbfd19cbbbe0b7ac12b1bba209a5', '2025-10-18 03:05:35', '2025-10-20 11:39:42'),
(20, 2, '123', '321', 'borrador', '2025-10-17 22:42:00', '2025-10-18 22:42:00', 18, NULL, '2025-10-18 04:43:20', '2025-10-18 07:10:44'),
(24, 2, 'Pan', 'Quiero saber si te gusta el pan', 'publicada', '2025-10-20 04:44:00', '2025-10-31 04:44:00', 25, 'fdada2bd957db5358b37aed84904a19e', '2025-10-20 10:46:13', '2025-10-20 11:28:40'),
(27, 2, 'Maná', 'Gustos Musicales', 'publicada', '2025-10-20 18:35:00', '2025-10-31 18:36:00', 32, '892a4406b6d58e4419cc9bb6ee412e2a', '2025-10-21 01:31:10', '2025-10-21 01:40:23'),
(28, 2, 'Maná 2', 'prueba', 'publicada', '2025-10-20 20:37:00', '2025-10-31 20:37:00', 25, '0712758f8b442d7b7a1843ddfecd0e2f', '2025-10-21 02:37:46', '2025-10-24 06:52:11'),
(29, 1, '¿Cómo calificarías la app?', 'Te gustó la app?', 'publicada', '2025-10-21 08:46:00', '2025-10-31 08:46:00', 34, '23b30aba2248984d58ed47b5e8f148a0', '2025-10-21 14:47:38', '2025-10-21 14:47:49');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `plantillas`
--

CREATE TABLE `plantillas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `estado` enum('activa','inactiva') NOT NULL DEFAULT 'activa',
  `creado_el` timestamp NULL DEFAULT current_timestamp(),
  `actualizado_el` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Volcado de datos para la tabla `plantillas`
--

INSERT INTO `plantillas` (`id`, `nombre`, `descripcion`, `estado`, `creado_el`, `actualizado_el`) VALUES
(1, 'Satisfacción general', 'Plantilla de ejemplo', 'activa', '2025-10-10 15:06:58', '2025-10-10 15:06:58'),
(2, 'Auto: Proyecto VectorSystem', 'Es una encuesta para saber si te gustó el programa', 'activa', '2025-10-10 17:24:49', '2025-10-10 17:24:49'),
(6, 'Auto: Encuesta', 'Breve', 'activa', '2025-10-10 17:59:57', '2025-10-10 17:59:57'),
(7, 'Auto: Encuesta', 'Breve', 'activa', '2025-10-10 17:59:58', '2025-10-10 17:59:58'),
(8, 'Auto: satisfacción sobre uso correcto de herramientas', NULL, 'activa', '2025-10-10 18:48:25', '2025-10-10 18:48:25'),
(9, 'Auto: SATISFACCIÓN SOBRE LA ZONA BIBLIOTECARIA', NULL, 'activa', '2025-10-10 18:49:41', '2025-10-10 18:49:41'),
(13, 'Auto: SATISFACCIÓN SOBRE EL AREA DE DORMITORIOS', NULL, 'activa', '2025-10-10 18:55:57', '2025-10-10 18:55:57'),
(14, 'Auto: Prueba', 'Esta es una prueba de operación', 'activa', '2025-10-17 23:14:22', '2025-10-17 23:14:22'),
(17, 'Auto: Nueva prueba', 'Es una prueba operacional', 'activa', '2025-10-18 03:05:35', '2025-10-18 03:05:35'),
(18, 'Auto: 123', '321', 'activa', '2025-10-18 04:43:20', '2025-10-18 04:43:20'),
(19, 'Auto: 321', '123', 'activa', '2025-10-18 04:45:30', '2025-10-18 04:45:30'),
(25, 'Auto: Pan', NULL, 'activa', '2025-10-20 11:28:40', '2025-10-20 11:28:40'),
(26, 'Auto: Maná', 'c', 'activa', '2025-10-20 23:16:15', '2025-10-20 23:16:15'),
(27, 'Auto: Maná 2', 'Gustos musicales', 'activa', '2025-10-20 23:31:55', '2025-10-20 23:31:55'),
(32, 'Auto: Maná', 'Gustos Musicales', 'activa', '2025-10-21 01:31:10', '2025-10-21 01:31:10'),
(33, 'Auto: Maná 2', 'prueba', 'activa', '2025-10-21 02:37:46', '2025-10-21 02:37:46'),
(34, 'Auto: ¿Cómo calificarías la app?', 'Te gustó la app?', 'activa', '2025-10-21 14:47:38', '2025-10-21 14:47:38');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `plantilla_opciones`
--

CREATE TABLE `plantilla_opciones` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `id_pregunta` bigint(20) UNSIGNED NOT NULL,
  `texto` varchar(300) NOT NULL,
  `valor` int(11) DEFAULT NULL,
  `orden` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Volcado de datos para la tabla `plantilla_opciones`
--

INSERT INTO `plantilla_opciones` (`id`, `id_pregunta`, `texto`, `valor`, `orden`) VALUES
(1, 1, 'Muy malo', 1, 1),
(2, 1, 'Malo', 2, 2),
(3, 1, 'Regular', 3, 3),
(4, 1, 'Bueno', 4, 4),
(5, 1, 'Excelente', 5, 5),
(6, 3, '1', 1, 1),
(7, 3, '2', 2, 2),
(8, 3, '3', 3, 3),
(9, 3, '4', 4, 4),
(10, 3, '5', 5, 5),
(31, 11, '1', 1, 1),
(32, 11, '2', 2, 2),
(33, 11, '3', 3, 3),
(34, 11, '4', 4, 4),
(35, 11, '5', 5, 5),
(36, 13, '1', 1, 1),
(37, 13, '2', 2, 2),
(38, 13, '3', 3, 3),
(39, 13, '4', 4, 4),
(40, 13, '5', 5, 5),
(41, 14, '1', 1, 1),
(42, 14, '2', 2, 2),
(43, 14, '3', 3, 3),
(44, 14, '4', 4, 4),
(45, 14, '5', 5, 5),
(46, 15, '1', 1, 1),
(47, 15, '2', 2, 2),
(48, 15, '3', 3, 3),
(49, 15, '4', 4, 4),
(50, 15, '5', 5, 5),
(51, 16, '1', 1, 1),
(52, 16, '2', 2, 2),
(53, 16, '3', 3, 3),
(54, 16, '4', 4, 4),
(55, 16, '5', 5, 5),
(56, 17, '1', 1, 1),
(57, 17, '2', 2, 2),
(58, 17, '3', 3, 3),
(59, 17, '4', 4, 4),
(60, 17, '5', 5, 5),
(76, 21, '1', 1, 1),
(77, 21, '2', 2, 2),
(78, 21, '3', 3, 3),
(79, 21, '4', 4, 4),
(80, 21, '5', 5, 5),
(81, 22, '1', 1, 1),
(82, 22, '2', 2, 2),
(83, 22, '3', 3, 3),
(84, 22, '4', 4, 4),
(85, 22, '5', 5, 5),
(86, 23, '1', 1, 1),
(87, 23, '2', 2, 2),
(88, 23, '3', 3, 3),
(89, 23, '4', 4, 4),
(90, 23, '5', 5, 5),
(91, 24, 'Sí', 1, 1),
(92, 24, 'No', 1, 2),
(107, 29, '1', 1, 1),
(108, 29, '2', 2, 2),
(109, 29, '3', 3, 3),
(110, 29, '4', 4, 4),
(111, 29, '5', 5, 5),
(112, 30, '1', 1, 1),
(113, 30, '2', 2, 2),
(114, 30, '3', 3, 3),
(115, 30, '4', 4, 4),
(116, 30, '5', 5, 5),
(117, 31, '1', 1, 1),
(118, 31, '2', 2, 2),
(119, 31, '3', 3, 3),
(120, 31, '4', 4, 4),
(121, 31, '5', 5, 5),
(122, 32, '1', 1, 1),
(123, 32, '2', 2, 2),
(124, 32, '3', 3, 3),
(125, 32, '4', 4, 4),
(126, 32, '5', 5, 5),
(152, 42, 'Sí', 1, 1),
(153, 42, 'No', 0, 2),
(154, 43, 'No', 0, 1),
(155, 43, 'Sí', 1, 2),
(156, 45, 'Sí', 1, 1),
(157, 45, 'No', 0, 2);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `plantilla_preguntas`
--

CREATE TABLE `plantilla_preguntas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `id_plantilla` bigint(20) UNSIGNED NOT NULL,
  `tipo` enum('unica','multiple','likert','texto','numero') NOT NULL,
  `texto` varchar(500) NOT NULL,
  `obligatoria` tinyint(1) NOT NULL DEFAULT 0,
  `metrica` enum('1-5','0-10') NOT NULL DEFAULT '1-5',
  `orden` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Volcado de datos para la tabla `plantilla_preguntas`
--

INSERT INTO `plantilla_preguntas` (`id`, `id_plantilla`, `tipo`, `texto`, `obligatoria`, `metrica`, `orden`) VALUES
(1, 1, 'likert', 'Califica el servicio recibido', 1, '1-5', 1),
(2, 1, 'texto', 'Comentarios adicionales', 0, '1-5', 2),
(3, 2, 'likert', '¿Cómo calificarías mi proyecto?', 1, '1-5', 1),
(10, 6, 'texto', 'Nos recomendarias?', 1, '1-5', 1),
(11, 6, 'likert', 'Como calificarias el servicio?', 1, '1-5', 2),
(12, 7, 'texto', 'Nos recomendarias?', 1, '1-5', 1),
(13, 7, 'likert', 'Como calificarias el servicio?', 1, '1-5', 2),
(14, 8, 'likert', 'COMO CALIFICAS EL NIVEL DE SEGURIDAD', 1, '1-5', 1),
(15, 8, 'likert', 'COMO CALIFICARIAS EL CUIDADO EN TU ENTORNO', 1, '1-5', 2),
(16, 9, 'likert', 'COMO CALIFICAS EL NIVEL DE LIMPIEZA', 1, '1-5', 1),
(17, 9, 'likert', 'COMO CALIFICARIAS EL ESPACIO DE TRABAJO', 1, '1-5', 2),
(21, 13, 'likert', 'COMO CALIFICARIAS EL NIVEL DE AGUSTICIDAD EN LOS DORMITORIOS PERSONALES', 1, '1-5', 1),
(22, 13, 'likert', 'COMO CALIFICARIAS EL NIVEL DE TRANQUILIDAD EN LA ZONA', 1, '1-5', 2),
(23, 14, 'likert', '¿Cómo calificarías mi proyecto?', 1, '1-5', 1),
(24, 14, 'unica', '¿Te gusta el programa?', 0, '1-5', 2),
(29, 17, 'likert', '¿Qué tanto te gusta la pizza?', 1, '1-5', 1),
(30, 18, 'likert', 'todo mundo sobre dos', 1, '1-5', 1),
(31, 18, 'likert', 'Raíz en cada uno', 0, '1-5', 2),
(32, 19, 'likert', 'Siuuuuuuuuuuuu???', 1, '1-5', 1),
(38, 25, 'likert', 'Por favor califica esta encuesta', 0, '1-5', 1),
(39, 26, 'texto', '¿Te gustan las canciones de maná?', 0, '1-5', 1),
(40, 27, 'texto', '¿Te gustan las canciones de maná?', 1, '1-5', 1),
(42, 32, 'unica', '¿Te gustan las canciones de maná?', 0, '1-5', 1),
(43, 33, 'unica', '¿Te gustan las canciones de maná?', 0, '1-5', 1),
(44, 34, 'likert', '¿Qué tanto te gusto la app?', 0, '1-5', 1),
(45, 34, 'unica', '¿Te gustó el programa?', 0, '1-5', 2);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `respuestas_detalle`
--

CREATE TABLE `respuestas_detalle` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `id_respuesta` bigint(20) UNSIGNED NOT NULL,
  `id_pregunta` bigint(20) UNSIGNED NOT NULL,
  `id_opcion` bigint(20) UNSIGNED DEFAULT NULL,
  `respuesta_texto` longtext DEFAULT NULL,
  `respuesta_numero` decimal(12,3) DEFAULT NULL,
  `respuesta_json` longtext DEFAULT NULL,
  `creado_el` timestamp NULL DEFAULT current_timestamp(),
  `actualizado_el` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Volcado de datos para la tabla `respuestas_detalle`
--

INSERT INTO `respuestas_detalle` (`id`, `id_respuesta`, `id_pregunta`, `id_opcion`, `respuesta_texto`, `respuesta_numero`, `respuesta_json`, `creado_el`, `actualizado_el`) VALUES
(1, 1, 3, NULL, NULL, 5.000, NULL, '2025-10-10 18:39:31', '2025-10-10 18:39:31'),
(2, 2, 3, NULL, NULL, 5.000, NULL, '2025-10-10 18:39:39', '2025-10-10 18:39:39'),
(5, 4, 1, NULL, NULL, 5.000, NULL, '2025-10-10 18:42:31', '2025-10-10 18:42:31'),
(6, 4, 2, NULL, 'Todo Bien', 5.000, NULL, '2025-10-10 18:42:31', '2025-10-10 18:42:31'),
(7, 5, 1, NULL, NULL, 5.000, NULL, '2025-10-10 18:43:16', '2025-10-10 18:43:16'),
(8, 5, 2, NULL, 'Todo excelente', 5.000, NULL, '2025-10-10 18:43:16', '2025-10-10 18:43:16'),
(9, 6, 3, NULL, NULL, 5.000, NULL, '2025-10-10 18:44:06', '2025-10-10 18:44:06'),
(13, 9, 3, NULL, NULL, 5.000, NULL, '2025-10-10 18:55:48', '2025-10-10 18:55:48'),
(14, 10, 21, NULL, NULL, 5.000, NULL, '2025-10-10 18:57:20', '2025-10-10 18:57:20'),
(15, 10, 22, NULL, NULL, 5.000, NULL, '2025-10-10 18:57:20', '2025-10-10 18:57:20'),
(16, 11, 21, NULL, NULL, 4.000, NULL, '2025-10-10 18:59:07', '2025-10-10 18:59:07'),
(17, 11, 22, NULL, NULL, 5.000, NULL, '2025-10-10 18:59:07', '2025-10-10 18:59:07'),
(21, 14, 3, NULL, NULL, 1.000, NULL, '2025-10-10 19:04:14', '2025-10-10 19:04:14'),
(22, 15, 3, NULL, NULL, 2.000, NULL, '2025-10-10 19:07:57', '2025-10-10 19:07:57'),
(23, 16, 3, NULL, NULL, 5.000, NULL, '2025-10-10 19:12:07', '2025-10-10 19:12:07'),
(24, 17, 21, NULL, NULL, 5.000, NULL, '2025-10-10 19:27:14', '2025-10-10 19:27:14'),
(25, 17, 22, NULL, NULL, 5.000, NULL, '2025-10-10 19:27:14', '2025-10-10 19:27:14'),
(26, 18, 14, NULL, NULL, 4.000, NULL, '2025-10-11 17:48:46', '2025-10-11 17:48:46'),
(27, 18, 15, NULL, NULL, 5.000, NULL, '2025-10-11 17:48:46', '2025-10-11 17:48:46'),
(28, 19, 3, NULL, NULL, 5.000, NULL, '2025-10-13 17:46:15', '2025-10-13 17:46:15'),
(29, 20, 23, NULL, NULL, 5.000, NULL, '2025-10-17 23:20:42', '2025-10-17 23:20:42'),
(30, 20, 24, 91, NULL, 1.000, NULL, '2025-10-17 23:20:42', '2025-10-17 23:20:42'),
(33, 22, 29, NULL, NULL, 5.000, NULL, '2025-10-18 04:21:01', '2025-10-18 04:21:01'),
(35, 24, 3, NULL, NULL, 5.000, NULL, '2025-10-20 10:57:42', '2025-10-20 10:57:42'),
(36, 25, 3, NULL, NULL, 5.000, NULL, '2025-10-20 16:46:16', '2025-10-20 16:46:16'),
(37, 26, 3, NULL, NULL, 5.000, NULL, '2025-10-20 16:46:20', '2025-10-20 16:46:20'),
(50, 46, 43, 154, NULL, 0.000, NULL, '2025-10-21 05:58:24', '2025-10-21 05:58:24'),
(51, 47, 3, NULL, NULL, 5.000, NULL, '2025-10-21 06:02:04', '2025-10-21 06:02:04'),
(52, 48, 43, 154, NULL, 0.000, NULL, '2025-10-21 06:09:06', '2025-10-21 06:09:06'),
(53, 49, 43, 154, NULL, 0.000, NULL, '2025-10-21 11:36:45', '2025-10-21 11:36:45'),
(54, 50, 44, NULL, NULL, 5.000, NULL, '2025-10-21 14:48:53', '2025-10-21 14:48:53'),
(55, 50, 45, 156, NULL, 1.000, NULL, '2025-10-21 14:48:53', '2025-10-21 14:48:53'),
(56, 51, 44, NULL, NULL, 4.000, NULL, '2025-10-21 14:49:07', '2025-10-21 14:49:07'),
(57, 51, 45, 156, NULL, 1.000, NULL, '2025-10-21 14:49:07', '2025-10-21 14:49:07'),
(58, 52, 44, NULL, NULL, 5.000, NULL, '2025-10-21 14:49:12', '2025-10-21 14:49:12'),
(59, 52, 45, 156, NULL, 1.000, NULL, '2025-10-21 14:49:12', '2025-10-21 14:49:12'),
(60, 53, 44, NULL, NULL, 5.000, NULL, '2025-10-21 14:49:13', '2025-10-21 14:49:13'),
(61, 53, 45, 156, NULL, 1.000, NULL, '2025-10-21 14:49:13', '2025-10-21 14:49:13'),
(62, 54, 44, NULL, NULL, 5.000, NULL, '2025-10-21 14:49:26', '2025-10-21 14:49:26'),
(63, 54, 45, 156, NULL, 1.000, NULL, '2025-10-21 14:49:26', '2025-10-21 14:49:26'),
(64, 55, 44, NULL, NULL, 4.000, NULL, '2025-10-21 14:49:40', '2025-10-21 14:49:40'),
(65, 55, 45, 156, NULL, 1.000, NULL, '2025-10-21 14:49:40', '2025-10-21 14:49:40'),
(66, 56, 44, NULL, NULL, 3.000, NULL, '2025-10-21 14:49:40', '2025-10-21 14:49:40'),
(67, 56, 45, 157, NULL, 0.000, NULL, '2025-10-21 14:49:40', '2025-10-21 14:49:40'),
(68, 57, 44, NULL, NULL, 5.000, NULL, '2025-10-21 14:49:43', '2025-10-21 14:49:43'),
(69, 57, 45, 156, NULL, 1.000, NULL, '2025-10-21 14:49:43', '2025-10-21 14:49:43'),
(70, 58, 44, NULL, NULL, 5.000, NULL, '2025-10-21 14:49:44', '2025-10-21 14:49:44'),
(71, 58, 45, 156, NULL, 1.000, NULL, '2025-10-21 14:49:44', '2025-10-21 14:49:44'),
(72, 59, 44, NULL, NULL, 5.000, NULL, '2025-10-21 14:49:47', '2025-10-21 14:49:47'),
(73, 59, 45, 156, NULL, 1.000, NULL, '2025-10-21 14:49:47', '2025-10-21 14:49:47'),
(74, 60, 44, NULL, NULL, 5.000, NULL, '2025-10-21 14:49:47', '2025-10-21 14:49:47'),
(75, 60, 45, 156, NULL, 1.000, NULL, '2025-10-21 14:49:47', '2025-10-21 14:49:47'),
(76, 61, 44, NULL, NULL, 1.000, NULL, '2025-10-21 14:49:55', '2025-10-21 14:49:55'),
(77, 61, 45, 157, NULL, 0.000, NULL, '2025-10-21 14:49:55', '2025-10-21 14:49:55'),
(78, 62, 44, NULL, NULL, 1.000, NULL, '2025-10-21 14:50:03', '2025-10-21 14:50:03'),
(79, 62, 45, 157, NULL, 0.000, NULL, '2025-10-21 14:50:03', '2025-10-21 14:50:03'),
(80, 63, 44, NULL, NULL, 5.000, NULL, '2025-10-21 14:50:06', '2025-10-21 14:50:06'),
(81, 63, 45, 156, NULL, 1.000, NULL, '2025-10-21 14:50:06', '2025-10-21 14:50:06'),
(82, 64, 44, NULL, NULL, 5.000, NULL, '2025-10-21 14:50:09', '2025-10-21 14:50:09'),
(83, 64, 45, 156, NULL, 1.000, NULL, '2025-10-21 14:50:09', '2025-10-21 14:50:09'),
(84, 65, 44, NULL, NULL, 1.000, NULL, '2025-10-21 14:51:00', '2025-10-21 14:51:00'),
(85, 65, 45, 156, NULL, 1.000, NULL, '2025-10-21 14:51:00', '2025-10-21 14:51:00'),
(86, 66, 44, NULL, NULL, 1.000, NULL, '2025-10-21 14:51:13', '2025-10-21 14:51:13'),
(87, 66, 45, 157, NULL, 0.000, NULL, '2025-10-21 14:51:13', '2025-10-21 14:51:13'),
(88, 67, 44, NULL, NULL, 5.000, NULL, '2025-10-21 14:51:15', '2025-10-21 14:51:15'),
(89, 67, 45, 156, NULL, 1.000, NULL, '2025-10-21 14:51:15', '2025-10-21 14:51:15'),
(90, 68, 44, NULL, NULL, 5.000, NULL, '2025-10-21 14:51:44', '2025-10-21 14:51:44'),
(91, 68, 45, 156, NULL, 1.000, NULL, '2025-10-21 14:51:44', '2025-10-21 14:51:44'),
(92, 69, 44, NULL, NULL, 4.000, NULL, '2025-10-21 14:52:08', '2025-10-21 14:52:08'),
(93, 69, 45, 156, NULL, 1.000, NULL, '2025-10-21 14:52:08', '2025-10-21 14:52:08'),
(94, 70, 44, NULL, NULL, 5.000, NULL, '2025-10-21 14:52:38', '2025-10-21 14:52:38'),
(95, 70, 45, 156, NULL, 1.000, NULL, '2025-10-21 14:52:38', '2025-10-21 14:52:38');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `respuestas_encuesta`
--

CREATE TABLE `respuestas_encuesta` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `id_encuesta` bigint(20) UNSIGNED NOT NULL,
  `id_usuario_final` bigint(20) UNSIGNED DEFAULT NULL,
  `canal` enum('enlace','correo','qr','kiosco') NOT NULL DEFAULT 'enlace',
  `enviada_en` datetime DEFAULT NULL,
  `creado_el` timestamp NULL DEFAULT current_timestamp(),
  `actualizado_el` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Volcado de datos para la tabla `respuestas_encuesta`
--

INSERT INTO `respuestas_encuesta` (`id`, `id_encuesta`, `id_usuario_final`, `canal`, `enviada_en`, `creado_el`, `actualizado_el`) VALUES
(1, 4, 1, 'enlace', '2025-10-10 20:39:31', '2025-10-10 18:39:31', '2025-10-10 18:39:31'),
(2, 4, 2, 'enlace', '2025-10-10 20:39:39', '2025-10-10 18:39:39', '2025-10-10 18:39:39'),
(4, 2, 4, 'enlace', '2025-10-10 20:42:31', '2025-10-10 18:42:31', '2025-10-10 18:42:31'),
(5, 2, 5, 'enlace', '2025-10-10 20:43:16', '2025-10-10 18:43:16', '2025-10-10 18:43:16'),
(6, 4, 6, 'enlace', '2025-10-10 20:44:06', '2025-10-10 18:44:06', '2025-10-10 18:44:06'),
(9, 4, 8, 'enlace', '2025-10-10 20:55:48', '2025-10-10 18:55:48', '2025-10-10 18:55:48'),
(10, 15, 9, 'enlace', '2025-10-10 20:57:20', '2025-10-10 18:57:20', '2025-10-10 18:57:20'),
(11, 15, 10, 'enlace', '2025-10-10 20:59:07', '2025-10-10 18:59:07', '2025-10-10 18:59:07'),
(14, 4, 12, 'enlace', '2025-10-10 21:04:14', '2025-10-10 19:04:14', '2025-10-10 19:04:14'),
(15, 4, 13, 'enlace', '2025-10-10 21:07:57', '2025-10-10 19:07:57', '2025-10-10 19:07:57'),
(16, 4, 14, 'enlace', '2025-10-10 21:12:07', '2025-10-10 19:12:07', '2025-10-10 19:12:07'),
(17, 15, 15, 'enlace', '2025-10-10 21:27:14', '2025-10-10 19:27:14', '2025-10-10 19:27:14'),
(18, 10, 1, 'enlace', '2025-10-11 19:48:46', '2025-10-11 17:48:46', '2025-10-11 17:48:46'),
(19, 4, 16, 'enlace', '2025-10-13 19:46:15', '2025-10-13 17:46:15', '2025-10-13 17:46:15'),
(20, 16, 1, 'enlace', '2025-10-18 01:20:42', '2025-10-17 23:20:42', '2025-10-17 23:20:42'),
(22, 19, 17, 'enlace', '2025-10-18 06:21:01', '2025-10-18 04:21:01', '2025-10-18 04:21:01'),
(24, 4, 19, 'enlace', '2025-10-20 12:57:42', '2025-10-20 10:57:42', '2025-10-20 10:57:42'),
(25, 4, 20, 'enlace', '2025-10-20 18:46:16', '2025-10-20 16:46:16', '2025-10-20 16:46:16'),
(26, 4, 21, 'enlace', '2025-10-20 18:46:20', '2025-10-20 16:46:20', '2025-10-20 16:46:20'),
(46, 28, 29, 'enlace', '2025-10-20 23:58:24', '2025-10-21 05:58:24', '2025-10-21 05:58:24'),
(47, 4, 30, 'enlace', '2025-10-21 00:02:04', '2025-10-21 06:02:04', '2025-10-21 06:02:04'),
(48, 28, 31, 'enlace', '2025-10-21 00:09:06', '2025-10-21 06:09:06', '2025-10-21 06:09:06'),
(49, 28, 32, 'enlace', '2025-10-21 05:36:45', '2025-10-21 11:36:45', '2025-10-21 11:36:45'),
(50, 29, 33, 'enlace', '2025-10-21 08:48:53', '2025-10-21 14:48:53', '2025-10-21 14:48:53'),
(51, 29, 34, 'enlace', '2025-10-21 08:49:07', '2025-10-21 14:49:07', '2025-10-21 14:49:07'),
(52, 29, 35, 'enlace', '2025-10-21 08:49:12', '2025-10-21 14:49:12', '2025-10-21 14:49:12'),
(53, 29, 36, 'enlace', '2025-10-21 08:49:13', '2025-10-21 14:49:13', '2025-10-21 14:49:13'),
(54, 29, 37, 'enlace', '2025-10-21 08:49:26', '2025-10-21 14:49:26', '2025-10-21 14:49:26'),
(55, 29, 40, 'enlace', '2025-10-21 08:49:40', '2025-10-21 14:49:40', '2025-10-21 14:49:40'),
(56, 29, 41, 'enlace', '2025-10-21 08:49:40', '2025-10-21 14:49:40', '2025-10-21 14:49:40'),
(57, 29, 43, 'enlace', '2025-10-21 08:49:43', '2025-10-21 14:49:43', '2025-10-21 14:49:43'),
(58, 29, 45, 'enlace', '2025-10-21 08:49:44', '2025-10-21 14:49:44', '2025-10-21 14:49:44'),
(59, 29, 46, 'enlace', '2025-10-21 08:49:47', '2025-10-21 14:49:47', '2025-10-21 14:49:47'),
(60, 29, 47, 'enlace', '2025-10-21 08:49:47', '2025-10-21 14:49:47', '2025-10-21 14:49:47'),
(61, 29, 50, 'enlace', '2025-10-21 08:49:55', '2025-10-21 14:49:55', '2025-10-21 14:49:55'),
(62, 29, 51, 'enlace', '2025-10-21 08:50:03', '2025-10-21 14:50:03', '2025-10-21 14:50:03'),
(63, 29, 53, 'enlace', '2025-10-21 08:50:06', '2025-10-21 14:50:06', '2025-10-21 14:50:06'),
(64, 29, 60, 'enlace', '2025-10-21 08:50:09', '2025-10-21 14:50:09', '2025-10-21 14:50:09'),
(65, 29, 61, 'enlace', '2025-10-21 08:51:00', '2025-10-21 14:51:00', '2025-10-21 14:51:00'),
(66, 29, 69, 'enlace', '2025-10-21 08:51:13', '2025-10-21 14:51:13', '2025-10-21 14:51:13'),
(67, 29, 70, 'enlace', '2025-10-21 08:51:15', '2025-10-21 14:51:15', '2025-10-21 14:51:15'),
(68, 29, 73, 'enlace', '2025-10-21 08:51:44', '2025-10-21 14:51:44', '2025-10-21 14:51:44'),
(69, 29, 75, 'enlace', '2025-10-21 08:52:08', '2025-10-21 14:52:08', '2025-10-21 14:52:08'),
(70, 29, 76, 'enlace', '2025-10-21 08:52:38', '2025-10-21 14:52:38', '2025-10-21 14:52:38');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--

CREATE TABLE `roles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Volcado de datos para la tabla `roles`
--

INSERT INTO `roles` (`id`, `nombre`, `slug`, `created_at`, `updated_at`) VALUES
(1, 'Administrador', 'admin', '2025-10-10 15:06:58', '2025-10-10 15:06:58'),
(2, 'Gerente', 'gerente', '2025-10-10 15:06:58', '2025-10-10 15:06:58');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `usuario` varchar(60) NOT NULL,
  `correo` varchar(190) DEFAULT NULL,
  `contra` varchar(255) NOT NULL,
  `recordar_token` varchar(100) DEFAULT NULL,
  `creado_el` timestamp NULL DEFAULT current_timestamp(),
  `actualizado_el` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `usuario`, `correo`, `contra`, `recordar_token`, `creado_el`, `actualizado_el`) VALUES
(1, 'Administrador', 'admin', 'admin@local', '$2y$10$5nb6zH6HSJXC4n0aEwfKz.3Voy.WfMlCzcnpNLac9y.BR4oKKdjGy', NULL, '2025-10-10 15:06:58', '2025-10-10 15:07:52'),
(2, 'Gerente General', 'gerente', 'gerente@local', '$2y$10$lyn4zHB2UT.qurwymAWdo.e86BuKP59JtDDtOvjcq7JqulHwRKU5y', NULL, '2025-10-10 15:06:58', '2025-10-10 15:06:58'),
(3, 'Sergio Mijares', 'SergioMijares', 'Sergio@vectorsystem.bond', '$2y$10$f2BWTN0JnNboF1Ry.CUDxu57od3hON7i5szMRzQUA.uNDl14xk7hK', NULL, '2025-10-10 15:15:21', '2025-10-10 15:24:49'),
(4, 'Samuel', 'Mendez', 'Samuel@gmail.com', '$2y$10$7V4MptlRJ1vfVdY4J/vSw.lvYT1ul18rS79EDz24iwq/046L5hBLi', NULL, '2025-10-10 15:16:27', '2025-10-10 15:16:27'),
(13, 'rodri', 'lopez', 'rodri@gmail.com', '$2y$10$SHEI9iOjASY4Ixxo1UPV/u/FK2Mw6TU3oPBYNRthvp29NFyxw06Eu', NULL, '2025-10-10 16:07:53', '2025-10-10 16:07:53'),
(14, 'Juan', 'Perez', 'JuanP@gmail.com', '$2y$10$jNOhEiW3BQhrFM1gF.E6VePCH1pAWo.jigowrYeHpDSsnBNYhl1zi', NULL, '2025-10-10 18:02:51', '2025-10-10 18:02:51'),
(15, 'Aleks MedCer', 'MedCer', NULL, '$2y$10$QQM1Si7z1/6zJni5m5Jbj.FmMP0Z2M2cGoLg/K6IQOwhEHOWssQDC', NULL, '2025-10-13 05:57:39', '2025-10-13 05:57:39'),
(16, 'Tú', 'Prueba', 'Prueba@vectorsystem.bond', '$2y$10$67HF0RbvkrEiDv/zITzOvunvsrBAi3sm8GUJfXo.RmCFExomKXtFK', NULL, '2025-10-18 02:35:12', '2025-10-18 02:35:12'),
(17, 'Richie Monroy', 'Monroy', 'Monroy@vectorsystem.bond', '$2y$10$moPpYaxwpUUVuch/jofpieMJXmok6dDNg520IDWzdgH3hGSzLcUUS', NULL, '2025-10-18 04:16:50', '2025-10-18 04:16:50'),
(27, 'Daniel Castillo', 'DanCastle', NULL, '$2y$10$VaQolwBozl6RgfD7CUaXwe2hvvXWCMdEe8oVaMytd5PuOujBV/SVi', NULL, '2025-10-24 06:34:43', '2025-10-24 06:45:24');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios_finales`
--

CREATE TABLE `usuarios_finales` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `apellido` varchar(120) NOT NULL,
  `celular` varchar(20) NOT NULL,
  `correo` varchar(190) DEFAULT NULL,
  `creado_el` timestamp NULL DEFAULT current_timestamp(),
  `actualizado_el` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Volcado de datos para la tabla `usuarios_finales`
--

INSERT INTO `usuarios_finales` (`id`, `nombre`, `apellido`, `celular`, `correo`, `creado_el`, `actualizado_el`) VALUES
(1, 'Julio Alejandro', 'Medina', '9617017722', NULL, '2025-10-10 18:39:31', '2025-10-18 02:52:26'),
(2, 'Sergio', 'Lopez', '9612352532', 'ser@gmail.com', '2025-10-10 18:39:39', '2025-10-10 18:39:39'),
(3, 'Samuel', 'Mendez', '9652341458', 'sam@gmail.com', '2025-10-10 18:41:13', '2025-10-10 18:41:13'),
(4, 'Rodrigo', 'Zuñiga', '9655862536', 'Zuñiga@gmail.com', '2025-10-10 18:42:31', '2025-10-10 18:42:31'),
(5, 'Julio', 'Medina', '9658202147', 'med@gmail.com', '2025-10-10 18:43:16', '2025-10-10 18:43:16'),
(6, 'Emma', 'Reyes', '9625893614', 're@mail.com7', '2025-10-10 18:44:06', '2025-10-10 18:44:06'),
(7, 'Vilchis', 'Santis', '962581475', 'vil@gmail.com', '2025-10-10 18:53:12', '2025-10-10 18:53:12'),
(8, 'Gregorio', 'Diaz', '961-560-32-62', 'gregoriojdh@gmail.com', '2025-10-10 18:55:48', '2025-10-10 18:59:08'),
(9, 'sheila', 'gomez', '474737292', 'sheila@gmail.com', '2025-10-10 18:57:20', '2025-10-10 18:57:20'),
(10, 'adriana', 'gutierrez', '827336282', 'adriana@gmail.com', '2025-10-10 18:59:07', '2025-10-10 18:59:07'),
(11, 'Sergio', 'Mijares', '9632581477', 'mijares@gmail.com', '2025-10-10 19:01:39', '2025-10-10 19:01:39'),
(12, 'Emmanuel', 'Reyes', '9616607444', 'reyes@prueba.lut', '2025-10-10 19:04:14', '2025-10-10 19:04:14'),
(13, 'Sebastian', 'Mejia', '9632581473', 'mej@gmail.com', '2025-10-10 19:07:57', '2025-10-10 19:07:57'),
(14, 'Maria', 'Solorzano', '7852143569', 'solor@gmail.com', '2025-10-10 19:12:07', '2025-10-10 19:12:07'),
(15, 'Angel', 'Meza', '1234567890', 'noquiero@nuhuh.mu', '2025-10-10 19:27:14', '2025-10-10 19:27:14'),
(16, 'dasdsa', 'dsadsa', '9838944234', NULL, '2025-10-13 17:46:15', '2025-10-13 17:46:15'),
(17, 'Jesus Ricardo', 'De la cruz Monroy', '9613997242', 'ricamon98505@gmail.com', '2025-10-18 04:21:01', '2025-10-18 04:21:01'),
(18, 'Juan', 'Perez', '9163511245', NULL, '2025-10-18 04:46:24', '2025-10-18 04:46:24'),
(19, 'Enrique', 'Peña Nieto', '554 354 8925', 'PresidenteEPN@pri.legal.mx', '2025-10-20 10:57:42', '2025-10-20 10:57:42'),
(20, 'Claudia', 'Sheinbaum', '5532415678', 'SheionbaumSA@presidentA.republica.mexicana', '2025-10-20 16:46:16', '2025-10-20 16:46:16'),
(21, 'Andres Manuel', 'López Obrador', '9611439451', NULL, '2025-10-20 16:46:20', '2025-10-20 16:47:09'),
(22, 'Bon Jhon', 'Jovi', '2134056185', NULL, '2025-10-21 01:41:30', '2025-10-21 02:38:03'),
(29, 'Pedro', 'Sola', '9617558231', 'Correofalso1000@gmail.com', '2025-10-21 05:58:24', '2025-10-21 05:58:24'),
(30, 'Richie', 'Monroy', '5523450988', NULL, '2025-10-21 06:02:04', '2025-10-21 06:02:04'),
(31, 'Toby', 'Cilantro Guadalupo', '5522130048', 'Toby@Miau.Miau', '2025-10-21 06:09:06', '2025-10-21 06:09:06'),
(32, 'Daniel', 'Castillo', '9613578943', NULL, '2025-10-21 11:36:45', '2025-10-21 11:36:45'),
(33, 'Rodrigo', 'Interiano Zuñiga', '9613267349', 'rodriozuniga@gmail.com', '2025-10-21 14:48:53', '2025-10-21 14:48:53'),
(34, 'Gabriel', 'Pérez Velázquez', '9612325883', NULL, '2025-10-21 14:49:07', '2025-10-21 14:49:07'),
(35, 'Tobias', 'Hidalgo', '9611231233', NULL, '2025-10-21 14:49:12', '2025-10-21 14:49:12'),
(36, 'Jose José', 'No se', '9173626171', 'vivajosejose@gmail.com', '2025-10-21 14:49:13', '2025-10-21 14:49:13'),
(37, 'Sergio', 'Dominguez', '9612290037', 'sergiodejesusdominguezmijares@gmail.com', '2025-10-21 14:49:26', '2025-10-21 14:49:26'),
(40, 'Angel', 'Hernandez', '9612436341', NULL, '2025-10-21 14:49:40', '2025-10-21 14:49:40'),
(41, '77766h6t', '7y6gh', 'Jhhuhy7yg', 'kgiyutuygy', '2025-10-21 14:49:40', '2025-10-21 14:49:40'),
(43, 'Mac', 'López', '961123456', 'Mac.mara@gmail.com', '2025-10-21 14:49:43', '2025-10-21 14:49:43'),
(45, 'Brandon', 'Flores', '5678942689', NULL, '2025-10-21 14:49:44', '2025-10-21 14:49:44'),
(46, 'Javier', 'Bieber', '9611691173', 'javier@gmail.com', '2025-10-21 14:49:47', '2025-10-21 14:49:47'),
(47, 'Edmundo', 'Diaz', '9613164191', NULL, '2025-10-21 14:49:47', '2025-10-21 14:49:47'),
(50, 'Rodrigo', 'Zuñiga', '1234567891', NULL, '2025-10-21 14:49:55', '2025-10-21 14:49:55'),
(51, 'Gabriel Isaac', 'Alvarado Puch', '9612790092', NULL, '2025-10-21 14:50:03', '2025-10-21 14:50:03'),
(53, 'Ricardo', 'Dominguez', '9612290789', 'ricardo @gmail.com', '2025-10-21 14:50:06', '2025-10-21 14:50:06'),
(60, 'Samuel', 'Méndez Sánchez', '9614601863', 'samuelmesa04@gmail.com', '2025-10-21 14:50:09', '2025-10-21 14:50:09'),
(61, 'Jair', 'Reyes', '9161504437', 'Reyes@gmail.com', '2025-10-21 14:51:00', '2025-10-21 14:51:00'),
(69, 'Frida', '', '9681187790', NULL, '2025-10-21 14:51:13', '2025-10-21 14:51:13'),
(70, 'Andres Manuel', 'Lopez Obrador', '5552098712', NULL, '2025-10-21 14:51:15', '2025-10-21 14:51:15'),
(73, 'Andrés', 'Trujillo', '9611374464', NULL, '2025-10-21 14:51:44', '2025-10-21 14:51:44'),
(75, 'harry', 'styles', '234567890', NULL, '2025-10-21 14:52:08', '2025-10-21 14:52:08'),
(76, 'Aida Guillermina', 'Cossio Martinez', '9617829231', NULL, '2025-10-21 14:52:38', '2025-10-21 14:52:38');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios_roles`
--

CREATE TABLE `usuarios_roles` (
  `id_usuario` bigint(20) UNSIGNED NOT NULL,
  `id_rol` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Volcado de datos para la tabla `usuarios_roles`
--

INSERT INTO `usuarios_roles` (`id_usuario`, `id_rol`) VALUES
(1, 1),
(2, 2),
(3, 1),
(4, 2),
(13, 2),
(14, 2),
(15, 1),
(16, 2),
(17, 1),
(27, 2);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `encuestas`
--
ALTER TABLE `encuestas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token_publico` (`token_publico`),
  ADD KEY `idx_enc_estado_fechas` (`estado`,`inicia_en`,`termina_en`),
  ADD KEY `idx_enc_id_plantilla` (`id_plantilla`),
  ADD KEY `fk_encuestas_usuario` (`id_usuario`),
  ADD KEY `idx_encuestas_id_usuario` (`id_usuario`);

--
-- Indices de la tabla `plantillas`
--
ALTER TABLE `plantillas`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `plantilla_opciones`
--
ALTER TABLE `plantilla_opciones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_po_pregunta` (`id_pregunta`);

--
-- Indices de la tabla `plantilla_preguntas`
--
ALTER TABLE `plantilla_preguntas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_pp_plantilla` (`id_plantilla`);

--
-- Indices de la tabla `respuestas_detalle`
--
ALTER TABLE `respuestas_detalle`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_detalle_resp_preg` (`id_respuesta`,`id_pregunta`),
  ADD KEY `idx_detalle_opcion` (`id_opcion`),
  ADD KEY `fk_rdet_pregunta` (`id_pregunta`);

--
-- Indices de la tabla `respuestas_encuesta`
--
ALTER TABLE `respuestas_encuesta`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_respuestas_encuesta_fecha` (`id_encuesta`,`enviada_en`),
  ADD KEY `idx_respuestas_usuario_final` (`id_usuario_final`);

--
-- Indices de la tabla `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_roles_slug` (`slug`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_usuarios_usuario` (`usuario`),
  ADD UNIQUE KEY `uk_usuarios_correo` (`correo`),
  ADD KEY `idx_usuario` (`usuario`),
  ADD KEY `idx_correo` (`correo`);

--
-- Indices de la tabla `usuarios_finales`
--
ALTER TABLE `usuarios_finales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_usuarios_finales_celular` (`celular`),
  ADD UNIQUE KEY `uk_usuarios_finales_correo` (`correo`);

--
-- Indices de la tabla `usuarios_roles`
--
ALTER TABLE `usuarios_roles`
  ADD PRIMARY KEY (`id_usuario`,`id_rol`),
  ADD UNIQUE KEY `uk_ur_usuario_unico` (`id_usuario`),
  ADD KEY `fk_ur_rol` (`id_rol`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `encuestas`
--
ALTER TABLE `encuestas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT de la tabla `plantillas`
--
ALTER TABLE `plantillas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT de la tabla `plantilla_opciones`
--
ALTER TABLE `plantilla_opciones`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=158;

--
-- AUTO_INCREMENT de la tabla `plantilla_preguntas`
--
ALTER TABLE `plantilla_preguntas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT de la tabla `respuestas_detalle`
--
ALTER TABLE `respuestas_detalle`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=96;

--
-- AUTO_INCREMENT de la tabla `respuestas_encuesta`
--
ALTER TABLE `respuestas_encuesta`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- AUTO_INCREMENT de la tabla `roles`
--
ALTER TABLE `roles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT de la tabla `usuarios_finales`
--
ALTER TABLE `usuarios_finales`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=78;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `encuestas`
--
ALTER TABLE `encuestas`
  ADD CONSTRAINT `fk_encuestas_plantilla` FOREIGN KEY (`id_plantilla`) REFERENCES `plantillas` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_encuestas_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `plantilla_opciones`
--
ALTER TABLE `plantilla_opciones`
  ADD CONSTRAINT `fk_po_pregunta` FOREIGN KEY (`id_pregunta`) REFERENCES `plantilla_preguntas` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `plantilla_preguntas`
--
ALTER TABLE `plantilla_preguntas`
  ADD CONSTRAINT `fk_pp_plantilla` FOREIGN KEY (`id_plantilla`) REFERENCES `plantillas` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `respuestas_detalle`
--
ALTER TABLE `respuestas_detalle`
  ADD CONSTRAINT `fk_rdet_opcion` FOREIGN KEY (`id_opcion`) REFERENCES `plantilla_opciones` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_rdet_pregunta` FOREIGN KEY (`id_pregunta`) REFERENCES `plantilla_preguntas` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_rdet_respuesta` FOREIGN KEY (`id_respuesta`) REFERENCES `respuestas_encuesta` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `respuestas_encuesta`
--
ALTER TABLE `respuestas_encuesta`
  ADD CONSTRAINT `fk_renc_encuesta` FOREIGN KEY (`id_encuesta`) REFERENCES `encuestas` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_renc_usuario_final` FOREIGN KEY (`id_usuario_final`) REFERENCES `usuarios_finales` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `usuarios_roles`
--
ALTER TABLE `usuarios_roles`
  ADD CONSTRAINT `fk_ur_rol` FOREIGN KEY (`id_rol`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ur_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
