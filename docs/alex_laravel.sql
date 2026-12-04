-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 04, 2026 at 01:51 PM
-- Server version: 8.0.30
-- PHP Version: 8.3.8

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `alex_laravel`
--

-- --------------------------------------------------------

--
-- Table structure for table `auditoria_inventario`
--

CREATE TABLE `auditoria_inventario` (
  `id_auditoria` bigint UNSIGNED NOT NULL,
  `id_producto` bigint UNSIGNED NOT NULL,
  `cantidad_cambio` int NOT NULL,
  `tipo_movimiento` enum('venta','compra','ajuste','devolución','consumo') COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_referencia` bigint UNSIGNED DEFAULT NULL,
  `id_usuario` bigint UNSIGNED DEFAULT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `auditoria_inventario`
--

INSERT INTO `auditoria_inventario` (`id_auditoria`, `id_producto`, `cantidad_cambio`, `tipo_movimiento`, `id_referencia`, `id_usuario`, `descripcion`, `created_at`, `updated_at`) VALUES
(1, 2, -3, 'venta', 1, 2, 'Venta #1 por técnico', '2026-09-24 21:03:20', NULL),
(2, 2, -1, 'venta', 2, 2, 'Venta #2 por técnico', '2026-09-24 21:39:53', NULL),
(3, 1, -1, 'venta', 2, 2, 'Venta #2 por técnico', '2026-09-24 21:39:53', NULL),
(4, 2, -1, 'venta', 3, 2, 'Venta #3 por técnico', '2026-10-09 01:23:18', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categorias_productos`
--

CREATE TABLE `categorias_productos` (
  `id_categoria` bigint UNSIGNED NOT NULL,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categorias_productos`
--

INSERT INTO `categorias_productos` (`id_categoria`, `nombre`, `descripcion`, `activo`, `created_at`, `updated_at`) VALUES
(1, 'Filtros y Aceites', 'Categoría: Filtros y Aceites', 1, '2026-09-24 20:22:17', '2026-09-24 20:22:17'),
(2, 'Neumáticos y Ruedas', 'Categoría: Neumáticos y Ruedas', 1, '2026-09-24 20:22:17', '2026-09-24 20:22:17'),
(3, 'Frenos y Suspensión', 'Categoría: Frenos y Suspensión', 1, '2026-09-24 20:22:17', '2026-09-24 20:22:17'),
(4, 'Eléctrica y Batería', 'Categoría: Eléctrica y Batería', 1, '2026-09-24 20:22:17', '2026-09-24 20:22:17'),
(5, 'Carrocería y Pintura', 'Categoría: Carrocería y Pintura', 1, '2026-09-24 20:22:17', '2026-09-24 20:22:17'),
(6, 'Motor y Transmisión', 'Categoría: Motor y Transmisión', 1, '2026-09-24 20:22:17', '2026-09-24 20:22:17'),
(7, 'Accesorios y Herrajes', 'Categoría: Accesorios y Herrajes', 1, '2026-09-24 20:22:17', '2026-09-24 20:22:17');

-- --------------------------------------------------------

--
-- Table structure for table `citas`
--

CREATE TABLE `citas` (
  `id_cita` bigint UNSIGNED NOT NULL,
  `id_cliente` bigint UNSIGNED NOT NULL,
  `id_vehiculo` bigint UNSIGNED NOT NULL,
  `id_usuario` bigint UNSIGNED DEFAULT NULL,
  `fecha` date NOT NULL,
  `hora` time NOT NULL,
  `motivo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pendiente',
  `observaciones` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `citas`
--

INSERT INTO `citas` (`id_cita`, `id_cliente`, `id_vehiculo`, `id_usuario`, `fecha`, `hora`, `motivo`, `estado`, `observaciones`, `created_at`, `updated_at`) VALUES
(1, 1, 1, NULL, '2026-09-25', '00:45:00', NULL, 'Pendiente', 'CIT-6AB537968C086', '2026-09-24 19:45:42', '2026-09-24 19:45:42');

-- --------------------------------------------------------

--
-- Table structure for table `clientes`
--

CREATE TABLE `clientes` (
  `id_cliente` bigint UNSIGNED NOT NULL,
  `id_usuario` bigint UNSIGNED NOT NULL,
  `documento` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `direccion` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `clientes`
--

INSERT INTO `clientes` (`id_cliente`, `id_usuario`, `documento`, `direccion`, `created_at`, `updated_at`) VALUES
(1, 3, '1012345678', 'Calle 1 # 2-3, Bogotá', '2026-09-16 23:06:24', '2026-09-16 23:06:24');

-- --------------------------------------------------------

--
-- Table structure for table `consecutivo_facturas`
--

CREATE TABLE `consecutivo_facturas` (
  `id` tinyint UNSIGNED NOT NULL,
  `ultimo` bigint UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `consecutivo_facturas`
--

INSERT INTO `consecutivo_facturas` (`id`, `ultimo`) VALUES
(1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `consumo_materiales`
--

CREATE TABLE `consumo_materiales` (
  `id_consumo` bigint UNSIGNED NOT NULL,
  `id_orden` bigint UNSIGNED NOT NULL,
  `id_producto` bigint UNSIGNED NOT NULL,
  `cantidad_usada` int NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `observaciones` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_consumo` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cotizaciones`
--

CREATE TABLE `cotizaciones` (
  `id_cotizacion` bigint UNSIGNED NOT NULL,
  `id_cliente` bigint UNSIGNED NOT NULL,
  `id_vehiculo` bigint UNSIGNED DEFAULT NULL,
  `id_usuario` bigint UNSIGNED NOT NULL,
  `fecha` date NOT NULL,
  `fecha_vencimiento` date DEFAULT NULL,
  `estado` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pendiente',
  `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `impuesto` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `observaciones` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cotizacion_productos`
--

CREATE TABLE `cotizacion_productos` (
  `id_cotizacion_producto` bigint UNSIGNED NOT NULL,
  `id_cotizacion` bigint UNSIGNED NOT NULL,
  `id_producto` bigint UNSIGNED NOT NULL,
  `cantidad` int NOT NULL DEFAULT '1',
  `precio_unitario` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cotizacion_servicios`
--

CREATE TABLE `cotizacion_servicios` (
  `id_cotizacion_servicio` bigint UNSIGNED NOT NULL,
  `id_cotizacion` bigint UNSIGNED NOT NULL,
  `id_servicio` bigint UNSIGNED NOT NULL,
  `cantidad` int NOT NULL DEFAULT '1',
  `precio` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `detalle_venta`
--

CREATE TABLE `detalle_venta` (
  `id_detalle` bigint UNSIGNED NOT NULL,
  `id_venta` bigint UNSIGNED NOT NULL,
  `id_producto` bigint UNSIGNED NOT NULL,
  `cantidad` int NOT NULL DEFAULT '1',
  `precio_unitario` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `detalle_venta`
--

INSERT INTO `detalle_venta` (`id_detalle`, `id_venta`, `id_producto`, `cantidad`, `precio_unitario`, `subtotal`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 3, '25000.00', '75000.00', '2026-09-24 21:03:20', '2026-09-24 21:03:20'),
(2, 2, 2, 1, '25000.00', '25000.00', '2026-09-24 21:39:53', '2026-09-24 21:39:53'),
(3, 2, 1, 1, '40000.00', '40000.00', '2026-09-24 21:39:53', '2026-09-24 21:39:53'),
(4, 3, 2, 1, '25000.00', '25000.00', '2026-10-09 01:23:18', '2026-10-09 01:23:18');

-- --------------------------------------------------------

--
-- Table structure for table `estados_ot`
--

CREATE TABLE `estados_ot` (
  `id_estado` bigint UNSIGNED NOT NULL,
  `nombre` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `estados_ot`
--

INSERT INTO `estados_ot` (`id_estado`, `nombre`, `descripcion`, `created_at`, `updated_at`) VALUES
(1, 'Pendiente', 'Orden recién creada', '2026-09-16 23:06:23', '2026-09-16 23:06:23'),
(2, 'En Progreso', 'Trabajo en curso', '2026-09-16 23:06:23', '2026-09-16 23:06:23'),
(3, 'Completada', 'Trabajo terminado', '2026-09-16 23:06:23', '2026-09-16 23:06:23'),
(4, 'Cancelada', 'Orden cancelada', '2026-09-16 23:06:23', '2026-09-16 23:06:23');

-- --------------------------------------------------------

--
-- Table structure for table `estado_vehiculo`
--

CREATE TABLE `estado_vehiculo` (
  `id_estado` bigint UNSIGNED NOT NULL,
  `nombre_estado` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `estado_vehiculo`
--

INSERT INTO `estado_vehiculo` (`id_estado`, `nombre_estado`, `descripcion`, `created_at`, `updated_at`) VALUES
(1, 'Ingresado', 'Vehículo ingresado al taller para iniciar el proceso.', '2026-09-16 19:24:24', '2026-09-16 19:24:24'),
(2, 'En proceso', 'Vehículo actualmente en proceso de reparación o preparación.', '2026-09-16 19:24:24', '2026-09-16 19:24:24'),
(3, 'En pintado', 'Vehículo en proceso de pintura.', '2026-09-16 19:24:24', '2026-09-16 19:24:24'),
(4, 'Terminado', 'Vehículo con el trabajo finalizado y listo para ser entregado.', '2026-09-16 19:24:24', '2026-09-16 19:24:24');

-- --------------------------------------------------------

--
-- Table structure for table `facturas`
--

CREATE TABLE `facturas` (
  `id_factura` bigint UNSIGNED NOT NULL,
  `id_cliente` bigint UNSIGNED NOT NULL,
  `id_orden` bigint UNSIGNED DEFAULT NULL,
  `id_cotizacion` bigint UNSIGNED DEFAULT NULL,
  `numero_factura` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha` date NOT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `impuesto` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `estado` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pendiente',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `facturas`
--

INSERT INTO `facturas` (`id_factura`, `id_cliente`, `id_orden`, `id_cotizacion`, `numero_factura`, `fecha`, `subtotal`, `impuesto`, `total`, `estado`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, NULL, 'F-000001', '2026-09-24', '150000.00', '28500.00', '178500.00', 'Pagada', '2026-09-24 23:39:09', '2026-10-09 21:17:55');

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `historial_vehiculo`
--

CREATE TABLE `historial_vehiculo` (
  `id_historial` bigint UNSIGNED NOT NULL,
  `id_vehiculo` bigint UNSIGNED NOT NULL,
  `id_usuario` bigint UNSIGNED DEFAULT NULL,
  `fecha` date NOT NULL,
  `descripcion` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `valor` decimal(12,2) NOT NULL DEFAULT '0.00',
  `estado` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado_anterior` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado_nuevo` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `historial_vehiculo`
--

INSERT INTO `historial_vehiculo` (`id_historial`, `id_vehiculo`, `id_usuario`, `fecha`, `descripcion`, `valor`, `estado`, `estado_anterior`, `estado_nuevo`, `created_at`, `updated_at`) VALUES
(1, 1, 2, '2026-09-24', 'Cambio de estado de vehículo', '0.00', NULL, 'En proceso', NULL, '2026-09-24 21:33:56', '2026-10-09 21:17:20'),
(2, 1, 2, '2026-09-24', 'Compra de repuestos/productos: matrices (x1), pintura (x1)', '77350.00', 'Completada', 'En proceso', 'En proceso', '2026-10-09 21:17:20', '2026-10-09 21:17:20'),
(3, 2, 2, '2026-10-08', 'Compra de repuestos/productos: matrices (x1)', '29750.00', 'Completada', 'Ingresado', 'Ingresado', '2026-10-09 21:17:20', '2026-10-09 21:17:20');

-- --------------------------------------------------------

--
-- Table structure for table `inventario`
--

CREATE TABLE `inventario` (
  `id_inventario` bigint UNSIGNED NOT NULL,
  `id_producto` bigint UNSIGNED NOT NULL,
  `cantidad` int NOT NULL DEFAULT '0',
  `stock_minimo` int NOT NULL DEFAULT '0',
  `ultima_actualizacion` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `inventario`
--

INSERT INTO `inventario` (`id_inventario`, `id_producto`, `cantidad`, `stock_minimo`, `ultima_actualizacion`, `created_at`, `updated_at`) VALUES
(1, 1, 17, 5, '2026-09-24 21:39:53', '2026-09-24 20:25:14', '2026-09-24 21:39:53'),
(2, 2, 25, 5, '2026-10-09 01:23:18', '2026-09-24 20:27:10', '2026-10-09 01:23:18'),
(3, 3, 0, 10, '2026-10-10 00:13:17', '2026-10-10 00:13:17', '2026-10-10 00:13:17');

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` smallint UNSIGNED NOT NULL,
  `reserved_at` int UNSIGNED DEFAULT NULL,
  `available_at` int UNSIGNED NOT NULL,
  `created_at` int UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int UNSIGNED NOT NULL,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(29, '0001_01_01_000001_create_cache_table', 1),
(30, '0001_01_01_000002_create_jobs_table', 1),
(31, '2026_08_11_193738_create_roles_table', 1),
(32, '2026_08_12_000000_create_users_table', 1),
(33, '2026_08_12_194144_create_clientes_table', 1),
(34, '2026_08_12_194145_create_estado_vehiculo_table', 1),
(35, '2026_08_12_194147_create_vehiculos_table', 1),
(36, '2026_08_12_194148_create_vehiculo_fotos_table', 1),
(37, '2026_08_12_194149_create_historial_vehiculo_table', 1),
(38, '2026_08_12_194151_create_servicios_table', 1),
(39, '2026_08_12_194152_create_estados_ot_table', 1),
(40, '2026_08_12_194154_create_ordenes_trabajo_table', 1),
(41, '2026_08_12_194155_create_categorias_productos_table', 1),
(42, '2026_08_12_194157_create_proveedores_table', 1),
(43, '2026_08_12_194158_create_productos_table', 1),
(44, '2026_08_12_194202_create_producto_fotos_table', 1),
(45, '2026_08_12_194204_create_inventario_table', 1),
(46, '2026_08_12_194206_create_orden_servicios_table', 1),
(47, '2026_08_12_194209_create_orden_productos_table', 1),
(48, '2026_08_12_194212_create_cotizaciones_table', 1),
(49, '2026_08_12_194216_create_cotizacion_servicios_table', 1),
(50, '2026_08_12_194218_create_cotizacion_productos_table', 1),
(51, '2026_08_12_194220_create_facturas_table', 1),
(52, '2026_08_12_194222_create_pagos_table', 1),
(53, '2026_08_12_194224_create_citas_table', 1),
(54, '2026_08_12_194228_create_ventas_table', 1),
(55, '2026_08_12_194232_create_detalle_venta_table', 1),
(57, '2026_09_09_142450_create_sessions_table', 2),
(58, '2026_09_24_create_consumo_materiales_table', 3),
(59, '2026_09_24_create_auditoria_inventario_table', 4),
(60, '2026_09_24_create_notificaciones_table', 5),
(61, '2026_09_24_add_usuario_to_historial_vehiculo', 6),
(62, '2026_09_24_add_estado_columns_to_historial_vehiculo', 7),
(63, '2026_09_24_add_id_vehiculo_to_ventas_table', 8),
(64, '2026_09_24_181306_add_id_cotizacion_to_facturas_table', 9),
(65, '2026_12_02_000001_create_consecutivo_facturas_table', 10),
(66, '2026_12_02_000002_allow_factura_generada_notification', 10);

-- --------------------------------------------------------

--
-- Table structure for table `notificaciones`
--

CREATE TABLE `notificaciones` (
  `id_notificacion` bigint UNSIGNED NOT NULL,
  `id_usuario_destinatario` bigint UNSIGNED NOT NULL,
  `id_orden` bigint UNSIGNED DEFAULT NULL,
  `id_vehiculo` bigint UNSIGNED DEFAULT NULL,
  `tipo` enum('estado_orden_cambio','estado_vehiculo_cambio','orden_completada','orden_retrasada','factura_generada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'estado_vehiculo_cambio',
  `titulo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado_anterior` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado_nuevo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `leida` tinyint(1) NOT NULL DEFAULT '0',
  `enviada_por_email` tinyint(1) NOT NULL DEFAULT '0',
  `fecha_envio` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notificaciones`
--

INSERT INTO `notificaciones` (`id_notificacion`, `id_usuario_destinatario`, `id_orden`, `id_vehiculo`, `tipo`, `titulo`, `descripcion`, `estado_anterior`, `estado_nuevo`, `leida`, `enviada_por_email`, `fecha_envio`, `created_at`, `updated_at`) VALUES
(1, 3, 1, 1, 'estado_vehiculo_cambio', 'CDF-345 - Tu vehículo está: ', 'Tu vehículo CDF-345 (toyota corolla) ha cambiado a estado: ', 'Desconocido', NULL, 1, 0, NULL, '2026-09-24 21:33:56', '2026-10-09 18:04:49');

-- --------------------------------------------------------

--
-- Table structure for table `ordenes_trabajo`
--

CREATE TABLE `ordenes_trabajo` (
  `id_orden` bigint UNSIGNED NOT NULL,
  `id_vehiculo` bigint UNSIGNED NOT NULL,
  `id_estado` bigint UNSIGNED NOT NULL,
  `id_usuario` bigint UNSIGNED NOT NULL,
  `fecha_ingreso` date NOT NULL,
  `fecha_salida` date DEFAULT NULL,
  `descripcion_problema` text COLLATE utf8mb4_unicode_ci,
  `diagnostico` text COLLATE utf8mb4_unicode_ci,
  `observaciones` text COLLATE utf8mb4_unicode_ci,
  `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `impuesto` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ordenes_trabajo`
--

INSERT INTO `ordenes_trabajo` (`id_orden`, `id_vehiculo`, `id_estado`, `id_usuario`, `fecha_ingreso`, `fecha_salida`, `descripcion_problema`, `diagnostico`, `observaciones`, `subtotal`, `impuesto`, `total`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 2, '2026-09-24', NULL, '.lu,yfd', NULL, 'ikujtrgwefd', '0.00', '0.00', '0.00', '2026-09-24 20:18:35', '2026-09-24 20:18:35'),
(2, 2, 2, 2, '2026-10-08', NULL, 'fgujhv', NULL, '987tyu', '0.00', '0.00', '0.00', '2026-10-09 01:27:20', '2026-10-09 01:27:20');

-- --------------------------------------------------------

--
-- Table structure for table `orden_productos`
--

CREATE TABLE `orden_productos` (
  `id_orden_producto` bigint UNSIGNED NOT NULL,
  `id_orden` bigint UNSIGNED NOT NULL,
  `id_producto` bigint UNSIGNED NOT NULL,
  `cantidad` int NOT NULL DEFAULT '1',
  `precio_unitario` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orden_servicios`
--

CREATE TABLE `orden_servicios` (
  `id_orden_servicio` bigint UNSIGNED NOT NULL,
  `id_orden` bigint UNSIGNED NOT NULL,
  `id_servicio` bigint UNSIGNED NOT NULL,
  `cantidad` int NOT NULL DEFAULT '1',
  `precio` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pagos`
--

CREATE TABLE `pagos` (
  `id_pago` bigint UNSIGNED NOT NULL,
  `id_factura` bigint UNSIGNED NOT NULL,
  `monto` decimal(12,2) NOT NULL,
  `metodo_pago` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_pago` date NOT NULL,
  `referencia` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observaciones` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pagos`
--

INSERT INTO `pagos` (`id_pago`, `id_factura`, `monto`, `metodo_pago`, `fecha_pago`, `referencia`, `observaciones`, `created_at`, `updated_at`) VALUES
(1, 1, '178500.00', 'En línea', '2026-10-09', 'Pago realizado por cliente', NULL, '2026-10-09 21:17:55', '2026-10-09 21:17:55');

-- --------------------------------------------------------

--
-- Table structure for table `productos`
--

CREATE TABLE `productos` (
  `id_producto` bigint UNSIGNED NOT NULL,
  `id_categoria` bigint UNSIGNED NOT NULL,
  `id_proveedor` bigint UNSIGNED DEFAULT NULL,
  `nombre` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `codigo` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `marca` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unidad_medida` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unidad',
  `precio_compra` decimal(12,2) NOT NULL DEFAULT '0.00',
  `precio_venta` decimal(12,2) NOT NULL DEFAULT '0.00',
  `stock_minimo` int NOT NULL DEFAULT '0',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `productos`
--

INSERT INTO `productos` (`id_producto`, `id_categoria`, `id_proveedor`, `nombre`, `codigo`, `descripcion`, `marca`, `unidad_medida`, `precio_compra`, `precio_venta`, `stock_minimo`, `activo`, `created_at`, `updated_at`) VALUES
(1, 2, 1, 'pintura', '46436343', NULL, 'toyota', '3', '34000.00', '40000.00', 5, 1, '2026-09-24 20:25:13', '2026-09-24 20:25:30'),
(2, 1, 1, 'matrices', '5645363', NULL, 'porsche', 'unidad', '20000.00', '25000.00', 5, 1, '2026-09-24 20:27:09', '2026-09-24 20:27:09'),
(3, 3, NULL, 'tuercas', '3465', 'jyhtgrfetyhtg', 'kjhg', 'unidad', '10000.00', '12000.00', 10, 1, '2026-10-10 00:13:17', '2026-10-10 00:13:17');

-- --------------------------------------------------------

--
-- Table structure for table `producto_fotos`
--

CREATE TABLE `producto_fotos` (
  `id_foto` bigint UNSIGNED NOT NULL,
  `id_producto` bigint UNSIGNED NOT NULL,
  `ruta_foto` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `producto_fotos`
--

INSERT INTO `producto_fotos` (`id_foto`, `id_producto`, `ruta_foto`, `descripcion`, `created_at`, `updated_at`) VALUES
(1, 1, 'productos/v9nWUxPRTAosyil33A4lP7ASo1VimPdRWGEe8JAL.png', NULL, '2026-09-24 20:25:14', '2026-09-24 20:25:14'),
(2, 2, 'productos/8FThud9smZugYIiIydQ8DAjGnRe8egXjenHWPB4H.png', NULL, '2026-09-24 20:27:10', '2026-09-24 20:27:10');

-- --------------------------------------------------------

--
-- Table structure for table `proveedores`
--

CREATE TABLE `proveedores` (
  `id_proveedor` bigint UNSIGNED NOT NULL,
  `nombre` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `documento` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefono` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `correo` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `direccion` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `proveedores`
--

INSERT INTO `proveedores` (`id_proveedor`, `nombre`, `documento`, `telefono`, `correo`, `direccion`, `activo`, `created_at`, `updated_at`) VALUES
(1, 'fabian', '1025534145', '8734521456890', 'probeedor@taller.com', NULL, 1, '2026-09-24 20:24:03', '2026-09-24 20:24:03');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id_rol` bigint UNSIGNED NOT NULL,
  `nombre_rol` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id_rol`, `nombre_rol`, `created_at`, `updated_at`) VALUES
(1, 'Administrador', '2026-09-16 23:06:23', '2026-09-16 23:06:23'),
(2, 'Técnico', '2026-09-16 23:06:23', '2026-09-16 23:06:23'),
(3, 'Cliente', '2026-09-16 23:06:23', '2026-09-16 23:06:23');

-- --------------------------------------------------------

--
-- Table structure for table `servicios`
--

CREATE TABLE `servicios` (
  `id_servicio` bigint UNSIGNED NOT NULL,
  `nombre` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `precio_base` decimal(12,2) NOT NULL DEFAULT '0.00',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `servicios`
--

INSERT INTO `servicios` (`id_servicio`, `nombre`, `descripcion`, `precio_base`, `activo`, `created_at`, `updated_at`) VALUES
(1, 'pintura', 'colocar el color de las paartes que estan lijadas', '340000.00', 1, '2026-09-17 00:14:51', '2026-09-17 00:14:51'),
(2, 'sordadura', 'arreglar lo que se daño', '50000.00', 1, '2026-09-17 00:15:28', '2026-09-17 00:15:28');

-- --------------------------------------------------------

--
-- Table structure for table `usuarios`
--

CREATE TABLE `usuarios` (
  `id_usuario` bigint UNSIGNED NOT NULL,
  `id_rol` bigint UNSIGNED NOT NULL,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `correo` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefono` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `id_rol`, `nombre`, `correo`, `password`, `telefono`, `activo`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 1, 'Admin Taller', 'admin@taller.com', '$2y$12$6FQ2gC9oQ1OG/GkswqKFM.LyyZ6l3mosGbXfLuME3Rsgv/EAWOamu', '3001234567', 1, 'fzXkADjTsNC7zP3L8MtUkHZKv1yhinabVJwxcyh1ssDJew6Rc51TKTOT7VQc', '2026-09-16 23:06:24', '2026-09-16 23:06:24'),
(2, 2, 'Carlos Técnico', 'tecnico@taller.com', '$2y$12$rEaNjXfb0p6Pltto9MbrY.FpglCRgGPNUVRPFxJUwDaD9grWyzR/6', '3109876543', 1, NULL, '2026-09-16 23:06:24', '2026-09-16 23:06:24'),
(3, 3, 'Juan Cliente', 'cliente@taller.com', '$2y$12$du1yxmgPmzYse3iAMggUtuj5OJt7H4HMGSNm6JwH6XiZSzhVGMmSq', '3207654321', 1, 'xnTfVkW19sFqE0LSyoIbkhEcui5FhLy9tABeZWogItzHHHyfMkMUt6U3S7Ps', '2026-09-16 23:06:24', '2026-09-16 23:06:24'),
(4, 1, 'Admin Prueba', 'admin@test.com', '$2y$12$SwQBvCX38oacEiubXNE8yeMpIWacA6bW2T5Kk2ZRY0BUO6kg.NPay', '1234567890', 1, NULL, '2026-09-17 01:09:12', '2026-09-17 01:09:12');

-- --------------------------------------------------------

--
-- Table structure for table `vehiculos`
--

CREATE TABLE `vehiculos` (
  `id_vehiculo` bigint UNSIGNED NOT NULL,
  `id_cliente` bigint UNSIGNED NOT NULL,
  `id_estado` bigint UNSIGNED NOT NULL,
  `placa` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `marca` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `modelo` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `anio` year DEFAULT NULL,
  `color` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tipo` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vin` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observaciones` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vehiculos`
--

INSERT INTO `vehiculos` (`id_vehiculo`, `id_cliente`, `id_estado`, `placa`, `marca`, `modelo`, `anio`, `color`, `tipo`, `vin`, `observaciones`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 'CDF-345', 'toyota', 'corolla', 2014, 'blanco', 'SUV', '242424', NULL, '2026-09-17 00:31:36', '2026-09-24 21:16:38'),
(2, 1, 1, 'CDF-344', 'toyota', 'corolla', 2014, 'blanco', NULL, NULL, NULL, '2026-09-24 19:45:15', '2026-09-24 19:45:15'),
(3, 1, 1, 'CDF-340', 'porsche', 'corolla', 2021, 'blanco', NULL, NULL, NULL, '2026-11-12 21:11:48', '2026-11-12 21:11:48'),
(4, 1, 1, 'CDK-340', 'porsche', 'corolla', 2021, 'blanco', NULL, NULL, NULL, '2026-11-12 21:12:03', '2026-11-12 21:12:03');

-- --------------------------------------------------------

--
-- Table structure for table `vehiculo_fotos`
--

CREATE TABLE `vehiculo_fotos` (
  `id_foto` bigint UNSIGNED NOT NULL,
  `id_vehiculo` bigint UNSIGNED NOT NULL,
  `ruta_foto` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vehiculo_fotos`
--

INSERT INTO `vehiculo_fotos` (`id_foto`, `id_vehiculo`, `ruta_foto`, `descripcion`, `created_at`, `updated_at`) VALUES
(1, 1, 'vehiculos/hqI71C49xXkgNbJtRW4yQgqSctpZs8lndwh7ZfMa.png', NULL, '2026-09-17 21:48:38', '2026-09-17 21:48:38'),
(2, 1, 'vehiculos/0mPy67EMWrBRRR863itaA0Zc53bzfDEYuShzkOKE.png', NULL, '2026-09-17 21:48:40', '2026-09-17 21:48:40'),
(3, 1, 'vehiculos/JPVsCyeQYjRzXPHehYRGKFvFqAW2n84I02u4nZc5.png', NULL, '2026-09-17 21:48:42', '2026-09-17 21:48:42'),
(4, 2, 'vehiculos/vehiculo_2.jpg', 'Foto de prueba - CDF-344', '2026-09-24 20:13:57', '2026-09-24 20:13:57');

-- --------------------------------------------------------

--
-- Table structure for table `ventas`
--

CREATE TABLE `ventas` (
  `id_venta` bigint UNSIGNED NOT NULL,
  `id_cliente` bigint UNSIGNED DEFAULT NULL,
  `id_vehiculo` bigint UNSIGNED DEFAULT NULL,
  `id_usuario` bigint UNSIGNED NOT NULL,
  `fecha` date NOT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `impuesto` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `estado` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Completada',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ventas`
--

INSERT INTO `ventas` (`id_venta`, `id_cliente`, `id_vehiculo`, `id_usuario`, `fecha`, `subtotal`, `impuesto`, `total`, `estado`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, 2, '2026-09-24', '75000.00', '14250.00', '89250.00', 'Completada', '2026-09-24 21:03:20', '2026-09-24 21:03:20'),
(2, 1, 1, 2, '2026-09-24', '65000.00', '12350.00', '77350.00', 'Completada', '2026-09-24 21:39:53', '2026-09-24 21:39:53'),
(3, 1, 2, 2, '2026-10-08', '25000.00', '4750.00', '29750.00', 'Completada', '2026-10-09 01:23:18', '2026-10-09 01:23:18');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `auditoria_inventario`
--
ALTER TABLE `auditoria_inventario`
  ADD PRIMARY KEY (`id_auditoria`),
  ADD KEY `auditoria_inventario_id_usuario_foreign` (`id_usuario`),
  ADD KEY `auditoria_inventario_id_producto_created_at_index` (`id_producto`,`created_at`),
  ADD KEY `auditoria_inventario_tipo_movimiento_created_at_index` (`tipo_movimiento`,`created_at`);

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indexes for table `categorias_productos`
--
ALTER TABLE `categorias_productos`
  ADD PRIMARY KEY (`id_categoria`),
  ADD UNIQUE KEY `categorias_productos_nombre_unique` (`nombre`);

--
-- Indexes for table `citas`
--
ALTER TABLE `citas`
  ADD PRIMARY KEY (`id_cita`),
  ADD KEY `citas_id_cliente_foreign` (`id_cliente`),
  ADD KEY `citas_id_vehiculo_foreign` (`id_vehiculo`),
  ADD KEY `citas_id_usuario_foreign` (`id_usuario`);

--
-- Indexes for table `clientes`
--
ALTER TABLE `clientes`
  ADD PRIMARY KEY (`id_cliente`),
  ADD UNIQUE KEY `clientes_id_usuario_unique` (`id_usuario`),
  ADD UNIQUE KEY `clientes_documento_unique` (`documento`);

--
-- Indexes for table `consecutivo_facturas`
--
ALTER TABLE `consecutivo_facturas`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `consumo_materiales`
--
ALTER TABLE `consumo_materiales`
  ADD PRIMARY KEY (`id_consumo`),
  ADD KEY `consumo_materiales_id_orden_foreign` (`id_orden`),
  ADD KEY `consumo_materiales_id_producto_foreign` (`id_producto`);

--
-- Indexes for table `cotizaciones`
--
ALTER TABLE `cotizaciones`
  ADD PRIMARY KEY (`id_cotizacion`),
  ADD KEY `cotizaciones_id_cliente_foreign` (`id_cliente`),
  ADD KEY `cotizaciones_id_vehiculo_foreign` (`id_vehiculo`),
  ADD KEY `cotizaciones_id_usuario_foreign` (`id_usuario`);

--
-- Indexes for table `cotizacion_productos`
--
ALTER TABLE `cotizacion_productos`
  ADD PRIMARY KEY (`id_cotizacion_producto`),
  ADD KEY `cotizacion_productos_id_cotizacion_foreign` (`id_cotizacion`),
  ADD KEY `cotizacion_productos_id_producto_foreign` (`id_producto`);

--
-- Indexes for table `cotizacion_servicios`
--
ALTER TABLE `cotizacion_servicios`
  ADD PRIMARY KEY (`id_cotizacion_servicio`),
  ADD KEY `cotizacion_servicios_id_cotizacion_foreign` (`id_cotizacion`),
  ADD KEY `cotizacion_servicios_id_servicio_foreign` (`id_servicio`);

--
-- Indexes for table `detalle_venta`
--
ALTER TABLE `detalle_venta`
  ADD PRIMARY KEY (`id_detalle`),
  ADD KEY `detalle_venta_id_venta_foreign` (`id_venta`),
  ADD KEY `detalle_venta_id_producto_foreign` (`id_producto`);

--
-- Indexes for table `estados_ot`
--
ALTER TABLE `estados_ot`
  ADD PRIMARY KEY (`id_estado`),
  ADD UNIQUE KEY `estados_ot_nombre_unique` (`nombre`);

--
-- Indexes for table `estado_vehiculo`
--
ALTER TABLE `estado_vehiculo`
  ADD PRIMARY KEY (`id_estado`),
  ADD UNIQUE KEY `estado_vehiculo_nombre_estado_unique` (`nombre_estado`);

--
-- Indexes for table `facturas`
--
ALTER TABLE `facturas`
  ADD PRIMARY KEY (`id_factura`),
  ADD UNIQUE KEY `facturas_numero_factura_unique` (`numero_factura`),
  ADD KEY `facturas_id_cliente_foreign` (`id_cliente`),
  ADD KEY `facturas_id_orden_foreign` (`id_orden`),
  ADD KEY `facturas_id_cotizacion_foreign` (`id_cotizacion`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  ADD KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`);

--
-- Indexes for table `historial_vehiculo`
--
ALTER TABLE `historial_vehiculo`
  ADD PRIMARY KEY (`id_historial`),
  ADD KEY `historial_vehiculo_id_vehiculo_foreign` (`id_vehiculo`),
  ADD KEY `historial_vehiculo_id_usuario_foreign` (`id_usuario`);

--
-- Indexes for table `inventario`
--
ALTER TABLE `inventario`
  ADD PRIMARY KEY (`id_inventario`),
  ADD UNIQUE KEY `inventario_id_producto_unique` (`id_producto`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notificaciones`
--
ALTER TABLE `notificaciones`
  ADD PRIMARY KEY (`id_notificacion`),
  ADD KEY `notificaciones_id_vehiculo_foreign` (`id_vehiculo`),
  ADD KEY `notificaciones_id_usuario_destinatario_leida_index` (`id_usuario_destinatario`,`leida`),
  ADD KEY `notificaciones_id_orden_tipo_index` (`id_orden`,`tipo`),
  ADD KEY `notificaciones_created_at_index` (`created_at`);

--
-- Indexes for table `ordenes_trabajo`
--
ALTER TABLE `ordenes_trabajo`
  ADD PRIMARY KEY (`id_orden`),
  ADD KEY `ordenes_trabajo_id_vehiculo_foreign` (`id_vehiculo`),
  ADD KEY `ordenes_trabajo_id_estado_foreign` (`id_estado`),
  ADD KEY `ordenes_trabajo_id_usuario_foreign` (`id_usuario`);

--
-- Indexes for table `orden_productos`
--
ALTER TABLE `orden_productos`
  ADD PRIMARY KEY (`id_orden_producto`),
  ADD KEY `orden_productos_id_orden_foreign` (`id_orden`),
  ADD KEY `orden_productos_id_producto_foreign` (`id_producto`);

--
-- Indexes for table `orden_servicios`
--
ALTER TABLE `orden_servicios`
  ADD PRIMARY KEY (`id_orden_servicio`),
  ADD KEY `orden_servicios_id_orden_foreign` (`id_orden`),
  ADD KEY `orden_servicios_id_servicio_foreign` (`id_servicio`);

--
-- Indexes for table `pagos`
--
ALTER TABLE `pagos`
  ADD PRIMARY KEY (`id_pago`),
  ADD KEY `pagos_id_factura_foreign` (`id_factura`);

--
-- Indexes for table `productos`
--
ALTER TABLE `productos`
  ADD PRIMARY KEY (`id_producto`),
  ADD UNIQUE KEY `productos_codigo_unique` (`codigo`),
  ADD KEY `productos_id_categoria_foreign` (`id_categoria`),
  ADD KEY `productos_id_proveedor_foreign` (`id_proveedor`);

--
-- Indexes for table `producto_fotos`
--
ALTER TABLE `producto_fotos`
  ADD PRIMARY KEY (`id_foto`),
  ADD KEY `producto_fotos_id_producto_foreign` (`id_producto`);

--
-- Indexes for table `proveedores`
--
ALTER TABLE `proveedores`
  ADD PRIMARY KEY (`id_proveedor`),
  ADD UNIQUE KEY `proveedores_documento_unique` (`documento`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id_rol`),
  ADD UNIQUE KEY `roles_nombre_rol_unique` (`nombre_rol`);

--
-- Indexes for table `servicios`
--
ALTER TABLE `servicios`
  ADD PRIMARY KEY (`id_servicio`);

--
-- Indexes for table `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `usuarios_correo_unique` (`correo`),
  ADD KEY `usuarios_id_rol_foreign` (`id_rol`);

--
-- Indexes for table `vehiculos`
--
ALTER TABLE `vehiculos`
  ADD PRIMARY KEY (`id_vehiculo`),
  ADD UNIQUE KEY `vehiculos_placa_unique` (`placa`),
  ADD KEY `vehiculos_id_cliente_foreign` (`id_cliente`),
  ADD KEY `vehiculos_id_estado_foreign` (`id_estado`);

--
-- Indexes for table `vehiculo_fotos`
--
ALTER TABLE `vehiculo_fotos`
  ADD PRIMARY KEY (`id_foto`),
  ADD KEY `vehiculo_fotos_id_vehiculo_foreign` (`id_vehiculo`);

--
-- Indexes for table `ventas`
--
ALTER TABLE `ventas`
  ADD PRIMARY KEY (`id_venta`),
  ADD KEY `ventas_id_cliente_foreign` (`id_cliente`),
  ADD KEY `ventas_id_usuario_foreign` (`id_usuario`),
  ADD KEY `ventas_id_vehiculo_foreign` (`id_vehiculo`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `auditoria_inventario`
--
ALTER TABLE `auditoria_inventario`
  MODIFY `id_auditoria` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `categorias_productos`
--
ALTER TABLE `categorias_productos`
  MODIFY `id_categoria` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `citas`
--
ALTER TABLE `citas`
  MODIFY `id_cita` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `clientes`
--
ALTER TABLE `clientes`
  MODIFY `id_cliente` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `consumo_materiales`
--
ALTER TABLE `consumo_materiales`
  MODIFY `id_consumo` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cotizaciones`
--
ALTER TABLE `cotizaciones`
  MODIFY `id_cotizacion` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cotizacion_productos`
--
ALTER TABLE `cotizacion_productos`
  MODIFY `id_cotizacion_producto` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cotizacion_servicios`
--
ALTER TABLE `cotizacion_servicios`
  MODIFY `id_cotizacion_servicio` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `detalle_venta`
--
ALTER TABLE `detalle_venta`
  MODIFY `id_detalle` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `estados_ot`
--
ALTER TABLE `estados_ot`
  MODIFY `id_estado` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `estado_vehiculo`
--
ALTER TABLE `estado_vehiculo`
  MODIFY `id_estado` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `facturas`
--
ALTER TABLE `facturas`
  MODIFY `id_factura` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `historial_vehiculo`
--
ALTER TABLE `historial_vehiculo`
  MODIFY `id_historial` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `inventario`
--
ALTER TABLE `inventario`
  MODIFY `id_inventario` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=67;

--
-- AUTO_INCREMENT for table `notificaciones`
--
ALTER TABLE `notificaciones`
  MODIFY `id_notificacion` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `ordenes_trabajo`
--
ALTER TABLE `ordenes_trabajo`
  MODIFY `id_orden` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `orden_productos`
--
ALTER TABLE `orden_productos`
  MODIFY `id_orden_producto` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orden_servicios`
--
ALTER TABLE `orden_servicios`
  MODIFY `id_orden_servicio` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pagos`
--
ALTER TABLE `pagos`
  MODIFY `id_pago` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `productos`
--
ALTER TABLE `productos`
  MODIFY `id_producto` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `producto_fotos`
--
ALTER TABLE `producto_fotos`
  MODIFY `id_foto` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `proveedores`
--
ALTER TABLE `proveedores`
  MODIFY `id_proveedor` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id_rol` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `servicios`
--
ALTER TABLE `servicios`
  MODIFY `id_servicio` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `vehiculos`
--
ALTER TABLE `vehiculos`
  MODIFY `id_vehiculo` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `vehiculo_fotos`
--
ALTER TABLE `vehiculo_fotos`
  MODIFY `id_foto` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `ventas`
--
ALTER TABLE `ventas`
  MODIFY `id_venta` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `auditoria_inventario`
--
ALTER TABLE `auditoria_inventario`
  ADD CONSTRAINT `auditoria_inventario_id_producto_foreign` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON DELETE RESTRICT,
  ADD CONSTRAINT `auditoria_inventario_id_usuario_foreign` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL;

--
-- Constraints for table `citas`
--
ALTER TABLE `citas`
  ADD CONSTRAINT `citas_id_cliente_foreign` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id_cliente`) ON DELETE CASCADE,
  ADD CONSTRAINT `citas_id_usuario_foreign` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL,
  ADD CONSTRAINT `citas_id_vehiculo_foreign` FOREIGN KEY (`id_vehiculo`) REFERENCES `vehiculos` (`id_vehiculo`) ON DELETE CASCADE;

--
-- Constraints for table `clientes`
--
ALTER TABLE `clientes`
  ADD CONSTRAINT `clientes_id_usuario_foreign` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE;

--
-- Constraints for table `consumo_materiales`
--
ALTER TABLE `consumo_materiales`
  ADD CONSTRAINT `consumo_materiales_id_orden_foreign` FOREIGN KEY (`id_orden`) REFERENCES `ordenes_trabajo` (`id_orden`) ON DELETE CASCADE,
  ADD CONSTRAINT `consumo_materiales_id_producto_foreign` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON DELETE RESTRICT;

--
-- Constraints for table `cotizaciones`
--
ALTER TABLE `cotizaciones`
  ADD CONSTRAINT `cotizaciones_id_cliente_foreign` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id_cliente`) ON DELETE RESTRICT,
  ADD CONSTRAINT `cotizaciones_id_usuario_foreign` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE RESTRICT,
  ADD CONSTRAINT `cotizaciones_id_vehiculo_foreign` FOREIGN KEY (`id_vehiculo`) REFERENCES `vehiculos` (`id_vehiculo`) ON DELETE SET NULL;

--
-- Constraints for table `cotizacion_productos`
--
ALTER TABLE `cotizacion_productos`
  ADD CONSTRAINT `cotizacion_productos_id_cotizacion_foreign` FOREIGN KEY (`id_cotizacion`) REFERENCES `cotizaciones` (`id_cotizacion`) ON DELETE CASCADE,
  ADD CONSTRAINT `cotizacion_productos_id_producto_foreign` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON DELETE RESTRICT;

--
-- Constraints for table `cotizacion_servicios`
--
ALTER TABLE `cotizacion_servicios`
  ADD CONSTRAINT `cotizacion_servicios_id_cotizacion_foreign` FOREIGN KEY (`id_cotizacion`) REFERENCES `cotizaciones` (`id_cotizacion`) ON DELETE CASCADE,
  ADD CONSTRAINT `cotizacion_servicios_id_servicio_foreign` FOREIGN KEY (`id_servicio`) REFERENCES `servicios` (`id_servicio`) ON DELETE RESTRICT;

--
-- Constraints for table `detalle_venta`
--
ALTER TABLE `detalle_venta`
  ADD CONSTRAINT `detalle_venta_id_producto_foreign` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON DELETE RESTRICT,
  ADD CONSTRAINT `detalle_venta_id_venta_foreign` FOREIGN KEY (`id_venta`) REFERENCES `ventas` (`id_venta`) ON DELETE CASCADE;

--
-- Constraints for table `facturas`
--
ALTER TABLE `facturas`
  ADD CONSTRAINT `facturas_id_cliente_foreign` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id_cliente`) ON DELETE RESTRICT,
  ADD CONSTRAINT `facturas_id_cotizacion_foreign` FOREIGN KEY (`id_cotizacion`) REFERENCES `cotizaciones` (`id_cotizacion`) ON DELETE SET NULL,
  ADD CONSTRAINT `facturas_id_orden_foreign` FOREIGN KEY (`id_orden`) REFERENCES `ordenes_trabajo` (`id_orden`) ON DELETE SET NULL;

--
-- Constraints for table `historial_vehiculo`
--
ALTER TABLE `historial_vehiculo`
  ADD CONSTRAINT `historial_vehiculo_id_usuario_foreign` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL,
  ADD CONSTRAINT `historial_vehiculo_id_vehiculo_foreign` FOREIGN KEY (`id_vehiculo`) REFERENCES `vehiculos` (`id_vehiculo`) ON DELETE CASCADE;

--
-- Constraints for table `inventario`
--
ALTER TABLE `inventario`
  ADD CONSTRAINT `inventario_id_producto_foreign` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON DELETE CASCADE;

--
-- Constraints for table `notificaciones`
--
ALTER TABLE `notificaciones`
  ADD CONSTRAINT `notificaciones_id_orden_foreign` FOREIGN KEY (`id_orden`) REFERENCES `ordenes_trabajo` (`id_orden`) ON DELETE SET NULL,
  ADD CONSTRAINT `notificaciones_id_usuario_destinatario_foreign` FOREIGN KEY (`id_usuario_destinatario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE,
  ADD CONSTRAINT `notificaciones_id_vehiculo_foreign` FOREIGN KEY (`id_vehiculo`) REFERENCES `vehiculos` (`id_vehiculo`) ON DELETE SET NULL;

--
-- Constraints for table `ordenes_trabajo`
--
ALTER TABLE `ordenes_trabajo`
  ADD CONSTRAINT `ordenes_trabajo_id_estado_foreign` FOREIGN KEY (`id_estado`) REFERENCES `estados_ot` (`id_estado`) ON DELETE RESTRICT,
  ADD CONSTRAINT `ordenes_trabajo_id_usuario_foreign` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE RESTRICT,
  ADD CONSTRAINT `ordenes_trabajo_id_vehiculo_foreign` FOREIGN KEY (`id_vehiculo`) REFERENCES `vehiculos` (`id_vehiculo`) ON DELETE RESTRICT;

--
-- Constraints for table `orden_productos`
--
ALTER TABLE `orden_productos`
  ADD CONSTRAINT `orden_productos_id_orden_foreign` FOREIGN KEY (`id_orden`) REFERENCES `ordenes_trabajo` (`id_orden`) ON DELETE CASCADE,
  ADD CONSTRAINT `orden_productos_id_producto_foreign` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON DELETE RESTRICT;

--
-- Constraints for table `orden_servicios`
--
ALTER TABLE `orden_servicios`
  ADD CONSTRAINT `orden_servicios_id_orden_foreign` FOREIGN KEY (`id_orden`) REFERENCES `ordenes_trabajo` (`id_orden`) ON DELETE CASCADE,
  ADD CONSTRAINT `orden_servicios_id_servicio_foreign` FOREIGN KEY (`id_servicio`) REFERENCES `servicios` (`id_servicio`) ON DELETE RESTRICT;

--
-- Constraints for table `pagos`
--
ALTER TABLE `pagos`
  ADD CONSTRAINT `pagos_id_factura_foreign` FOREIGN KEY (`id_factura`) REFERENCES `facturas` (`id_factura`) ON DELETE CASCADE;

--
-- Constraints for table `productos`
--
ALTER TABLE `productos`
  ADD CONSTRAINT `productos_id_categoria_foreign` FOREIGN KEY (`id_categoria`) REFERENCES `categorias_productos` (`id_categoria`) ON DELETE RESTRICT,
  ADD CONSTRAINT `productos_id_proveedor_foreign` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedores` (`id_proveedor`) ON DELETE SET NULL;

--
-- Constraints for table `producto_fotos`
--
ALTER TABLE `producto_fotos`
  ADD CONSTRAINT `producto_fotos_id_producto_foreign` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON DELETE CASCADE;

--
-- Constraints for table `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `usuarios_id_rol_foreign` FOREIGN KEY (`id_rol`) REFERENCES `roles` (`id_rol`) ON DELETE RESTRICT;

--
-- Constraints for table `vehiculos`
--
ALTER TABLE `vehiculos`
  ADD CONSTRAINT `vehiculos_id_cliente_foreign` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id_cliente`) ON DELETE CASCADE,
  ADD CONSTRAINT `vehiculos_id_estado_foreign` FOREIGN KEY (`id_estado`) REFERENCES `estado_vehiculo` (`id_estado`) ON DELETE RESTRICT;

--
-- Constraints for table `vehiculo_fotos`
--
ALTER TABLE `vehiculo_fotos`
  ADD CONSTRAINT `vehiculo_fotos_id_vehiculo_foreign` FOREIGN KEY (`id_vehiculo`) REFERENCES `vehiculos` (`id_vehiculo`) ON DELETE CASCADE;

--
-- Constraints for table `ventas`
--
ALTER TABLE `ventas`
  ADD CONSTRAINT `ventas_id_cliente_foreign` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id_cliente`) ON DELETE SET NULL,
  ADD CONSTRAINT `ventas_id_usuario_foreign` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE RESTRICT,
  ADD CONSTRAINT `ventas_id_vehiculo_foreign` FOREIGN KEY (`id_vehiculo`) REFERENCES `vehiculos` (`id_vehiculo`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
