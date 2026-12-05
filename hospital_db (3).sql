-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 01-12-2026 a las 04:21:46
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
-- Base de datos: `hospital_db`
--

DELIMITER $$
--
-- Procedimientos
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_liberar_cama` (IN `p_id_asignacion` INT UNSIGNED)   BEGIN
    UPDATE ASIGNACION_CAMA
    SET fecha_hora_fin = CURRENT_TIMESTAMP,
        estado = 'FINALIZADA'
    WHERE id_asignacion = p_id_asignacion
      AND fecha_hora_fin IS NULL;

    SELECT ROW_COUNT() AS asignaciones_liberadas;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_registrar_cita` (IN `p_fecha` DATE, IN `p_horario` TIME, IN `p_motivo` VARCHAR(255), IN `p_id_paciente` INT UNSIGNED, IN `p_id_medico` INT UNSIGNED)   BEGIN
    INSERT INTO CITA
    (fecha, horario, motivo, estado, id_paciente, id_medico)
    VALUES
    (p_fecha, p_horario, p_motivo, 'PROGRAMADA',
     p_id_paciente, p_id_medico);

    SELECT LAST_INSERT_ID() AS nueva_cita;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_registrar_paciente` (IN `p_nombre` VARCHAR(80), IN `p_apellidos` VARCHAR(120), IN `p_fecha_nacimiento` DATE, IN `p_telefono` VARCHAR(20), IN `p_direccion` VARCHAR(180))   BEGIN
    INSERT INTO PACIENTE
    (nombre, apellidos, fecha_nacimiento, telefono, direccion)
    VALUES
    (p_nombre, p_apellidos, p_fecha_nacimiento, p_telefono, p_direccion);

    SELECT LAST_INSERT_ID() AS nuevo_id_paciente;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_registrar_urgencia` (IN `p_fecha` DATE, IN `p_hora` TIME, IN `p_sintomas` TEXT, IN `p_id_paciente` INT UNSIGNED)   BEGIN
    INSERT INTO URGENCIA
    (fecha_ingreso, hora_llegada, sintomas, estado_atencion, id_paciente)
    VALUES
    (p_fecha, p_hora, p_sintomas, 'RECIBIDA', p_id_paciente);

    SELECT LAST_INSERT_ID() AS nuevo_ingreso;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `alergias`
--

CREATE TABLE `alergias` (
  `id_alergia` int(10) UNSIGNED NOT NULL,
  `id_paciente` int(10) UNSIGNED NOT NULL,
  `tipo` enum('ALIMENTARIA','MEDICAMENTO','AMBIENTAL','OTRA') NOT NULL,
  `sustancia` varchar(120) NOT NULL,
  `reaccion` varchar(255) DEFAULT NULL,
  `gravedad` enum('LEVE','MODERADA','GRAVE','NO_DOCUMENTADA') NOT NULL DEFAULT 'NO_DOCUMENTADA',
  `observaciones` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `alergias`
--

INSERT INTO `alergias` (`id_alergia`, `id_paciente`, `tipo`, `sustancia`, `reaccion`, `gravedad`, `observaciones`) VALUES
(16, 1, 'MEDICAMENTO', 'Penicilina', 'Erupcion cutanea', 'MODERADA', 'Registro ficticio.'),
(17, 3, 'ALIMENTARIA', 'Cacahuate', 'Comezon e irritacion', 'MODERADA', 'Registro ficticio.'),
(18, 4, 'MEDICAMENTO', 'Ibuprofeno', 'Molestia gastrica', 'LEVE', 'Registro ficticio.'),
(19, 5, 'AMBIENTAL', 'Polvo', 'Estornudos y congestion nasal', 'LEVE', 'Registro ficticio.'),
(20, 6, 'ALIMENTARIA', 'Mariscos', 'Urticaria', 'MODERADA', 'Registro ficticio.'),
(21, 8, 'MEDICAMENTO', 'Amoxicilina', 'Erupcion cutanea', 'MODERADA', 'Registro ficticio.'),
(22, 9, 'ALIMENTARIA', 'Leche', 'Molestia digestiva', 'LEVE', 'Registro ficticio.'),
(23, 10, 'AMBIENTAL', 'Polen', 'Rinitis', 'LEVE', 'Registro ficticio.'),
(24, 13, 'AMBIENTAL', 'Pelo de gato', 'Estornudos', 'LEVE', 'Registro ficticio.'),
(25, 15, 'OTRA', 'Latex', 'Irritacion cutanea', 'MODERADA', 'Registro ficticio.');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `antecedentes_hereditarios`
--

CREATE TABLE `antecedentes_hereditarios` (
  `id_antecedente` int(10) UNSIGNED NOT NULL,
  `id_paciente` int(10) UNSIGNED NOT NULL,
  `familiar` varchar(80) NOT NULL,
  `enfermedad` varchar(150) NOT NULL,
  `observaciones` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `antecedentes_hereditarios`
--

INSERT INTO `antecedentes_hereditarios` (`id_antecedente`, `id_paciente`, `familiar`, `enfermedad`, `observaciones`) VALUES
(16, 1, 'Madre', 'Diabetes tipo 2', 'Antecedente ficticio.'),
(17, 2, 'Padre', 'Hipertension arterial', 'Antecedente ficticio.'),
(18, 3, 'Abuela materna', 'Diabetes tipo 2', 'Antecedente ficticio.'),
(19, 4, 'Padre', 'Hipertension arterial', 'Antecedente ficticio.'),
(20, 5, 'Madre', 'Asma', 'Antecedente ficticio.'),
(21, 6, 'Madre', 'Diabetes tipo 2', 'Antecedente ficticio.'),
(22, 7, 'Abuelo paterno', 'Hipertension arterial', 'Antecedente ficticio.'),
(23, 8, 'Madre', 'Alergias respiratorias', 'Antecedente ficticio.'),
(24, 9, 'Padre', 'Asma', 'Antecedente ficticio.'),
(25, 10, 'Madre', 'Hipertension arterial', 'Antecedente ficticio.'),
(26, 11, 'Abuela materna', 'Osteoporosis', 'Antecedente ficticio.'),
(27, 12, 'Padre', 'Colesterol elevado', 'Antecedente ficticio.'),
(28, 13, 'Madre', 'Rinitis alergica', 'Antecedente ficticio.'),
(29, 14, 'Abuelo materno', 'Diabetes tipo 2', 'Antecedente ficticio.'),
(30, 15, 'Padre', 'Hipertension arterial', 'Antecedente ficticio.');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `asignacion_cama`
--

CREATE TABLE `asignacion_cama` (
  `id_asignacion` int(10) UNSIGNED NOT NULL,
  `fecha_hora_inicio` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_hora_fin` datetime DEFAULT NULL,
  `estado` enum('ACTIVA','FINALIZADA') NOT NULL DEFAULT 'ACTIVA',
  `id_cama` int(10) UNSIGNED NOT NULL,
  `id_paciente` int(10) UNSIGNED NOT NULL,
  `id_urgencia` int(10) UNSIGNED DEFAULT NULL,
  `id_medico` int(10) UNSIGNED DEFAULT NULL,
  `cama_activa` int(10) UNSIGNED GENERATED ALWAYS AS (case when `fecha_hora_fin` is null then `id_cama` else NULL end) STORED
) ;

--
-- Volcado de datos para la tabla `asignacion_cama`
--

INSERT INTO `asignacion_cama` (`id_asignacion`, `fecha_hora_inicio`, `fecha_hora_fin`, `estado`, `id_cama`, `id_paciente`, `id_urgencia`, `id_medico`) VALUES
(1, '2026-11-10 10:00:00', NULL, 'ACTIVA', 1, 2, 2, NULL),
(2, '2026-11-11 13:00:00', NULL, 'ACTIVA', 2, 4, 5, NULL),
(3, '2026-11-09 08:00:00', '2026-11-10 09:00:00', 'FINALIZADA', 3, 5, 3, NULL),
(4, '2026-11-08 12:00:00', '2026-11-09 12:00:00', 'FINALIZADA', 4, 6, 4, NULL),
(5, '2026-11-12 15:00:00', NULL, 'ACTIVA', 5, 8, 8, NULL);

--
-- Disparadores `asignacion_cama`
--
DELIMITER $$
CREATE TRIGGER `trg_liberar_cama` AFTER UPDATE ON `asignacion_cama` FOR EACH ROW BEGIN
    IF OLD.fecha_hora_fin IS NULL
       AND NEW.fecha_hora_fin IS NOT NULL
    THEN
        UPDATE CAMA
        SET estado = 'DISPONIBLE'
        WHERE id_cama = NEW.id_cama
          AND NOT EXISTS (
              SELECT 1
              FROM ASIGNACION_CAMA
              WHERE id_cama = NEW.id_cama
                AND fecha_hora_fin IS NULL
                AND id_asignacion <> NEW.id_asignacion
          );
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_ocupar_cama` AFTER INSERT ON `asignacion_cama` FOR EACH ROW BEGIN
    IF NEW.fecha_hora_fin IS NULL THEN
        UPDATE CAMA
        SET estado = 'OCUPADA'
        WHERE id_cama = NEW.id_cama;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `atencion_medica`
--

CREATE TABLE `atencion_medica` (
  `id_atencion` int(10) UNSIGNED NOT NULL,
  `tipo_atencion` enum('CONSULTA','URGENCIA') NOT NULL,
  `diagnostico_general` text DEFAULT NULL,
  `id_cita` int(10) UNSIGNED DEFAULT NULL,
  `id_urgencia` int(10) UNSIGNED DEFAULT NULL
) ;

--
-- Volcado de datos para la tabla `atencion_medica`
--

INSERT INTO `atencion_medica` (`id_atencion`, `tipo_atencion`, `diagnostico_general`, `id_cita`, `id_urgencia`) VALUES
(1, 'CONSULTA', 'Consulta general registrada', 7, NULL),
(2, 'CONSULTA', 'Control medico registrado', 9, NULL),
(3, 'URGENCIA', 'Atencion inicial de urgencias', NULL, 1),
(4, 'URGENCIA', 'Atencion respiratoria', NULL, 2),
(5, 'URGENCIA', 'Atencion por fiebre', NULL, 3),
(6, 'URGENCIA', 'Atencion traumatologica', NULL, 5);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cama`
--

CREATE TABLE `cama` (
  `id_cama` int(10) UNSIGNED NOT NULL,
  `codigo` varchar(20) NOT NULL,
  `ubicacion` varchar(100) NOT NULL,
  `estado` enum('DISPONIBLE','OCUPADA','FUERA_SERVICIO') NOT NULL DEFAULT 'DISPONIBLE',
  `id_habitacion` int(10) UNSIGNED DEFAULT NULL,
  `tipo_cama` enum('HOSPITALIZACION','TRIAJE') NOT NULL DEFAULT 'HOSPITALIZACION'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `cama`
--

INSERT INTO `cama` (`id_cama`, `codigo`, `ubicacion`, `estado`, `id_habitacion`, `tipo_cama`) VALUES
(1, 'C-101', 'Piso 1 - Habitacion 101', 'OCUPADA', 26, 'HOSPITALIZACION'),
(2, 'C-102', 'Piso 1 - Habitacion 101', 'OCUPADA', 26, 'HOSPITALIZACION'),
(3, 'C-103', 'Piso 1 - Habitacion 102', 'DISPONIBLE', 25, 'HOSPITALIZACION'),
(4, 'C-104', 'Piso 1 - Habitacion 102', 'DISPONIBLE', 25, 'HOSPITALIZACION'),
(5, 'C-201', 'Piso 2 - Habitacion 201', 'OCUPADA', 28, 'HOSPITALIZACION'),
(6, 'C-202', 'Piso 2 - Habitacion 201', 'DISPONIBLE', 28, 'HOSPITALIZACION'),
(7, 'C-203', 'Piso 2 - Habitacion 202', 'DISPONIBLE', 27, 'HOSPITALIZACION'),
(8, 'C-204', 'Piso 2 - Habitacion 202', 'DISPONIBLE', 27, 'HOSPITALIZACION'),
(9, 'C-301', 'Piso 3 - Habitacion 301', 'FUERA_SERVICIO', 29, 'HOSPITALIZACION'),
(10, 'C-302', 'Piso 3 - Habitacion 301', 'DISPONIBLE', 29, 'HOSPITALIZACION'),
(11, 'C-601', 'Piso 6 - Habitación 601', 'DISPONIBLE', 3, 'HOSPITALIZACION'),
(12, 'C-602', 'Piso 6 - Habitación 601', 'DISPONIBLE', 3, 'HOSPITALIZACION'),
(13, 'C-603', 'Piso 6 - Habitación 601', 'DISPONIBLE', 3, 'HOSPITALIZACION'),
(14, 'C-604', 'Piso 6 - Habitación 602', 'DISPONIBLE', 2, 'HOSPITALIZACION'),
(15, 'C-605', 'Piso 6 - Habitación 602', 'DISPONIBLE', 2, 'HOSPITALIZACION'),
(16, 'C-606', 'Piso 6 - Habitación 602', 'DISPONIBLE', 2, 'HOSPITALIZACION'),
(17, 'C-607', 'Piso 6 - Habitación 603', 'DISPONIBLE', 1, 'HOSPITALIZACION'),
(18, 'C-608', 'Piso 6 - Habitación 603', 'DISPONIBLE', 1, 'HOSPITALIZACION'),
(26, 'T-01', 'Piso 1 - Urgencias - Estación de triaje 01', 'DISPONIBLE', 4, 'TRIAJE'),
(27, 'T-02', 'Piso 1 - Urgencias - Estación de triaje 02', 'DISPONIBLE', 5, 'TRIAJE'),
(28, 'T-03', 'Piso 1 - Urgencias - Estación de triaje 03', 'DISPONIBLE', 6, 'TRIAJE'),
(29, 'T-04', 'Piso 1 - Urgencias - Estación de triaje 04', 'DISPONIBLE', 7, 'TRIAJE'),
(30, 'T-05', 'Piso 1 - Urgencias - Estación de triaje 05', 'DISPONIBLE', 8, 'TRIAJE'),
(33, 'C-401', 'Piso 4 - Habitación 401', 'DISPONIBLE', 32, 'HOSPITALIZACION'),
(34, 'C-402', 'Piso 4 - Habitación 401', 'DISPONIBLE', 32, 'HOSPITALIZACION'),
(35, 'C-403', 'Piso 4 - Habitación 401', 'DISPONIBLE', 32, 'HOSPITALIZACION'),
(36, 'C-404', 'Piso 4 - Habitación 402', 'DISPONIBLE', 31, 'HOSPITALIZACION'),
(37, 'C-405', 'Piso 4 - Habitación 402', 'DISPONIBLE', 31, 'HOSPITALIZACION'),
(38, 'C-406', 'Piso 4 - Habitación 402', 'DISPONIBLE', 31, 'HOSPITALIZACION'),
(39, 'C-407', 'Piso 4 - Habitación 403', 'DISPONIBLE', 30, 'HOSPITALIZACION'),
(40, 'C-408', 'Piso 4 - Habitación 403', 'DISPONIBLE', 30, 'HOSPITALIZACION'),
(41, 'C-501', 'Piso 5 - Habitación 501', 'DISPONIBLE', 35, 'HOSPITALIZACION'),
(42, 'C-502', 'Piso 5 - Habitación 501', 'DISPONIBLE', 35, 'HOSPITALIZACION'),
(43, 'C-503', 'Piso 5 - Habitación 501', 'DISPONIBLE', 35, 'HOSPITALIZACION'),
(44, 'C-504', 'Piso 5 - Habitación 502', 'DISPONIBLE', 34, 'HOSPITALIZACION'),
(45, 'C-505', 'Piso 5 - Habitación 502', 'DISPONIBLE', 34, 'HOSPITALIZACION'),
(46, 'C-506', 'Piso 5 - Habitación 502', 'DISPONIBLE', 34, 'HOSPITALIZACION'),
(47, 'C-507', 'Piso 5 - Habitación 503', 'DISPONIBLE', 33, 'HOSPITALIZACION'),
(48, 'C-508', 'Piso 5 - Habitación 503', 'DISPONIBLE', 33, 'HOSPITALIZACION');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cirugias`
--

CREATE TABLE `cirugias` (
  `id_cirugia` int(10) UNSIGNED NOT NULL,
  `id_paciente` int(10) UNSIGNED NOT NULL,
  `procedimiento` varchar(180) NOT NULL,
  `fecha` date DEFAULT NULL,
  `hospital` varchar(150) DEFAULT NULL,
  `resultado` text DEFAULT NULL,
  `observaciones` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `cirugias`
--

INSERT INTO `cirugias` (`id_cirugia`, `id_paciente`, `procedimiento`, `fecha`, `hospital`, `resultado`, `observaciones`) VALUES
(16, 2, 'Apendicectomia', '2015-06-12', 'Hospital General', 'Sin complicaciones registradas.', 'Dato ficticio.'),
(17, 4, 'Extraccion de vesicula biliar', '2017-09-21', 'Hospital Regional', 'Recuperacion satisfactoria.', 'Dato ficticio.'),
(18, 6, 'Cirugia de hernia inguinal', '2012-04-17', 'Hospital General', 'Sin complicaciones registradas.', 'Dato ficticio.'),
(19, 8, 'Extraccion de muela del juicio', '2020-02-08', 'Clinica Dental', 'Procedimiento sin complicaciones.', 'Dato ficticio.'),
(20, 10, 'Cirugia de rodilla', '2016-11-03', 'Hospital Regional', 'Recuperacion favorable.', 'Dato ficticio.'),
(21, 13, 'Extraccion de amigdala', '2010-07-15', 'Hospital General', 'Sin complicaciones registradas.', 'Dato ficticio.');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cita`
--

CREATE TABLE `cita` (
  `id_cita` int(10) UNSIGNED NOT NULL,
  `fecha` date NOT NULL,
  `horario` time NOT NULL,
  `motivo` varchar(255) DEFAULT NULL,
  `estado` enum('PROGRAMADA','CANCELADA','ATENDIDA','NO_ASISTIO') NOT NULL DEFAULT 'PROGRAMADA',
  `id_paciente` int(10) UNSIGNED NOT NULL,
  `id_medico` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `cita`
--

INSERT INTO `cita` (`id_cita`, `fecha`, `horario`, `motivo`, `estado`, `id_paciente`, `id_medico`) VALUES
(1, '2026-11-14', '08:00:00', 'Revision general', 'PROGRAMADA', 1, 1),
(2, '2026-11-14', '09:00:00', 'Consulta infantil', 'PROGRAMADA', 5, 2),
(3, '2026-11-14', '10:00:00', 'Revision cardiaca', 'PROGRAMADA', 2, 3),
(4, '2026-11-14', '11:00:00', 'Dolor articular', 'PROGRAMADA', 4, 4),
(5, '2026-11-15', '08:00:00', 'Revision neurologica', 'PROGRAMADA', 3, 5),
(6, '2026-11-15', '09:00:00', 'Consulta ginecologica', 'PROGRAMADA', 7, 6),
(7, '2026-11-15', '10:00:00', 'Consulta general', 'ATENDIDA', 8, 1),
(8, '2026-11-16', '08:00:00', 'Control pediatrico', 'PROGRAMADA', 9, 2),
(9, '2026-11-16', '09:00:00', 'Revision cardiaca', 'CANCELADA', 10, 3),
(10, '2026-11-16', '10:00:00', 'Consulta general', 'PROGRAMADA', 11, 1),
(11, '2026-11-17', '08:00:00', 'Revision general', 'PROGRAMADA', 12, 1),
(12, '2026-11-17', '09:00:00', 'Control neurologico', 'PROGRAMADA', 13, 5),
(13, '2026-11-17', '10:00:00', 'Consulta cardiologica', 'PROGRAMADA', 14, 8),
(14, '2026-11-18', '08:00:00', 'Revision traumatologica', 'PROGRAMADA', 15, 4),
(15, '2026-11-18', '09:00:00', 'Consulta general', 'NO_ASISTIO', 6, 1),
(16, '2026-11-19', '08:00:00', 'Consulta pediatrica', 'PROGRAMADA', 5, 2),
(17, '2026-11-19', '09:00:00', 'Revision general', 'PROGRAMADA', 1, 1),
(18, '2026-11-20', '08:00:00', 'Control cardiologico', 'PROGRAMADA', 2, 3),
(19, '2026-11-20', '09:00:00', 'Consulta general', 'PROGRAMADA', 3, 1),
(20, '2026-11-21', '10:00:00', 'Consulta neurologica', 'PROGRAMADA', 4, 5);

--
-- Disparadores `cita`
--
DELIMITER $$
CREATE TRIGGER `trg_validar_cita_insert` BEFORE INSERT ON `cita` FOR EACH ROW BEGIN
    IF NEW.estado = 'PROGRAMADA'
       AND EXISTS (
           SELECT 1
           FROM CITA
           WHERE id_medico = NEW.id_medico
             AND fecha = NEW.fecha
             AND horario = NEW.horario
             AND estado = 'PROGRAMADA'
       )
    THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'El medico ya tiene una cita programada en ese horario';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_validar_cita_update` BEFORE UPDATE ON `cita` FOR EACH ROW BEGIN
    IF NEW.estado = 'PROGRAMADA'
       AND EXISTS (
           SELECT 1
           FROM CITA
           WHERE id_medico = NEW.id_medico
             AND fecha = NEW.fecha
             AND horario = NEW.horario
             AND estado = 'PROGRAMADA'
             AND id_cita <> OLD.id_cita
       )
    THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Conflicto de horario para el medico';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `contactos_emergencia`
--

CREATE TABLE `contactos_emergencia` (
  `id_contacto` int(10) UNSIGNED NOT NULL,
  `id_paciente` int(10) UNSIGNED NOT NULL,
  `nombre_completo` varchar(150) NOT NULL,
  `parentesco` varchar(60) NOT NULL,
  `telefono` varchar(20) NOT NULL,
  `direccion` varchar(180) DEFAULT NULL,
  `es_contacto_principal` tinyint(1) NOT NULL DEFAULT 1,
  `observaciones` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `contactos_emergencia`
--

INSERT INTO `contactos_emergencia` (`id_contacto`, `id_paciente`, `nombre_completo`, `parentesco`, `telefono`, `direccion`, `es_contacto_principal`, `observaciones`) VALUES
(16, 1, 'Laura Lopez', 'Madre', '5511110001', 'Xochimilco, CDMX', 1, 'Contacto ficticio.'),
(17, 2, 'Carlos Perez', 'Hermano', '5511110002', 'Coyoacan, CDMX', 1, 'Contacto ficticio.'),
(18, 3, 'Elena Garcia', 'Madre', '5511110003', 'Tlalpan, CDMX', 1, 'Contacto ficticio.'),
(19, 4, 'Marta Hernandez', 'Esposa', '5511110004', 'Iztapalapa, CDMX', 1, 'Contacto ficticio.'),
(20, 5, 'Roberto Martinez', 'Padre', '5511110005', 'Milpa Alta, CDMX', 1, 'Contacto ficticio.'),
(21, 6, 'Rosa Sanchez', 'Esposa', '5511110006', 'Tlahuac, CDMX', 1, 'Contacto ficticio.'),
(22, 7, 'Patricia Ramirez', 'Madre', '5511110007', 'Xochimilco, CDMX', 1, 'Contacto ficticio.'),
(23, 8, 'Fernando Torres', 'Hermano', '5511110008', 'Coyoacan, CDMX', 1, 'Contacto ficticio.'),
(24, 9, 'Claudia Flores', 'Madre', '5511110009', 'Tlalpan, CDMX', 1, 'Contacto ficticio.'),
(25, 10, 'Jose Morales', 'Hijo', '5511110010', 'Iztapalapa, CDMX', 1, 'Contacto ficticio.'),
(26, 11, 'Gabriel Cruz', 'Esposo', '5511110011', 'Xochimilco, CDMX', 1, 'Contacto ficticio.'),
(27, 12, 'Andrea Castro', 'Hermana', '5511110012', 'Tlahuac, CDMX', 1, 'Contacto ficticio.'),
(28, 13, 'Luis Vargas', 'Padre', '5511110013', 'Coyoacan, CDMX', 1, 'Contacto ficticio.'),
(29, 14, 'Mariana Rojas', 'Madre', '5511110014', 'Tlalpan, CDMX', 1, 'Contacto ficticio.'),
(30, 15, 'Jorge Jimenez', 'Hermano', '5511110015', 'Milpa Alta, CDMX', 1, 'Contacto ficticio.');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `enfermedades`
--

CREATE TABLE `enfermedades` (
  `id_enfermedad` int(10) UNSIGNED NOT NULL,
  `id_paciente` int(10) UNSIGNED NOT NULL,
  `nombre_enfermedad` varchar(150) NOT NULL,
  `tipo` varchar(80) DEFAULT NULL,
  `fecha_diagnostico` date DEFAULT NULL,
  `estado` enum('ACTIVA','CONTROLADA','RESUELTA','EN_SEGUIMIENTO','NO_DOCUMENTADO') NOT NULL DEFAULT 'EN_SEGUIMIENTO',
  `tratamiento` text DEFAULT NULL,
  `observaciones` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `enfermedades`
--

INSERT INTO `enfermedades` (`id_enfermedad`, `id_paciente`, `nombre_enfermedad`, `tipo`, `fecha_diagnostico`, `estado`, `tratamiento`, `observaciones`) VALUES
(16, 1, 'Rinitis alergica', 'Alergica', '2023-04-12', 'CONTROLADA', 'Control ambiental y seguimiento medico.', 'Registro ficticio.'),
(17, 2, 'Gastritis', 'Digestiva', '2022-08-20', 'CONTROLADA', 'Seguimiento medico y alimentacion adecuada.', 'Registro ficticio.'),
(18, 3, 'Asma', 'Respiratoria', '2021-06-15', 'EN_SEGUIMIENTO', 'Seguimiento medico periodico.', 'Registro ficticio.'),
(19, 4, 'Hipertension arterial', 'Cardiovascular', '2020-02-10', 'ACTIVA', 'Control medico periodico.', 'Registro ficticio.'),
(20, 5, 'Rinitis alergica', 'Alergica', '2022-03-18', 'CONTROLADA', 'Seguimiento medico.', 'Registro ficticio.'),
(21, 6, 'Diabetes tipo 2', 'Metabolica', '2018-11-05', 'ACTIVA', 'Seguimiento medico y control metabolico.', 'Registro ficticio.'),
(22, 7, 'Miopia', 'Oftalmologica', '2024-01-22', 'CONTROLADA', 'Revision oftalmologica.', 'Registro ficticio.'),
(23, 8, 'Gastritis', 'Digestiva', '2023-09-11', 'RESUELTA', 'Antecedente de seguimiento medico.', 'Registro ficticio.'),
(24, 9, 'Asma', 'Respiratoria', '2022-05-17', 'EN_SEGUIMIENTO', 'Seguimiento medico periodico.', 'Registro ficticio.'),
(25, 10, 'Hipertension arterial', 'Cardiovascular', '2019-07-23', 'ACTIVA', 'Control medico periodico.', 'Registro ficticio.'),
(26, 11, 'Anemia', 'Hematologica', '2024-02-14', 'CONTROLADA', 'Seguimiento medico.', 'Registro ficticio.'),
(27, 12, 'Colesterol elevado', 'Metabolica', '2023-10-09', 'EN_SEGUIMIENTO', 'Seguimiento de niveles de colesterol.', 'Registro ficticio.'),
(28, 13, 'Rinitis alergica', 'Alergica', '2022-12-01', 'CONTROLADA', 'Control ambiental.', 'Registro ficticio.'),
(29, 14, 'Dermatitis', 'Dermatologica', '2024-03-07', 'RESUELTA', 'Antecedente de seguimiento medico.', 'Registro ficticio.'),
(30, 15, 'Hipertension arterial', 'Cardiovascular', '2021-05-19', 'EN_SEGUIMIENTO', 'Seguimiento medico periodico.', 'Registro ficticio.');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `espacio_clinico`
--

CREATE TABLE `espacio_clinico` (
  `id_espacio` int(10) UNSIGNED NOT NULL,
  `id_habitacion` int(10) UNSIGNED NOT NULL,
  `codigo` varchar(30) NOT NULL,
  `tipo` enum('QUIROFANO','SALA_PARTO') NOT NULL,
  `estado` enum('DISPONIBLE','EN_USO','MANTENIMIENTO') NOT NULL DEFAULT 'DISPONIBLE',
  `observaciones` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `espacio_clinico`
--

INSERT INTO `espacio_clinico` (`id_espacio`, `id_habitacion`, `codigo`, `tipo`, `estado`, `observaciones`) VALUES
(1, 11, 'QX-01', 'QUIROFANO', 'DISPONIBLE', NULL),
(2, 12, 'QX-02', 'QUIROFANO', 'DISPONIBLE', NULL),
(3, 13, 'QX-03', 'QUIROFANO', 'DISPONIBLE', NULL),
(4, 14, 'QX-04', 'QUIROFANO', 'DISPONIBLE', NULL),
(5, 15, 'QX-05', 'QUIROFANO', 'DISPONIBLE', NULL),
(6, 16, 'QX-06', 'QUIROFANO', 'DISPONIBLE', NULL),
(8, 18, 'PARTO-01', 'SALA_PARTO', 'DISPONIBLE', NULL),
(9, 19, 'PARTO-02', 'SALA_PARTO', 'DISPONIBLE', NULL),
(10, 20, 'PARTO-03', 'SALA_PARTO', 'DISPONIBLE', NULL),
(11, 21, 'PARTO-04', 'SALA_PARTO', 'DISPONIBLE', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `especialidad`
--

CREATE TABLE `especialidad` (
  `id_especialidad` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `especialidad`
--

INSERT INTO `especialidad` (`id_especialidad`, `nombre`, `descripcion`) VALUES
(1, 'Medicina General', 'Atencion medica general'),
(2, 'Pediatria', 'Atencion medica infantil'),
(3, 'Cardiologia', 'Especialidad del corazon'),
(4, 'Traumatologia', 'Atencion del sistema musculoesqueletico'),
(5, 'Neurologia', 'Atencion del sistema nervioso'),
(6, 'Ginecologia', 'Salud reproductiva femenina');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `expediente_clinico`
--

CREATE TABLE `expediente_clinico` (
  `id_expediente` int(10) UNSIGNED NOT NULL,
  `id_paciente` int(10) UNSIGNED NOT NULL,
  `tipo_sangre` enum('A+','A-','B+','B-','AB+','AB-','O+','O-','NO_DOCUMENTADO') NOT NULL DEFAULT 'NO_DOCUMENTADO',
  `advertencias_medicas` text DEFAULT NULL,
  `observaciones_generales` text DEFAULT NULL,
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `expediente_clinico`
--

INSERT INTO `expediente_clinico` (`id_expediente`, `id_paciente`, `tipo_sangre`, `advertencias_medicas`, `observaciones_generales`, `fecha_actualizacion`) VALUES
(16, 1, 'O+', 'Alergia a la penicilina.', 'Expediente ficticio para demostracion.', '2026-11-30 05:03:50'),
(17, 2, 'A+', 'Sin advertencias adicionales registradas.', 'Paciente con seguimiento preventivo.', '2026-11-30 05:03:50'),
(18, 3, 'B+', 'Alergia alimentaria registrada.', 'Se recomienda consultar las alergias registradas.', '2026-11-30 05:03:50'),
(19, 4, 'O-', 'Antecedente de hipertension.', 'Requiere seguimiento periodico.', '2026-11-30 05:03:50'),
(20, 5, 'A-', 'Alergia ambiental registrada.', 'Paciente menor de edad; contacto familiar disponible.', '2026-11-30 05:03:50'),
(21, 6, 'AB+', 'Antecedente de diabetes tipo 2.', 'Requiere seguimiento de enfermedad cronica.', '2026-11-30 05:03:50'),
(22, 7, 'O+', 'Sin advertencias adicionales registradas.', 'Expediente ficticio para demostracion.', '2026-11-30 05:03:50'),
(23, 8, 'B-', 'Alergia a medicamento registrada.', 'Consultar alergias antes de registrar tratamientos.', '2026-11-30 05:03:50'),
(24, 9, 'A+', 'Alergia alimentaria registrada.', 'Paciente menor de edad; contacto familiar disponible.', '2026-11-30 05:03:50'),
(25, 10, 'O+', 'Antecedente de hipertension.', 'Requiere seguimiento preventivo.', '2026-11-30 05:03:50'),
(26, 11, 'AB-', 'Sin advertencias adicionales registradas.', 'Expediente ficticio para demostracion.', '2026-11-30 05:03:50'),
(27, 12, 'B+', 'Sin advertencias adicionales registradas.', 'Paciente con antecedentes familiares registrados.', '2026-11-30 05:03:50'),
(28, 13, 'A+', 'Alergia ambiental registrada.', 'Expediente ficticio para demostracion.', '2026-11-30 05:03:50'),
(29, 14, 'O-', 'Sin advertencias adicionales registradas.', 'Paciente joven con seguimiento general.', '2026-11-30 05:03:50'),
(30, 15, 'NO_DOCUMENTADO', 'Tipo de sangre pendiente de confirmar.', 'Dato pendiente de documentacion', '2026-11-30 05:03:50');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `hospital_area`
--

CREATE TABLE `hospital_area` (
  `id_area` int(10) UNSIGNED NOT NULL,
  `id_piso` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `tipo` enum('URGENCIAS','TRIAJE','LABORATORIO','DIAGNOSTICO','QUIROFANOS','RECUPERACION','UCI','ORTOPEDIA','REHABILITACION','MATERNIDAD','NEONATOLOGIA','HOSPITALIZACION','OTRA') NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `estado` enum('ACTIVA','INACTIVA') DEFAULT 'ACTIVA'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `hospital_area`
--

INSERT INTO `hospital_area` (`id_area`, `id_piso`, `nombre`, `tipo`, `descripcion`, `estado`) VALUES
(1, 1, 'Diagnóstico', 'DIAGNOSTICO', 'Estudios y diagnóstico', 'ACTIVA'),
(2, 1, 'Laboratorio', 'LABORATORIO', 'Análisis clínicos', 'ACTIVA'),
(3, 1, 'Triaje', 'TRIAJE', 'Clasificación de prioridad', 'ACTIVA'),
(4, 1, 'Urgencias', 'URGENCIAS', 'Atención inmediata', 'ACTIVA'),
(5, 2, 'Recuperación', 'RECUPERACION', 'Recuperación postoperatoria', 'ACTIVA'),
(6, 2, 'Quirófanos', 'QUIROFANOS', 'Cirugía', 'ACTIVA'),
(7, 3, 'Cuidados intensivos', 'UCI', 'Atención crítica', 'ACTIVA'),
(8, 4, 'Rehabilitación', 'REHABILITACION', 'Terapia y recuperación', 'ACTIVA'),
(9, 4, 'Ortopedia', 'ORTOPEDIA', 'Atención ortopédica', 'ACTIVA'),
(10, 5, 'Neonatología', 'NEONATOLOGIA', 'Atención neonatal', 'ACTIVA'),
(11, 5, 'Maternidad', 'MATERNIDAD', 'Atención materna', 'ACTIVA'),
(12, 6, 'Hospitalización general', 'HOSPITALIZACION', 'Habitaciones generales', 'ACTIVA'),
(16, 1, 'Hospitalización - Piso 1', 'HOSPITALIZACION', 'Habitaciones de hospitalización', 'ACTIVA'),
(17, 2, 'Hospitalización - Piso 2', 'HOSPITALIZACION', 'Habitaciones de hospitalización', 'ACTIVA'),
(18, 3, 'Hospitalización - Piso 3', 'HOSPITALIZACION', 'Habitaciones de hospitalización', 'ACTIVA'),
(19, 4, 'Hospitalización - Piso 4', 'HOSPITALIZACION', 'Hospitalización de ortopedia y traumatología', 'ACTIVA'),
(20, 5, 'Hospitalización - Piso 5', 'HOSPITALIZACION', 'Hospitalización materna', 'ACTIVA');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `hospital_edificio`
--

CREATE TABLE `hospital_edificio` (
  `id_edificio` int(10) UNSIGNED NOT NULL,
  `codigo` varchar(20) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `estado` enum('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `hospital_edificio`
--

INSERT INTO `hospital_edificio` (`id_edificio`, `codigo`, `nombre`, `descripcion`, `estado`) VALUES
(1, 'EDIFICIO_A', 'Edificio A - Torre Médica', 'Consultas, especialidades, hospitalización y servicios clínicos', 'ACTIVO'),
(2, 'EDIFICIO_B', 'Edificio B - Torre Quirúrgica y Diagnóstica', 'Cirugía, diagnóstico, maternidad, investigación y hospitalización', 'ACTIVO');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `hospital_elemento`
--

CREATE TABLE `hospital_elemento` (
  `id_elemento` int(10) UNSIGNED NOT NULL,
  `id_nivel` int(10) UNSIGNED NOT NULL,
  `codigo` varchar(50) NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `tipo` varchar(50) NOT NULL,
  `ubicacion` varchar(150) DEFAULT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `coordenada_x` decimal(10,2) NOT NULL DEFAULT 0.00,
  `coordenada_y` decimal(10,2) NOT NULL DEFAULT 0.00,
  `coordenada_z` decimal(10,2) NOT NULL DEFAULT 0.00,
  `color` varchar(20) DEFAULT NULL,
  `estado` enum('ACTIVO','INACTIVO','MANTENIMIENTO') NOT NULL DEFAULT 'ACTIVO'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `hospital_elemento`
--

INSERT INTO `hospital_elemento` (`id_elemento`, `id_nivel`, `codigo`, `nombre`, `tipo`, `ubicacion`, `descripcion`, `coordenada_x`, `coordenada_y`, `coordenada_z`, `color`, `estado`) VALUES
(1, 1, 'ELEVADOR_01', 'Elevador principal 1', 'ELEVADOR', 'Núcleo central izquierdo', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(2, 1, 'ELEVADOR_02', 'Elevador principal 2', 'ELEVADOR', 'Núcleo central derecho', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(3, 1, 'ESCALERA_01', 'Escalera de emergencia 1', 'ESCALERA', 'Extremo izquierdo', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(4, 1, 'ESCALERA_02', 'Escalera de emergencia 2', 'ESCALERA', 'Extremo derecho', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(5, 1, 'PASILLO_PRINCIPAL', 'Pasillo principal', 'PASILLO', 'Zona central', 'Conecta las habitaciones y departamentos', 0.00, 0.00, 0.00, '#C6B6DD', 'ACTIVO'),
(6, 1, 'SANITARIO_01', 'Sanitarios 1', 'SANITARIO', 'Zona de servicios izquierda', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(7, 1, 'SANITARIO_02', 'Sanitarios 2', 'SANITARIO', 'Zona de servicios derecha', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(8, 3, 'ELEVADOR_01', 'Elevador principal 1', 'ELEVADOR', 'Núcleo central izquierdo', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(9, 3, 'ELEVADOR_02', 'Elevador principal 2', 'ELEVADOR', 'Núcleo central derecho', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(10, 3, 'ESCALERA_01', 'Escalera de emergencia 1', 'ESCALERA', 'Extremo izquierdo', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(11, 3, 'ESCALERA_02', 'Escalera de emergencia 2', 'ESCALERA', 'Extremo derecho', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(12, 3, 'PASILLO_PRINCIPAL', 'Pasillo principal', 'PASILLO', 'Zona central', 'Conecta las habitaciones y departamentos', 0.00, 0.00, 0.00, '#C6B6DD', 'ACTIVO'),
(13, 3, 'SANITARIO_01', 'Sanitarios 1', 'SANITARIO', 'Zona de servicios izquierda', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(14, 3, 'SANITARIO_02', 'Sanitarios 2', 'SANITARIO', 'Zona de servicios derecha', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(15, 5, 'ELEVADOR_01', 'Elevador principal 1', 'ELEVADOR', 'Núcleo central izquierdo', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(16, 5, 'ELEVADOR_02', 'Elevador principal 2', 'ELEVADOR', 'Núcleo central derecho', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(17, 5, 'ESCALERA_01', 'Escalera de emergencia 1', 'ESCALERA', 'Extremo izquierdo', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(18, 5, 'ESCALERA_02', 'Escalera de emergencia 2', 'ESCALERA', 'Extremo derecho', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(19, 5, 'PASILLO_PRINCIPAL', 'Pasillo principal', 'PASILLO', 'Zona central', 'Conecta las habitaciones y departamentos', 0.00, 0.00, 0.00, '#C6B6DD', 'ACTIVO'),
(20, 5, 'SANITARIO_01', 'Sanitarios 1', 'SANITARIO', 'Zona de servicios izquierda', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(21, 5, 'SANITARIO_02', 'Sanitarios 2', 'SANITARIO', 'Zona de servicios derecha', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(22, 7, 'ELEVADOR_01', 'Elevador principal 1', 'ELEVADOR', 'Núcleo central izquierdo', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(23, 7, 'ELEVADOR_02', 'Elevador principal 2', 'ELEVADOR', 'Núcleo central derecho', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(24, 7, 'ESCALERA_01', 'Escalera de emergencia 1', 'ESCALERA', 'Extremo izquierdo', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(25, 7, 'ESCALERA_02', 'Escalera de emergencia 2', 'ESCALERA', 'Extremo derecho', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(26, 7, 'PASILLO_PRINCIPAL', 'Pasillo principal', 'PASILLO', 'Zona central', 'Conecta las habitaciones y departamentos', 0.00, 0.00, 0.00, '#C6B6DD', 'ACTIVO'),
(27, 7, 'SANITARIO_01', 'Sanitarios 1', 'SANITARIO', 'Zona de servicios izquierda', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(28, 7, 'SANITARIO_02', 'Sanitarios 2', 'SANITARIO', 'Zona de servicios derecha', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(29, 9, 'ELEVADOR_01', 'Elevador principal 1', 'ELEVADOR', 'Núcleo central izquierdo', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(30, 9, 'ELEVADOR_02', 'Elevador principal 2', 'ELEVADOR', 'Núcleo central derecho', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(31, 9, 'ESCALERA_01', 'Escalera de emergencia 1', 'ESCALERA', 'Extremo izquierdo', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(32, 9, 'ESCALERA_02', 'Escalera de emergencia 2', 'ESCALERA', 'Extremo derecho', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(33, 9, 'PASILLO_PRINCIPAL', 'Pasillo principal', 'PASILLO', 'Zona central', 'Conecta las habitaciones y departamentos', 0.00, 0.00, 0.00, '#C6B6DD', 'ACTIVO'),
(34, 9, 'SANITARIO_01', 'Sanitarios 1', 'SANITARIO', 'Zona de servicios izquierda', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(35, 9, 'SANITARIO_02', 'Sanitarios 2', 'SANITARIO', 'Zona de servicios derecha', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(36, 11, 'ELEVADOR_01', 'Elevador principal 1', 'ELEVADOR', 'Núcleo central izquierdo', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(37, 11, 'ELEVADOR_02', 'Elevador principal 2', 'ELEVADOR', 'Núcleo central derecho', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(38, 11, 'ESCALERA_01', 'Escalera de emergencia 1', 'ESCALERA', 'Extremo izquierdo', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(39, 11, 'ESCALERA_02', 'Escalera de emergencia 2', 'ESCALERA', 'Extremo derecho', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(40, 11, 'PASILLO_PRINCIPAL', 'Pasillo principal', 'PASILLO', 'Zona central', 'Conecta las habitaciones y departamentos', 0.00, 0.00, 0.00, '#C6B6DD', 'ACTIVO'),
(41, 11, 'SANITARIO_01', 'Sanitarios 1', 'SANITARIO', 'Zona de servicios izquierda', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(42, 11, 'SANITARIO_02', 'Sanitarios 2', 'SANITARIO', 'Zona de servicios derecha', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(43, 13, 'ELEVADOR_01', 'Elevador principal 1', 'ELEVADOR', 'Núcleo central izquierdo', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(44, 13, 'ELEVADOR_02', 'Elevador principal 2', 'ELEVADOR', 'Núcleo central derecho', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(45, 13, 'ESCALERA_01', 'Escalera de emergencia 1', 'ESCALERA', 'Extremo izquierdo', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(46, 13, 'ESCALERA_02', 'Escalera de emergencia 2', 'ESCALERA', 'Extremo derecho', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(47, 13, 'PASILLO_PRINCIPAL', 'Pasillo principal', 'PASILLO', 'Zona central', 'Conecta las habitaciones y departamentos', 0.00, 0.00, 0.00, '#C6B6DD', 'ACTIVO'),
(48, 13, 'SANITARIO_01', 'Sanitarios 1', 'SANITARIO', 'Zona de servicios izquierda', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(49, 13, 'SANITARIO_02', 'Sanitarios 2', 'SANITARIO', 'Zona de servicios derecha', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(50, 15, 'ELEVADOR_01', 'Elevador principal 1', 'ELEVADOR', 'Núcleo central izquierdo', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(51, 15, 'ELEVADOR_02', 'Elevador principal 2', 'ELEVADOR', 'Núcleo central derecho', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(52, 15, 'ESCALERA_01', 'Escalera de emergencia 1', 'ESCALERA', 'Extremo izquierdo', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(53, 15, 'ESCALERA_02', 'Escalera de emergencia 2', 'ESCALERA', 'Extremo derecho', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(54, 15, 'PASILLO_PRINCIPAL', 'Pasillo principal', 'PASILLO', 'Zona central', 'Conecta las habitaciones y departamentos', 0.00, 0.00, 0.00, '#C6B6DD', 'ACTIVO'),
(55, 15, 'SANITARIO_01', 'Sanitarios 1', 'SANITARIO', 'Zona de servicios izquierda', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(56, 15, 'SANITARIO_02', 'Sanitarios 2', 'SANITARIO', 'Zona de servicios derecha', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(57, 17, 'ELEVADOR_01', 'Elevador principal 1', 'ELEVADOR', 'Núcleo central izquierdo', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(58, 17, 'ELEVADOR_02', 'Elevador principal 2', 'ELEVADOR', 'Núcleo central derecho', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(59, 17, 'ESCALERA_01', 'Escalera de emergencia 1', 'ESCALERA', 'Extremo izquierdo', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(60, 17, 'ESCALERA_02', 'Escalera de emergencia 2', 'ESCALERA', 'Extremo derecho', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(61, 17, 'PASILLO_PRINCIPAL', 'Pasillo principal', 'PASILLO', 'Zona central', 'Conecta las habitaciones y departamentos', 0.00, 0.00, 0.00, '#C6B6DD', 'ACTIVO'),
(62, 17, 'SANITARIO_01', 'Sanitarios 1', 'SANITARIO', 'Zona de servicios izquierda', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(63, 17, 'SANITARIO_02', 'Sanitarios 2', 'SANITARIO', 'Zona de servicios derecha', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(64, 19, 'ELEVADOR_01', 'Elevador principal 1', 'ELEVADOR', 'Núcleo central izquierdo', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(65, 19, 'ELEVADOR_02', 'Elevador principal 2', 'ELEVADOR', 'Núcleo central derecho', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(66, 19, 'ESCALERA_01', 'Escalera de emergencia 1', 'ESCALERA', 'Extremo izquierdo', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(67, 19, 'ESCALERA_02', 'Escalera de emergencia 2', 'ESCALERA', 'Extremo derecho', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(68, 19, 'PASILLO_PRINCIPAL', 'Pasillo principal', 'PASILLO', 'Zona central', 'Conecta las habitaciones y departamentos', 0.00, 0.00, 0.00, '#C6B6DD', 'ACTIVO'),
(69, 19, 'SANITARIO_01', 'Sanitarios 1', 'SANITARIO', 'Zona de servicios izquierda', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(70, 19, 'SANITARIO_02', 'Sanitarios 2', 'SANITARIO', 'Zona de servicios derecha', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(71, 21, 'ELEVADOR_01', 'Elevador principal 1', 'ELEVADOR', 'Núcleo central izquierdo', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(72, 21, 'ELEVADOR_02', 'Elevador principal 2', 'ELEVADOR', 'Núcleo central derecho', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(73, 21, 'ESCALERA_01', 'Escalera de emergencia 1', 'ESCALERA', 'Extremo izquierdo', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(74, 21, 'ESCALERA_02', 'Escalera de emergencia 2', 'ESCALERA', 'Extremo derecho', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(75, 21, 'PASILLO_PRINCIPAL', 'Pasillo principal', 'PASILLO', 'Zona central', 'Conecta las habitaciones y departamentos', 0.00, 0.00, 0.00, '#C6B6DD', 'ACTIVO'),
(76, 21, 'SANITARIO_01', 'Sanitarios 1', 'SANITARIO', 'Zona de servicios izquierda', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(77, 21, 'SANITARIO_02', 'Sanitarios 2', 'SANITARIO', 'Zona de servicios derecha', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(78, 2, 'ELEVADOR_01', 'Elevador principal 1', 'ELEVADOR', 'Núcleo central izquierdo', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(79, 2, 'ELEVADOR_02', 'Elevador principal 2', 'ELEVADOR', 'Núcleo central derecho', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(80, 2, 'ESCALERA_01', 'Escalera de emergencia 1', 'ESCALERA', 'Extremo izquierdo', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(81, 2, 'ESCALERA_02', 'Escalera de emergencia 2', 'ESCALERA', 'Extremo derecho', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(82, 2, 'PASILLO_PRINCIPAL', 'Pasillo principal', 'PASILLO', 'Zona central', 'Conecta las habitaciones y departamentos', 0.00, 0.00, 0.00, '#C6B6DD', 'ACTIVO'),
(83, 2, 'SANITARIO_01', 'Sanitarios 1', 'SANITARIO', 'Zona de servicios izquierda', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(84, 2, 'SANITARIO_02', 'Sanitarios 2', 'SANITARIO', 'Zona de servicios derecha', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(85, 4, 'ELEVADOR_01', 'Elevador principal 1', 'ELEVADOR', 'Núcleo central izquierdo', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(86, 4, 'ELEVADOR_02', 'Elevador principal 2', 'ELEVADOR', 'Núcleo central derecho', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(87, 4, 'ESCALERA_01', 'Escalera de emergencia 1', 'ESCALERA', 'Extremo izquierdo', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(88, 4, 'ESCALERA_02', 'Escalera de emergencia 2', 'ESCALERA', 'Extremo derecho', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(89, 4, 'PASILLO_PRINCIPAL', 'Pasillo principal', 'PASILLO', 'Zona central', 'Conecta las habitaciones y departamentos', 0.00, 0.00, 0.00, '#C6B6DD', 'ACTIVO'),
(90, 4, 'SANITARIO_01', 'Sanitarios 1', 'SANITARIO', 'Zona de servicios izquierda', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(91, 4, 'SANITARIO_02', 'Sanitarios 2', 'SANITARIO', 'Zona de servicios derecha', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(92, 6, 'ELEVADOR_01', 'Elevador principal 1', 'ELEVADOR', 'Núcleo central izquierdo', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(93, 6, 'ELEVADOR_02', 'Elevador principal 2', 'ELEVADOR', 'Núcleo central derecho', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(94, 6, 'ESCALERA_01', 'Escalera de emergencia 1', 'ESCALERA', 'Extremo izquierdo', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(95, 6, 'ESCALERA_02', 'Escalera de emergencia 2', 'ESCALERA', 'Extremo derecho', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(96, 6, 'PASILLO_PRINCIPAL', 'Pasillo principal', 'PASILLO', 'Zona central', 'Conecta las habitaciones y departamentos', 0.00, 0.00, 0.00, '#C6B6DD', 'ACTIVO'),
(97, 6, 'SANITARIO_01', 'Sanitarios 1', 'SANITARIO', 'Zona de servicios izquierda', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(98, 6, 'SANITARIO_02', 'Sanitarios 2', 'SANITARIO', 'Zona de servicios derecha', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(99, 8, 'ELEVADOR_01', 'Elevador principal 1', 'ELEVADOR', 'Núcleo central izquierdo', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(100, 8, 'ELEVADOR_02', 'Elevador principal 2', 'ELEVADOR', 'Núcleo central derecho', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(101, 8, 'ESCALERA_01', 'Escalera de emergencia 1', 'ESCALERA', 'Extremo izquierdo', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(102, 8, 'ESCALERA_02', 'Escalera de emergencia 2', 'ESCALERA', 'Extremo derecho', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(103, 8, 'PASILLO_PRINCIPAL', 'Pasillo principal', 'PASILLO', 'Zona central', 'Conecta las habitaciones y departamentos', 0.00, 0.00, 0.00, '#C6B6DD', 'ACTIVO'),
(104, 8, 'SANITARIO_01', 'Sanitarios 1', 'SANITARIO', 'Zona de servicios izquierda', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(105, 8, 'SANITARIO_02', 'Sanitarios 2', 'SANITARIO', 'Zona de servicios derecha', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(106, 10, 'ELEVADOR_01', 'Elevador principal 1', 'ELEVADOR', 'Núcleo central izquierdo', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(107, 10, 'ELEVADOR_02', 'Elevador principal 2', 'ELEVADOR', 'Núcleo central derecho', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(108, 10, 'ESCALERA_01', 'Escalera de emergencia 1', 'ESCALERA', 'Extremo izquierdo', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(109, 10, 'ESCALERA_02', 'Escalera de emergencia 2', 'ESCALERA', 'Extremo derecho', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(110, 10, 'PASILLO_PRINCIPAL', 'Pasillo principal', 'PASILLO', 'Zona central', 'Conecta las habitaciones y departamentos', 0.00, 0.00, 0.00, '#C6B6DD', 'ACTIVO'),
(111, 10, 'SANITARIO_01', 'Sanitarios 1', 'SANITARIO', 'Zona de servicios izquierda', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(112, 10, 'SANITARIO_02', 'Sanitarios 2', 'SANITARIO', 'Zona de servicios derecha', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(113, 12, 'ELEVADOR_01', 'Elevador principal 1', 'ELEVADOR', 'Núcleo central izquierdo', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(114, 12, 'ELEVADOR_02', 'Elevador principal 2', 'ELEVADOR', 'Núcleo central derecho', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(115, 12, 'ESCALERA_01', 'Escalera de emergencia 1', 'ESCALERA', 'Extremo izquierdo', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(116, 12, 'ESCALERA_02', 'Escalera de emergencia 2', 'ESCALERA', 'Extremo derecho', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(117, 12, 'PASILLO_PRINCIPAL', 'Pasillo principal', 'PASILLO', 'Zona central', 'Conecta las habitaciones y departamentos', 0.00, 0.00, 0.00, '#C6B6DD', 'ACTIVO'),
(118, 12, 'SANITARIO_01', 'Sanitarios 1', 'SANITARIO', 'Zona de servicios izquierda', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(119, 12, 'SANITARIO_02', 'Sanitarios 2', 'SANITARIO', 'Zona de servicios derecha', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(120, 14, 'ELEVADOR_01', 'Elevador principal 1', 'ELEVADOR', 'Núcleo central izquierdo', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(121, 14, 'ELEVADOR_02', 'Elevador principal 2', 'ELEVADOR', 'Núcleo central derecho', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(122, 14, 'ESCALERA_01', 'Escalera de emergencia 1', 'ESCALERA', 'Extremo izquierdo', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(123, 14, 'ESCALERA_02', 'Escalera de emergencia 2', 'ESCALERA', 'Extremo derecho', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(124, 14, 'PASILLO_PRINCIPAL', 'Pasillo principal', 'PASILLO', 'Zona central', 'Conecta las habitaciones y departamentos', 0.00, 0.00, 0.00, '#C6B6DD', 'ACTIVO'),
(125, 14, 'SANITARIO_01', 'Sanitarios 1', 'SANITARIO', 'Zona de servicios izquierda', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(126, 14, 'SANITARIO_02', 'Sanitarios 2', 'SANITARIO', 'Zona de servicios derecha', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(127, 16, 'ELEVADOR_01', 'Elevador principal 1', 'ELEVADOR', 'Núcleo central izquierdo', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(128, 16, 'ELEVADOR_02', 'Elevador principal 2', 'ELEVADOR', 'Núcleo central derecho', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(129, 16, 'ESCALERA_01', 'Escalera de emergencia 1', 'ESCALERA', 'Extremo izquierdo', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(130, 16, 'ESCALERA_02', 'Escalera de emergencia 2', 'ESCALERA', 'Extremo derecho', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(131, 16, 'PASILLO_PRINCIPAL', 'Pasillo principal', 'PASILLO', 'Zona central', 'Conecta las habitaciones y departamentos', 0.00, 0.00, 0.00, '#C6B6DD', 'ACTIVO'),
(132, 16, 'SANITARIO_01', 'Sanitarios 1', 'SANITARIO', 'Zona de servicios izquierda', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(133, 16, 'SANITARIO_02', 'Sanitarios 2', 'SANITARIO', 'Zona de servicios derecha', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(134, 18, 'ELEVADOR_01', 'Elevador principal 1', 'ELEVADOR', 'Núcleo central izquierdo', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(135, 18, 'ELEVADOR_02', 'Elevador principal 2', 'ELEVADOR', 'Núcleo central derecho', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(136, 18, 'ESCALERA_01', 'Escalera de emergencia 1', 'ESCALERA', 'Extremo izquierdo', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(137, 18, 'ESCALERA_02', 'Escalera de emergencia 2', 'ESCALERA', 'Extremo derecho', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(138, 18, 'PASILLO_PRINCIPAL', 'Pasillo principal', 'PASILLO', 'Zona central', 'Conecta las habitaciones y departamentos', 0.00, 0.00, 0.00, '#C6B6DD', 'ACTIVO'),
(139, 18, 'SANITARIO_01', 'Sanitarios 1', 'SANITARIO', 'Zona de servicios izquierda', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(140, 18, 'SANITARIO_02', 'Sanitarios 2', 'SANITARIO', 'Zona de servicios derecha', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(141, 20, 'ELEVADOR_01', 'Elevador principal 1', 'ELEVADOR', 'Núcleo central izquierdo', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(142, 20, 'ELEVADOR_02', 'Elevador principal 2', 'ELEVADOR', 'Núcleo central derecho', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(143, 20, 'ESCALERA_01', 'Escalera de emergencia 1', 'ESCALERA', 'Extremo izquierdo', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(144, 20, 'ESCALERA_02', 'Escalera de emergencia 2', 'ESCALERA', 'Extremo derecho', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(145, 20, 'PASILLO_PRINCIPAL', 'Pasillo principal', 'PASILLO', 'Zona central', 'Conecta las habitaciones y departamentos', 0.00, 0.00, 0.00, '#C6B6DD', 'ACTIVO'),
(146, 20, 'SANITARIO_01', 'Sanitarios 1', 'SANITARIO', 'Zona de servicios izquierda', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(147, 20, 'SANITARIO_02', 'Sanitarios 2', 'SANITARIO', 'Zona de servicios derecha', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(148, 22, 'ELEVADOR_01', 'Elevador principal 1', 'ELEVADOR', 'Núcleo central izquierdo', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(149, 22, 'ELEVADOR_02', 'Elevador principal 2', 'ELEVADOR', 'Núcleo central derecho', 'Elevador para pacientes y visitantes', 0.00, 0.00, 0.00, '#8A9CC8', 'ACTIVO'),
(150, 22, 'ESCALERA_01', 'Escalera de emergencia 1', 'ESCALERA', 'Extremo izquierdo', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(151, 22, 'ESCALERA_02', 'Escalera de emergencia 2', 'ESCALERA', 'Extremo derecho', 'Ruta de evacuación', 0.00, 0.00, 0.00, '#D96B78', 'ACTIVO'),
(152, 22, 'PASILLO_PRINCIPAL', 'Pasillo principal', 'PASILLO', 'Zona central', 'Conecta las habitaciones y departamentos', 0.00, 0.00, 0.00, '#C6B6DD', 'ACTIVO'),
(153, 22, 'SANITARIO_01', 'Sanitarios 1', 'SANITARIO', 'Zona de servicios izquierda', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO'),
(154, 22, 'SANITARIO_02', 'Sanitarios 2', 'SANITARIO', 'Zona de servicios derecha', 'Sanitarios generales', 0.00, 0.00, 0.00, '#70A9C5', 'ACTIVO');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `hospital_habitacion`
--

CREATE TABLE `hospital_habitacion` (
  `id_habitacion` int(10) UNSIGNED NOT NULL,
  `id_area` int(10) UNSIGNED NOT NULL,
  `codigo` varchar(30) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `capacidad` smallint(5) UNSIGNED DEFAULT 1,
  `tipo` enum('HABITACION','SALA','ESTACION','LABORATORIO') DEFAULT 'HABITACION',
  `estado` enum('ACTIVA','INACTIVA') DEFAULT 'ACTIVA'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `hospital_habitacion`
--

INSERT INTO `hospital_habitacion` (`id_habitacion`, `id_area`, `codigo`, `nombre`, `capacidad`, `tipo`, `estado`) VALUES
(1, 12, 'HOSP-603', 'Habitación 603', 2, 'HABITACION', 'ACTIVA'),
(2, 12, 'HOSP-602', 'Habitación 602', 3, 'HABITACION', 'ACTIVA'),
(3, 12, 'HOSP-601', 'Habitación 601', 3, 'HABITACION', 'ACTIVA'),
(4, 3, 'TRIAJE-01', 'Estación de triaje 01', 1, 'ESTACION', 'ACTIVA'),
(5, 3, 'TRIAJE-02', 'Estación de triaje 02', 1, 'ESTACION', 'ACTIVA'),
(6, 3, 'TRIAJE-03', 'Estación de triaje 03', 1, 'ESTACION', 'ACTIVA'),
(7, 3, 'TRIAJE-04', 'Estación de triaje 04', 1, 'ESTACION', 'ACTIVA'),
(8, 3, 'TRIAJE-05', 'Estación de triaje 05', 1, 'ESTACION', 'ACTIVA'),
(11, 6, 'QX-01', 'Quirófano 01', 1, 'SALA', 'ACTIVA'),
(12, 6, 'QX-02', 'Quirófano 02', 1, 'SALA', 'ACTIVA'),
(13, 6, 'QX-03', 'Quirófano 03', 1, 'SALA', 'ACTIVA'),
(14, 6, 'QX-04', 'Quirófano 04', 1, 'SALA', 'ACTIVA'),
(15, 6, 'QX-05', 'Quirófano 05', 1, 'SALA', 'ACTIVA'),
(16, 6, 'QX-06', 'Quirófano 06', 1, 'SALA', 'ACTIVA'),
(18, 11, 'PARTO-01', 'Sala de parto 01', 1, 'SALA', 'ACTIVA'),
(19, 11, 'PARTO-02', 'Sala de parto 02', 1, 'SALA', 'ACTIVA'),
(20, 11, 'PARTO-03', 'Sala de parto 03', 1, 'SALA', 'ACTIVA'),
(21, 11, 'PARTO-04', 'Sala de parto 04', 1, 'SALA', 'ACTIVA'),
(25, 16, 'HOSP-102', 'Habitación 102', 2, 'HABITACION', 'ACTIVA'),
(26, 16, 'HOSP-101', 'Habitación 101', 2, 'HABITACION', 'ACTIVA'),
(27, 17, 'HOSP-202', 'Habitación 202', 2, 'HABITACION', 'ACTIVA'),
(28, 17, 'HOSP-201', 'Habitación 201', 2, 'HABITACION', 'ACTIVA'),
(29, 18, 'HOSP-301', 'Habitación 301', 2, 'HABITACION', 'ACTIVA'),
(30, 19, 'HOSP-403', 'Habitación 403', 2, 'HABITACION', 'ACTIVA'),
(31, 19, 'HOSP-402', 'Habitación 402', 3, 'HABITACION', 'ACTIVA'),
(32, 19, 'HOSP-401', 'Habitación 401', 3, 'HABITACION', 'ACTIVA'),
(33, 20, 'HOSP-503', 'Habitación 503', 2, 'HABITACION', 'ACTIVA'),
(34, 20, 'HOSP-502', 'Habitación 502', 3, 'HABITACION', 'ACTIVA'),
(35, 20, 'HOSP-501', 'Habitación 501', 3, 'HABITACION', 'ACTIVA');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `hospital_nivel`
--

CREATE TABLE `hospital_nivel` (
  `id_nivel` int(10) UNSIGNED NOT NULL,
  `id_edificio` int(10) UNSIGNED NOT NULL,
  `numero_nivel` smallint(6) NOT NULL,
  `codigo` varchar(30) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `tipo` enum('SOTANO','PLANTA') NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `estado` enum('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `hospital_nivel`
--

INSERT INTO `hospital_nivel` (`id_nivel`, `id_edificio`, `numero_nivel`, `codigo`, `nombre`, `tipo`, `descripcion`, `estado`) VALUES
(1, 1, -1, 'EDIFICIO_A_NS1', 'Sótano -1', 'SOTANO', 'Área quirúrgica, recuperación y servicios subterráneos', 'ACTIVO'),
(2, 2, -1, 'EDIFICIO_B_NS1', 'Sótano -1', 'SOTANO', 'Área quirúrgica, recuperación y servicios subterráneos', 'ACTIVO'),
(3, 1, 1, 'EDIFICIO_A_N1', 'Planta 1', 'PLANTA', 'Recepción, urgencias y diagnóstico', 'ACTIVO'),
(4, 2, 1, 'EDIFICIO_B_N1', 'Planta 1', 'PLANTA', 'Recepción, urgencias y diagnóstico', 'ACTIVO'),
(5, 1, 2, 'EDIFICIO_A_N2', 'Planta 2', 'PLANTA', 'Cardiología y neumología', 'ACTIVO'),
(6, 2, 2, 'EDIFICIO_B_N2', 'Planta 2', 'PLANTA', 'Cardiología y neumología', 'ACTIVO'),
(7, 1, 3, 'EDIFICIO_A_N3', 'Planta 3', 'PLANTA', 'Neurología y especialidades', 'ACTIVO'),
(8, 2, 3, 'EDIFICIO_B_N3', 'Planta 3', 'PLANTA', 'Neurología y especialidades', 'ACTIVO'),
(9, 1, 4, 'EDIFICIO_A_N4', 'Planta 4', 'PLANTA', 'Ortopedia, traumatología y rehabilitación', 'ACTIVO'),
(10, 2, 4, 'EDIFICIO_B_N4', 'Planta 4', 'PLANTA', 'Ortopedia, traumatología y rehabilitación', 'ACTIVO'),
(11, 1, 5, 'EDIFICIO_A_N5', 'Planta 5', 'PLANTA', 'Ginecología y maternidad', 'ACTIVO'),
(12, 2, 5, 'EDIFICIO_B_N5', 'Planta 5', 'PLANTA', 'Ginecología y maternidad', 'ACTIVO'),
(13, 1, 6, 'EDIFICIO_A_N6', 'Planta 6', 'PLANTA', 'Pediatría y neonatología', 'ACTIVO'),
(14, 2, 6, 'EDIFICIO_B_N6', 'Planta 6', 'PLANTA', 'Pediatría y neonatología', 'ACTIVO'),
(15, 1, 7, 'EDIFICIO_A_N7', 'Planta 7', 'PLANTA', 'Cuidados intensivos', 'ACTIVO'),
(16, 2, 7, 'EDIFICIO_B_N7', 'Planta 7', 'PLANTA', 'Cuidados intensivos', 'ACTIVO'),
(17, 1, 8, 'EDIFICIO_A_N8', 'Planta 8', 'PLANTA', 'Hospitalización general', 'ACTIVO'),
(18, 2, 8, 'EDIFICIO_B_N8', 'Planta 8', 'PLANTA', 'Hospitalización general', 'ACTIVO'),
(19, 1, 9, 'EDIFICIO_A_N9', 'Planta 9', 'PLANTA', 'Hospitalización especializada', 'ACTIVO'),
(20, 2, 9, 'EDIFICIO_B_N9', 'Planta 9', 'PLANTA', 'Hospitalización especializada', 'ACTIVO'),
(21, 1, 10, 'EDIFICIO_A_N10', 'Planta 10', 'PLANTA', 'Administración, docencia e investigación', 'ACTIVO'),
(22, 2, 10, 'EDIFICIO_B_N10', 'Planta 10', 'PLANTA', 'Administración, docencia e investigación', 'ACTIVO');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `hospital_piso`
--

CREATE TABLE `hospital_piso` (
  `id_piso` int(10) UNSIGNED NOT NULL,
  `numero` tinyint(3) UNSIGNED NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `estado` enum('ACTIVO','INACTIVO') DEFAULT 'ACTIVO'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `hospital_piso`
--

INSERT INTO `hospital_piso` (`id_piso`, `numero`, `nombre`, `descripcion`, `estado`) VALUES
(1, 1, 'Planta de urgencias', 'Urgencias, triaje, laboratorio y diagnóstico', 'ACTIVO'),
(2, 2, 'Planta quirúrgica', 'Quirófanos y recuperación', 'ACTIVO'),
(3, 3, 'Planta crítica', 'Cuidados intensivos', 'ACTIVO'),
(4, 4, 'Planta traumatológica', 'Ortopedia y rehabilitación', 'ACTIVO'),
(5, 5, 'Planta materno-infantil', 'Maternidad y neonatología', 'ACTIVO'),
(6, 6, 'Planta de hospitalización', 'Hospitalización general y especialidades', 'ACTIVO');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `hospital_zona`
--

CREATE TABLE `hospital_zona` (
  `id_zona` int(10) UNSIGNED NOT NULL,
  `id_nivel` int(10) UNSIGNED NOT NULL,
  `codigo` varchar(40) NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `categoria` varchar(50) NOT NULL,
  `color` varchar(20) DEFAULT '#9C8CB9',
  `descripcion` varchar(255) DEFAULT NULL,
  `permite_camas` tinyint(1) NOT NULL DEFAULT 0,
  `estado` enum('ACTIVA','INACTIVA') NOT NULL DEFAULT 'ACTIVA'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `hospital_zona`
--

INSERT INTO `hospital_zona` (`id_zona`, `id_nivel`, `codigo`, `nombre`, `categoria`, `color`, `descripcion`, `permite_camas`, `estado`) VALUES
(1, 1, 'A-SOT-RECUPERACION', 'Recuperación quirúrgica', 'RECUPERACION', '#C6B6DD', 'Recuperación postoperatoria', 1, 'ACTIVA'),
(2, 1, 'A-SOT-QUIROFANOS', 'Quirófanos', 'QUIRURGICA', '#8B6BB1', 'Área quirúrgica del sótano', 0, 'ACTIVA'),
(3, 3, 'A-P1-URGENCIAS', 'Urgencias y triaje', 'URGENCIAS', '#D96B78', 'Atención inicial y clasificación de pacientes', 1, 'ACTIVA'),
(4, 3, 'A-P1-RECEPCION', 'Recepción y admisión', 'ADMINISTRACION', '#9C8CB9', 'Recepción principal del hospital', 0, 'ACTIVA'),
(5, 5, 'A-P2-NEUMOLOGIA', 'Neumología', 'ESPECIALIDAD', '#70A9C5', 'Consultas y atención respiratoria', 1, 'ACTIVA'),
(6, 5, 'A-P2-CARDIOLOGIA', 'Cardiología', 'ESPECIALIDAD', '#C86B82', 'Consultas y hospitalización cardiológica', 1, 'ACTIVA'),
(7, 7, 'A-P3-NEUROLOGIA', 'Neurología', 'ESPECIALIDAD', '#8D80BD', 'Atención neurológica', 1, 'ACTIVA'),
(8, 9, 'A-P4-PLASTICA', 'Cirugía plástica', 'ESPECIALIDAD', '#C58DB5', 'Cirugía plástica y reconstructiva', 1, 'ACTIVA'),
(9, 11, 'A-P5-GINECOLOGIA', 'Ginecología', 'ESPECIALIDAD', '#D78EAF', 'Consultas ginecológicas', 1, 'ACTIVA'),
(10, 13, 'A-P6-PEDIATRIA', 'Pediatría', 'ESPECIALIDAD', '#82B8A0', 'Atención pediátrica', 1, 'ACTIVA'),
(11, 15, 'A-P7-UCI', 'Cuidados intensivos adultos', 'UCI', '#D96B78', 'Unidad de cuidados intensivos', 1, 'ACTIVA'),
(12, 17, 'A-P8-HOSPITALIZACION', 'Hospitalización general', 'HOSPITALIZACION', '#76A88A', 'Habitaciones de hospitalización', 1, 'ACTIVA'),
(13, 19, 'A-P9-HOSPITALIZACION', 'Hospitalización especializada', 'HOSPITALIZACION', '#76A88A', 'Habitaciones especializadas', 1, 'ACTIVA'),
(14, 21, 'A-P10-ADMINISTRACION', 'Administración y dirección', 'ADMINISTRACION', '#9C8CB9', 'Dirección y administración hospitalaria', 0, 'ACTIVA'),
(16, 2, 'B-SOT-ALMACEN', 'Almacén quirúrgico', 'SERVICIO', '#9C8CB9', 'Almacenamiento de material quirúrgico', 0, 'ACTIVA'),
(17, 2, 'B-SOT-ESTERILIZACION', 'Central de esterilización', 'SERVICIO', '#70A9C5', 'Esterilización de instrumental quirúrgico', 0, 'ACTIVA'),
(18, 4, 'B-P1-IMAGENOLOGIA', 'Imagenología', 'DIAGNOSTICO', '#8A9CC8', 'Radiología y diagnóstico por imagen', 0, 'ACTIVA'),
(19, 4, 'B-P1-LABORATORIO', 'Laboratorios clínicos', 'DIAGNOSTICO', '#70A9C5', 'Laboratorio y análisis clínicos', 0, 'ACTIVA'),
(20, 6, 'B-P2-MEDICINA', 'Medicina interna', 'ESPECIALIDAD', '#76A88A', 'Consultas de medicina interna', 1, 'ACTIVA'),
(21, 8, 'B-P3-ORTOPEDIA', 'Traumatología y ortopedia', 'ESPECIALIDAD', '#D1A36F', 'Atención traumatológica', 1, 'ACTIVA'),
(22, 10, 'B-P4-REHABILITACION', 'Rehabilitación y fisioterapia', 'REHABILITACION', '#76A88A', 'Terapia física y rehabilitación', 0, 'ACTIVA'),
(23, 12, 'B-P5-MATERNIDAD', 'Maternidad y obstetricia', 'MATERNIDAD', '#D78EAF', 'Atención materno-infantil', 1, 'ACTIVA'),
(24, 14, 'B-P6-NEONATOLOGIA', 'Neonatología', 'ESPECIALIDAD', '#82B8A0', 'Atención neonatal', 1, 'ACTIVA'),
(25, 16, 'B-P7-UCI-PEDIATRICA', 'UCI pediátrica y neonatal', 'UCI', '#D96B78', 'Cuidados intensivos pediátricos y neonatales', 1, 'ACTIVA'),
(26, 18, 'B-P8-HOSPITALIZACION', 'Hospitalización especializada', 'HOSPITALIZACION', '#76A88A', 'Habitaciones especializadas', 1, 'ACTIVA'),
(27, 20, 'B-P9-AISLAMIENTO', 'Habitaciones de aislamiento', 'AISLAMIENTO', '#70A9C5', 'Habitaciones de aislamiento clínico', 1, 'ACTIVA'),
(28, 22, 'B-P10-INVESTIGACION', 'Investigación y docencia', 'ACADEMICO', '#9C8CB9', 'Investigación y formación médica', 0, 'ACTIVA');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `medico`
--

CREATE TABLE `medico` (
  `id_medico` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(80) NOT NULL,
  `apellidos` varchar(120) NOT NULL,
  `cedula_profesional` varchar(30) NOT NULL,
  `estado` enum('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
  `id_especialidad` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `medico`
--

INSERT INTO `medico` (`id_medico`, `nombre`, `apellidos`, `cedula_profesional`, `estado`, `id_especialidad`) VALUES
(1, 'Carlos', 'Ramirez', 'CED-10001', 'ACTIVO', 1),
(2, 'Laura', 'Mendez', 'CED-10002', 'ACTIVO', 2),
(3, 'Roberto', 'Sanchez', 'CED-10003', 'ACTIVO', 3),
(4, 'Elena', 'Torres', 'CED-10004', 'ACTIVO', 4),
(5, 'Fernando', 'Castillo', 'CED-10005', 'ACTIVO', 5),
(6, 'Mariana', 'Lopez', 'CED-10006', 'ACTIVO', 6),
(7, 'Daniel', 'Hernandez', 'CED-10007', 'INACTIVO', 1),
(8, 'Sofia', 'Morales', 'CED-10008', 'ACTIVO', 3);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `paciente`
--

CREATE TABLE `paciente` (
  `id_paciente` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(80) NOT NULL,
  `apellidos` varchar(120) NOT NULL,
  `fecha_nacimiento` date NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `direccion` varchar(180) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `paciente`
--

INSERT INTO `paciente` (`id_paciente`, `nombre`, `apellidos`, `fecha_nacimiento`, `telefono`, `direccion`) VALUES
(1, 'Ana', 'Lopez', '2000-05-15', '5512345678', 'Xochimilco, CDMX'),
(2, 'Luis', 'Perez', '1985-03-20', '5512345679', 'Coyoacan, CDMX'),
(3, 'Maria', 'Garcia', '1995-07-10', '5512345680', 'Tlalpan, CDMX'),
(4, 'Jorge', 'Hernandez', '1978-11-25', '5512345681', 'Iztapalapa, CDMX'),
(5, 'Sofia', 'Martinez', '2010-01-12', '5512345682', 'Milpa Alta, CDMX'),
(6, 'Pedro', 'Sanchez', '1965-09-18', '5512345683', 'Tlahuac, CDMX'),
(7, 'Valeria', 'Ramirez', '2002-12-05', '5512345684', 'Xochimilco, CDMX'),
(8, 'Miguel', 'Torres', '1990-06-22', '5512345685', 'Coyoacan, CDMX'),
(9, 'Camila', 'Flores', '2015-04-08', '5512345686', 'Tlalpan, CDMX'),
(10, 'Ricardo', 'Morales', '1970-02-14', '5512345687', 'Iztapalapa, CDMX'),
(11, 'Daniela', 'Cruz', '1988-08-30', '5512345688', 'Xochimilco, CDMX'),
(12, 'Andres', 'Castro', '1999-10-19', '5512345689', 'Tlahuac, CDMX'),
(13, 'Gabriela', 'Vargas', '1993-04-21', '5512345690', 'Coyoacan, CDMX'),
(14, 'Emilio', 'Rojas', '2005-06-17', '5512345691', 'Tlalpan, CDMX'),
(15, 'Natalia', 'Jimenez', '1982-12-11', '5512345692', 'Milpa Alta, CDMX');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `preferencias_medicas`
--

CREATE TABLE `preferencias_medicas` (
  `id_preferencia` int(10) UNSIGNED NOT NULL,
  `id_paciente` int(10) UNSIGNED NOT NULL,
  `transfusiones` enum('ACEPTA','RECHAZA','PENDIENTE_CONFIRMACION') NOT NULL DEFAULT 'PENDIENTE_CONFIRMACION',
  `donacion_sangre` enum('ACEPTA','RECHAZA','PENDIENTE_CONFIRMACION') NOT NULL DEFAULT 'PENDIENTE_CONFIRMACION',
  `donacion_organos` enum('ACEPTA','RECHAZA','PENDIENTE_CONFIRMACION') NOT NULL DEFAULT 'PENDIENTE_CONFIRMACION',
  `documento_respaldo` varchar(180) DEFAULT NULL,
  `fecha_registro` date DEFAULT NULL,
  `observaciones` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `preferencias_medicas`
--

INSERT INTO `preferencias_medicas` (`id_preferencia`, `id_paciente`, `transfusiones`, `donacion_sangre`, `donacion_organos`, `documento_respaldo`, `fecha_registro`, `observaciones`) VALUES
(16, 1, 'PENDIENTE_CONFIRMACION', 'PENDIENTE_CONFIRMACION', 'PENDIENTE_CONFIRMACION', NULL, '2026-01-10', 'Preferencias pendientes de confirmacion.'),
(17, 2, 'ACEPTA', 'ACEPTA', 'PENDIENTE_CONFIRMACION', NULL, '2026-01-10', 'Datos ficticios para demostracion.'),
(18, 3, 'PENDIENTE_CONFIRMACION', 'PENDIENTE_CONFIRMACION', 'PENDIENTE_CONFIRMACION', NULL, '2026-01-11', 'Preferencias pendientes de confirmacion.'),
(19, 4, 'ACEPTA', 'PENDIENTE_CONFIRMACION', 'PENDIENTE_CONFIRMACION', NULL, '2026-01-11', 'Datos ficticios para demostracion.'),
(20, 5, 'PENDIENTE_CONFIRMACION', 'PENDIENTE_CONFIRMACION', 'PENDIENTE_CONFIRMACION', NULL, '2026-01-12', 'Preferencias pendientes de confirmacion.'),
(21, 6, 'ACEPTA', 'RECHAZA', 'PENDIENTE_CONFIRMACION', NULL, '2026-01-12', 'Datos ficticios para demostracion.'),
(22, 7, 'PENDIENTE_CONFIRMACION', 'PENDIENTE_CONFIRMACION', 'PENDIENTE_CONFIRMACION', NULL, '2026-01-13', 'Preferencias pendientes de confirmacion.'),
(23, 8, 'ACEPTA', 'PENDIENTE_CONFIRMACION', 'ACEPTA', NULL, '2026-01-13', 'Datos ficticios para demostracion.'),
(24, 9, 'PENDIENTE_CONFIRMACION', 'PENDIENTE_CONFIRMACION', 'PENDIENTE_CONFIRMACION', NULL, '2026-01-14', 'Preferencias pendientes de confirmacion.'),
(25, 10, 'ACEPTA', 'ACEPTA', 'PENDIENTE_CONFIRMACION', NULL, '2026-01-14', 'Datos ficticios para demostracion.'),
(26, 11, 'PENDIENTE_CONFIRMACION', 'PENDIENTE_CONFIRMACION', 'PENDIENTE_CONFIRMACION', NULL, '2026-01-15', 'Preferencias pendientes de confirmacion.'),
(27, 12, 'ACEPTA', 'PENDIENTE_CONFIRMACION', 'PENDIENTE_CONFIRMACION', NULL, '2026-01-15', 'Datos ficticios para demostracion.'),
(28, 13, 'PENDIENTE_CONFIRMACION', 'PENDIENTE_CONFIRMACION', 'PENDIENTE_CONFIRMACION', NULL, '2026-01-16', 'Preferencias pendientes de confirmacion.'),
(29, 14, 'ACEPTA', 'ACEPTA', 'PENDIENTE_CONFIRMACION', NULL, '2026-01-16', 'Datos ficticios para demostracion.'),
(30, 15, 'PENDIENTE_CONFIRMACION', 'PENDIENTE_CONFIRMACION', 'PENDIENTE_CONFIRMACION', NULL, '2026-01-17', 'Preferencias pendientes de confirmacion.');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `triaje`
--

CREATE TABLE `triaje` (
  `id_triaje` int(10) UNSIGNED NOT NULL,
  `valoracion_inicial` text NOT NULL,
  `nivel_prioridad` enum('ROJO','NARANJA','AMARILLO','VERDE','AZUL') NOT NULL,
  `fecha_hora_valoracion` datetime NOT NULL DEFAULT current_timestamp(),
  `id_urgencia` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `triaje`
--

INSERT INTO `triaje` (`id_triaje`, `valoracion_inicial`, `nivel_prioridad`, `fecha_hora_valoracion`, `id_urgencia`) VALUES
(1, 'Valoracion inicial abdominal', 'AMARILLO', '2026-11-10 08:20:00', 1),
(2, 'Dificultad respiratoria importante', 'ROJO', '2026-11-10 09:25:00', 2),
(3, 'Fiebre sin signos de gravedad', 'VERDE', '2026-11-10 10:35:00', 3),
(4, 'Dolor toracico requiere evaluacion inmediata', 'NARANJA', '2026-11-11 12:00:00', 4),
(5, 'Traumatismo con dolor intenso', 'AMARILLO', '2026-11-11 12:45:00', 5),
(6, 'Cefalea sin signos de alarma', 'VERDE', '2026-11-12 13:15:00', 6),
(7, 'Mareo en evaluacion', 'AZUL', '2026-11-12 14:30:00', 7),
(8, 'Dolor lumbar moderado', 'VERDE', '2026-11-13 15:05:00', 8),
(9, 'Reaccion alergica leve', 'VERDE', '2026-11-13 16:25:00', 9),
(10, 'Dolor abdominal agudo', 'AMARILLO', '2026-11-14 17:35:00', 10);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `urgencia`
--

CREATE TABLE `urgencia` (
  `id_urgencia` int(10) UNSIGNED NOT NULL,
  `fecha_ingreso` date NOT NULL,
  `hora_llegada` time NOT NULL,
  `sintomas` text NOT NULL,
  `estado_atencion` enum('RECIBIDA','EN_VALORACION','EN_ATENCION','HOSPITALIZADA','ALTA','REFERIDA') NOT NULL DEFAULT 'RECIBIDA',
  `id_paciente` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `urgencia`
--

INSERT INTO `urgencia` (`id_urgencia`, `fecha_ingreso`, `hora_llegada`, `sintomas`, `estado_atencion`, `id_paciente`) VALUES
(1, '2026-11-10', '08:15:00', 'Dolor abdominal', 'EN_ATENCION', 1),
(2, '2026-11-10', '09:20:00', 'Dificultad respiratoria', 'HOSPITALIZADA', 2),
(3, '2026-11-10', '10:30:00', 'Fiebre alta', 'ALTA', 5),
(4, '2026-11-11', '11:15:00', 'Dolor toracico', 'EN_ATENCION', 6),
(5, '2026-11-11', '12:40:00', 'Traumatismo en pierna', 'HOSPITALIZADA', 4),
(6, '2026-11-12', '13:10:00', 'Dolor de cabeza intenso', 'ALTA', 3),
(7, '2026-11-12', '14:25:00', 'Mareo y debilidad', 'RECIBIDA', 7),
(8, '2026-11-13', '15:00:00', 'Dolor lumbar', 'EN_VALORACION', 8),
(9, '2026-11-13', '16:20:00', 'Reaccion alergica', 'ALTA', 9),
(10, '2026-11-14', '17:30:00', 'Dolor abdominal agudo', 'RECIBIDA', 10);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vw_agenda_medica`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vw_agenda_medica` (
`id_cita` int(10) unsigned
,`fecha` date
,`horario` time
,`estado` enum('PROGRAMADA','CANCELADA','ATENDIDA','NO_ASISTIO')
,`motivo` varchar(255)
,`paciente` varchar(201)
,`medico` varchar(201)
,`especialidad` varchar(100)
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vw_estado_camas`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vw_estado_camas` (
`id_cama` int(10) unsigned
,`codigo` varchar(20)
,`ubicacion` varchar(100)
,`estado` enum('DISPONIBLE','OCUPADA','FUERA_SERVICIO')
,`id_asignacion` int(10) unsigned
,`id_paciente` int(10) unsigned
,`fecha_hora_inicio` datetime
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vw_historial_asignaciones`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vw_historial_asignaciones` (
`id_asignacion` int(10) unsigned
,`cama` varchar(20)
,`paciente` varchar(201)
,`fecha_hora_inicio` datetime
,`fecha_hora_fin` datetime
,`estado` enum('ACTIVA','FINALIZADA')
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vw_urgencias_triaje`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vw_urgencias_triaje` (
`id_urgencia` int(10) unsigned
,`fecha_ingreso` date
,`hora_llegada` time
,`estado_atencion` enum('RECIBIDA','EN_VALORACION','EN_ATENCION','HOSPITALIZADA','ALTA','REFERIDA')
,`paciente` varchar(201)
,`nivel_prioridad` enum('ROJO','NARANJA','AMARILLO','VERDE','AZUL')
,`valoracion_inicial` text
);

-- --------------------------------------------------------

--
-- Estructura para la vista `vw_agenda_medica`
--
DROP TABLE IF EXISTS `vw_agenda_medica`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_agenda_medica`  AS SELECT `c`.`id_cita` AS `id_cita`, `c`.`fecha` AS `fecha`, `c`.`horario` AS `horario`, `c`.`estado` AS `estado`, `c`.`motivo` AS `motivo`, concat(`p`.`nombre`,' ',`p`.`apellidos`) AS `paciente`, concat(`m`.`nombre`,' ',`m`.`apellidos`) AS `medico`, `e`.`nombre` AS `especialidad` FROM (((`cita` `c` join `paciente` `p` on(`c`.`id_paciente` = `p`.`id_paciente`)) join `medico` `m` on(`c`.`id_medico` = `m`.`id_medico`)) join `especialidad` `e` on(`m`.`id_especialidad` = `e`.`id_especialidad`)) ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vw_estado_camas`
--
DROP TABLE IF EXISTS `vw_estado_camas`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_estado_camas`  AS SELECT `c`.`id_cama` AS `id_cama`, `c`.`codigo` AS `codigo`, `c`.`ubicacion` AS `ubicacion`, `c`.`estado` AS `estado`, `a`.`id_asignacion` AS `id_asignacion`, `a`.`id_paciente` AS `id_paciente`, `a`.`fecha_hora_inicio` AS `fecha_hora_inicio` FROM (`cama` `c` left join `asignacion_cama` `a` on(`c`.`id_cama` = `a`.`id_cama` and `a`.`fecha_hora_fin` is null)) ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vw_historial_asignaciones`
--
DROP TABLE IF EXISTS `vw_historial_asignaciones`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_historial_asignaciones`  AS SELECT `a`.`id_asignacion` AS `id_asignacion`, `c`.`codigo` AS `cama`, concat(`p`.`nombre`,' ',`p`.`apellidos`) AS `paciente`, `a`.`fecha_hora_inicio` AS `fecha_hora_inicio`, `a`.`fecha_hora_fin` AS `fecha_hora_fin`, `a`.`estado` AS `estado` FROM ((`asignacion_cama` `a` join `cama` `c` on(`a`.`id_cama` = `c`.`id_cama`)) join `paciente` `p` on(`a`.`id_paciente` = `p`.`id_paciente`)) ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vw_urgencias_triaje`
--
DROP TABLE IF EXISTS `vw_urgencias_triaje`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_urgencias_triaje`  AS SELECT `u`.`id_urgencia` AS `id_urgencia`, `u`.`fecha_ingreso` AS `fecha_ingreso`, `u`.`hora_llegada` AS `hora_llegada`, `u`.`estado_atencion` AS `estado_atencion`, concat(`p`.`nombre`,' ',`p`.`apellidos`) AS `paciente`, `t`.`nivel_prioridad` AS `nivel_prioridad`, `t`.`valoracion_inicial` AS `valoracion_inicial` FROM ((`urgencia` `u` join `paciente` `p` on(`u`.`id_paciente` = `p`.`id_paciente`)) left join `triaje` `t` on(`u`.`id_urgencia` = `t`.`id_urgencia`)) ;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `alergias`
--
ALTER TABLE `alergias`
  ADD PRIMARY KEY (`id_alergia`),
  ADD KEY `fk_alergia_paciente` (`id_paciente`);

--
-- Indices de la tabla `antecedentes_hereditarios`
--
ALTER TABLE `antecedentes_hereditarios`
  ADD PRIMARY KEY (`id_antecedente`),
  ADD KEY `fk_antecedente_paciente` (`id_paciente`);

--
-- Indices de la tabla `asignacion_cama`
--
ALTER TABLE `asignacion_cama`
  ADD PRIMARY KEY (`id_asignacion`),
  ADD UNIQUE KEY `uq_cama_activa` (`cama_activa`),
  ADD KEY `fk_asignacion_urgencia` (`id_urgencia`),
  ADD KEY `idx_asignacion_paciente` (`id_paciente`),
  ADD KEY `idx_asignacion_cama` (`id_cama`),
  ADD KEY `fk_asignacion_medico` (`id_medico`);

--
-- Indices de la tabla `atencion_medica`
--
ALTER TABLE `atencion_medica`
  ADD PRIMARY KEY (`id_atencion`),
  ADD UNIQUE KEY `uq_atencion_cita` (`id_cita`),
  ADD UNIQUE KEY `uq_atencion_urgencia` (`id_urgencia`);

--
-- Indices de la tabla `cama`
--
ALTER TABLE `cama`
  ADD PRIMARY KEY (`id_cama`),
  ADD UNIQUE KEY `uq_cama_codigo` (`codigo`),
  ADD KEY `idx_cama_estado` (`estado`),
  ADD KEY `fk_cama_habitacion` (`id_habitacion`);

--
-- Indices de la tabla `cirugias`
--
ALTER TABLE `cirugias`
  ADD PRIMARY KEY (`id_cirugia`),
  ADD KEY `fk_cirugia_paciente` (`id_paciente`);

--
-- Indices de la tabla `cita`
--
ALTER TABLE `cita`
  ADD PRIMARY KEY (`id_cita`),
  ADD KEY `idx_cita_fecha` (`fecha`),
  ADD KEY `idx_cita_medico_fecha` (`id_medico`,`fecha`),
  ADD KEY `idx_cita_paciente` (`id_paciente`);

--
-- Indices de la tabla `contactos_emergencia`
--
ALTER TABLE `contactos_emergencia`
  ADD PRIMARY KEY (`id_contacto`),
  ADD KEY `fk_contacto_paciente` (`id_paciente`);

--
-- Indices de la tabla `enfermedades`
--
ALTER TABLE `enfermedades`
  ADD PRIMARY KEY (`id_enfermedad`),
  ADD KEY `fk_enfermedad_paciente` (`id_paciente`);

--
-- Indices de la tabla `espacio_clinico`
--
ALTER TABLE `espacio_clinico`
  ADD PRIMARY KEY (`id_espacio`),
  ADD UNIQUE KEY `codigo` (`codigo`),
  ADD KEY `id_habitacion` (`id_habitacion`);

--
-- Indices de la tabla `especialidad`
--
ALTER TABLE `especialidad`
  ADD PRIMARY KEY (`id_especialidad`),
  ADD UNIQUE KEY `uq_especialidad_nombre` (`nombre`);

--
-- Indices de la tabla `expediente_clinico`
--
ALTER TABLE `expediente_clinico`
  ADD PRIMARY KEY (`id_expediente`),
  ADD UNIQUE KEY `uq_expediente_paciente` (`id_paciente`);

--
-- Indices de la tabla `hospital_area`
--
ALTER TABLE `hospital_area`
  ADD PRIMARY KEY (`id_area`),
  ADD KEY `id_piso` (`id_piso`);

--
-- Indices de la tabla `hospital_edificio`
--
ALTER TABLE `hospital_edificio`
  ADD PRIMARY KEY (`id_edificio`),
  ADD UNIQUE KEY `uk_edificio_codigo` (`codigo`);

--
-- Indices de la tabla `hospital_elemento`
--
ALTER TABLE `hospital_elemento`
  ADD PRIMARY KEY (`id_elemento`),
  ADD UNIQUE KEY `uk_elemento_nivel_codigo` (`id_nivel`,`codigo`),
  ADD KEY `idx_elemento_nivel` (`id_nivel`);

--
-- Indices de la tabla `hospital_habitacion`
--
ALTER TABLE `hospital_habitacion`
  ADD PRIMARY KEY (`id_habitacion`),
  ADD UNIQUE KEY `codigo` (`codigo`),
  ADD KEY `id_area` (`id_area`);

--
-- Indices de la tabla `hospital_nivel`
--
ALTER TABLE `hospital_nivel`
  ADD PRIMARY KEY (`id_nivel`),
  ADD UNIQUE KEY `uk_nivel_codigo` (`codigo`),
  ADD UNIQUE KEY `uk_edificio_numero` (`id_edificio`,`numero_nivel`);

--
-- Indices de la tabla `hospital_piso`
--
ALTER TABLE `hospital_piso`
  ADD PRIMARY KEY (`id_piso`),
  ADD UNIQUE KEY `numero` (`numero`);

--
-- Indices de la tabla `hospital_zona`
--
ALTER TABLE `hospital_zona`
  ADD PRIMARY KEY (`id_zona`),
  ADD UNIQUE KEY `uk_zona_codigo` (`codigo`),
  ADD KEY `idx_zona_nivel` (`id_nivel`);

--
-- Indices de la tabla `medico`
--
ALTER TABLE `medico`
  ADD PRIMARY KEY (`id_medico`),
  ADD UNIQUE KEY `uq_medico_cedula` (`cedula_profesional`),
  ADD KEY `idx_medico_especialidad` (`id_especialidad`);

--
-- Indices de la tabla `paciente`
--
ALTER TABLE `paciente`
  ADD PRIMARY KEY (`id_paciente`);

--
-- Indices de la tabla `preferencias_medicas`
--
ALTER TABLE `preferencias_medicas`
  ADD PRIMARY KEY (`id_preferencia`),
  ADD UNIQUE KEY `uq_preferencia_paciente` (`id_paciente`);

--
-- Indices de la tabla `triaje`
--
ALTER TABLE `triaje`
  ADD PRIMARY KEY (`id_triaje`),
  ADD UNIQUE KEY `uq_triaje_urgencia` (`id_urgencia`),
  ADD KEY `idx_triaje_prioridad` (`nivel_prioridad`);

--
-- Indices de la tabla `urgencia`
--
ALTER TABLE `urgencia`
  ADD PRIMARY KEY (`id_urgencia`),
  ADD KEY `idx_urgencia_fecha` (`fecha_ingreso`),
  ADD KEY `idx_urgencia_estado` (`estado_atencion`),
  ADD KEY `idx_urgencia_paciente` (`id_paciente`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `alergias`
--
ALTER TABLE `alergias`
  MODIFY `id_alergia` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT de la tabla `antecedentes_hereditarios`
--
ALTER TABLE `antecedentes_hereditarios`
  MODIFY `id_antecedente` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT de la tabla `asignacion_cama`
--
ALTER TABLE `asignacion_cama`
  MODIFY `id_asignacion` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `atencion_medica`
--
ALTER TABLE `atencion_medica`
  MODIFY `id_atencion` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `cama`
--
ALTER TABLE `cama`
  MODIFY `id_cama` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT de la tabla `cirugias`
--
ALTER TABLE `cirugias`
  MODIFY `id_cirugia` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT de la tabla `cita`
--
ALTER TABLE `cita`
  MODIFY `id_cita` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT de la tabla `contactos_emergencia`
--
ALTER TABLE `contactos_emergencia`
  MODIFY `id_contacto` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT de la tabla `enfermedades`
--
ALTER TABLE `enfermedades`
  MODIFY `id_enfermedad` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT de la tabla `espacio_clinico`
--
ALTER TABLE `espacio_clinico`
  MODIFY `id_espacio` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de la tabla `especialidad`
--
ALTER TABLE `especialidad`
  MODIFY `id_especialidad` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `expediente_clinico`
--
ALTER TABLE `expediente_clinico`
  MODIFY `id_expediente` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT de la tabla `hospital_area`
--
ALTER TABLE `hospital_area`
  MODIFY `id_area` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT de la tabla `hospital_edificio`
--
ALTER TABLE `hospital_edificio`
  MODIFY `id_edificio` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `hospital_elemento`
--
ALTER TABLE `hospital_elemento`
  MODIFY `id_elemento` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=256;

--
-- AUTO_INCREMENT de la tabla `hospital_habitacion`
--
ALTER TABLE `hospital_habitacion`
  MODIFY `id_habitacion` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT de la tabla `hospital_nivel`
--
ALTER TABLE `hospital_nivel`
  MODIFY `id_nivel` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT de la tabla `hospital_piso`
--
ALTER TABLE `hospital_piso`
  MODIFY `id_piso` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `hospital_zona`
--
ALTER TABLE `hospital_zona`
  MODIFY `id_zona` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT de la tabla `medico`
--
ALTER TABLE `medico`
  MODIFY `id_medico` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `paciente`
--
ALTER TABLE `paciente`
  MODIFY `id_paciente` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT de la tabla `preferencias_medicas`
--
ALTER TABLE `preferencias_medicas`
  MODIFY `id_preferencia` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT de la tabla `triaje`
--
ALTER TABLE `triaje`
  MODIFY `id_triaje` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `urgencia`
--
ALTER TABLE `urgencia`
  MODIFY `id_urgencia` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `alergias`
--
ALTER TABLE `alergias`
  ADD CONSTRAINT `fk_alergia_paciente` FOREIGN KEY (`id_paciente`) REFERENCES `paciente` (`id_paciente`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `antecedentes_hereditarios`
--
ALTER TABLE `antecedentes_hereditarios`
  ADD CONSTRAINT `fk_antecedente_paciente` FOREIGN KEY (`id_paciente`) REFERENCES `paciente` (`id_paciente`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `asignacion_cama`
--
ALTER TABLE `asignacion_cama`
  ADD CONSTRAINT `fk_asignacion_cama` FOREIGN KEY (`id_cama`) REFERENCES `cama` (`id_cama`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_asignacion_medico` FOREIGN KEY (`id_medico`) REFERENCES `medico` (`id_medico`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_asignacion_paciente` FOREIGN KEY (`id_paciente`) REFERENCES `paciente` (`id_paciente`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_asignacion_urgencia` FOREIGN KEY (`id_urgencia`) REFERENCES `urgencia` (`id_urgencia`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `atencion_medica`
--
ALTER TABLE `atencion_medica`
  ADD CONSTRAINT `fk_atencion_cita` FOREIGN KEY (`id_cita`) REFERENCES `cita` (`id_cita`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_atencion_urgencia` FOREIGN KEY (`id_urgencia`) REFERENCES `urgencia` (`id_urgencia`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `cama`
--
ALTER TABLE `cama`
  ADD CONSTRAINT `fk_cama_habitacion` FOREIGN KEY (`id_habitacion`) REFERENCES `hospital_habitacion` (`id_habitacion`);

--
-- Filtros para la tabla `cirugias`
--
ALTER TABLE `cirugias`
  ADD CONSTRAINT `fk_cirugia_paciente` FOREIGN KEY (`id_paciente`) REFERENCES `paciente` (`id_paciente`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `cita`
--
ALTER TABLE `cita`
  ADD CONSTRAINT `fk_cita_medico` FOREIGN KEY (`id_medico`) REFERENCES `medico` (`id_medico`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cita_paciente` FOREIGN KEY (`id_paciente`) REFERENCES `paciente` (`id_paciente`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `contactos_emergencia`
--
ALTER TABLE `contactos_emergencia`
  ADD CONSTRAINT `fk_contacto_paciente` FOREIGN KEY (`id_paciente`) REFERENCES `paciente` (`id_paciente`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `enfermedades`
--
ALTER TABLE `enfermedades`
  ADD CONSTRAINT `fk_enfermedad_paciente` FOREIGN KEY (`id_paciente`) REFERENCES `paciente` (`id_paciente`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `espacio_clinico`
--
ALTER TABLE `espacio_clinico`
  ADD CONSTRAINT `espacio_clinico_ibfk_1` FOREIGN KEY (`id_habitacion`) REFERENCES `hospital_habitacion` (`id_habitacion`);

--
-- Filtros para la tabla `expediente_clinico`
--
ALTER TABLE `expediente_clinico`
  ADD CONSTRAINT `fk_expediente_paciente` FOREIGN KEY (`id_paciente`) REFERENCES `paciente` (`id_paciente`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `hospital_area`
--
ALTER TABLE `hospital_area`
  ADD CONSTRAINT `hospital_area_ibfk_1` FOREIGN KEY (`id_piso`) REFERENCES `hospital_piso` (`id_piso`);

--
-- Filtros para la tabla `hospital_elemento`
--
ALTER TABLE `hospital_elemento`
  ADD CONSTRAINT `fk_elemento_nivel` FOREIGN KEY (`id_nivel`) REFERENCES `hospital_nivel` (`id_nivel`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `hospital_habitacion`
--
ALTER TABLE `hospital_habitacion`
  ADD CONSTRAINT `hospital_habitacion_ibfk_1` FOREIGN KEY (`id_area`) REFERENCES `hospital_area` (`id_area`);

--
-- Filtros para la tabla `hospital_nivel`
--
ALTER TABLE `hospital_nivel`
  ADD CONSTRAINT `fk_nivel_edificio` FOREIGN KEY (`id_edificio`) REFERENCES `hospital_edificio` (`id_edificio`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `hospital_zona`
--
ALTER TABLE `hospital_zona`
  ADD CONSTRAINT `fk_zona_nivel` FOREIGN KEY (`id_nivel`) REFERENCES `hospital_nivel` (`id_nivel`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `medico`
--
ALTER TABLE `medico`
  ADD CONSTRAINT `fk_medico_especialidad` FOREIGN KEY (`id_especialidad`) REFERENCES `especialidad` (`id_especialidad`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `preferencias_medicas`
--
ALTER TABLE `preferencias_medicas`
  ADD CONSTRAINT `fk_preferencia_paciente` FOREIGN KEY (`id_paciente`) REFERENCES `paciente` (`id_paciente`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `triaje`
--
ALTER TABLE `triaje`
  ADD CONSTRAINT `fk_triaje_urgencia` FOREIGN KEY (`id_urgencia`) REFERENCES `urgencia` (`id_urgencia`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `urgencia`
--
ALTER TABLE `urgencia`
  ADD CONSTRAINT `fk_urgencia_paciente` FOREIGN KEY (`id_paciente`) REFERENCES `paciente` (`id_paciente`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
