-- POS System Pro - esquema unificado para instalaciones nuevas
-- Motor: MySQL 5.7+ / MariaDB compatible
-- Uso: mysql -u root -p < puntodeventa.sql

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

CREATE DATABASE IF NOT EXISTS `puntodeventa`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `puntodeventa`;
START TRANSACTION;

CREATE TABLE IF NOT EXISTS `abonos_proveedores` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_factura` int(11) NOT NULL,
  `monto_abono_usd` decimal(15,2) NOT NULL DEFAULT '0.00',
  `monto_abono_bs` decimal(15,2) NOT NULL DEFAULT '0.00',
  `tasa_cambio` decimal(15,2) NOT NULL DEFAULT '1.00',
  `metodo_pago` varchar(50) NOT NULL,
  `nota` text,
  `fecha_abono` datetime NOT NULL,
  `usuario` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_factura` (`id_factura`),
  CONSTRAINT `abonos_proveedores_ibfk_1` FOREIGN KEY (`id_factura`) REFERENCES `facturas_proveedores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `aperturas_caja` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `monto_bs` double DEFAULT '0',
  `monto_usd` double DEFAULT '0',
  `fecha_apertura` datetime DEFAULT CURRENT_TIMESTAMP,
  `fecha_cierre` datetime DEFAULT NULL,
  `estatus` enum('Abierta','Cerrada') DEFAULT 'Abierta',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `auditoria` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario` varchar(100) NOT NULL,
  `accion` varchar(255) NOT NULL,
  `detalles` text,
  `fecha_hora` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cajas_apertura` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) DEFAULT NULL,
  `monto_inicial_bs` decimal(10,2) DEFAULT NULL,
  `fecha_apertura` datetime DEFAULT CURRENT_TIMESTAMP,
  `estatus` enum('abierta','cerrada') DEFAULT 'abierta',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `clientes_credito` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `cedula_rif` varchar(20) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `direccion` text,
  `limite_credito` decimal(10,2) DEFAULT '0.00',
  `deuda_actual` decimal(10,2) DEFAULT '0.00',
  `fecha_registro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cedula_rif` (`cedula_rif`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `compras_proveedores` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_proveedor` int(11) DEFAULT NULL,
  `nro_factura` varchar(50) NOT NULL,
  `total_compra` decimal(10,2) DEFAULT NULL,
  `fecha_compra` date DEFAULT NULL,
  `estado` varchar(20) DEFAULT 'PROCESADA',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `configuracion` (
  `id` int(1) NOT NULL,
  `nombre_negocio` varchar(100) NOT NULL DEFAULT 'Mi negocio',
  `rif` varchar(20) NOT NULL DEFAULT '',
  `direccion` text,
  `mensaje_ticket` varchar(255) DEFAULT '*** Gracias por su compra ***',
  `tasa_dolar` decimal(10,2) NOT NULL DEFAULT '1.00',
  `moneda_simbolo` varchar(5) DEFAULT '$',
  `mensaje_factura` text,
  `puerto_impresora` varchar(100) DEFAULT NULL,
  `tipo_lector` varchar(50) DEFAULT 'teclado',
  `puerto_lector` varchar(50) DEFAULT NULL,
  `gaveta` varchar(50) DEFAULT 'impresora',
  `impuesto_iva` decimal(5,2) DEFAULT '16.00',
  `impuesto_igtf` decimal(5,2) DEFAULT '3.00',
  `usar_iva` tinyint(1) DEFAULT '1',
  `usar_igtf` tinyint(1) DEFAULT '0',
  `whatsapp_telefono` varchar(20) DEFAULT NULL,
  `whatsapp_api_key` varchar(255) DEFAULT NULL,
  `tasa_automatica` tinyint(1) NOT NULL DEFAULT '0',
  `tasa_manual` decimal(10,2) DEFAULT NULL,
  `tasa_dolar_api` decimal(10,8) DEFAULT NULL,
  `tasa_fecha_actualizacion` datetime DEFAULT NULL,
  `tasa_fuente` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `configuracion` (
  `id`, `nombre_negocio`, `rif`, `direccion`, `mensaje_ticket`, `tasa_dolar`,
  `moneda_simbolo`, `mensaje_factura`, `tipo_lector`, `gaveta`, `impuesto_iva`,
  `impuesto_igtf`, `usar_iva`, `usar_igtf`, `tasa_automatica`, `tasa_manual`
) VALUES (
  1, 'Mi negocio', '', NULL, '*** Gracias por su compra ***', 1.00,
  '$', NULL, 'teclado', 'impresora', 16.00, 3.00, 1, 0, 0, 1.00
) ON DUPLICATE KEY UPDATE `id` = `id`;

CREATE TABLE IF NOT EXISTS `configuracion_pagomovil` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `banco` varchar(100) NOT NULL,
  `telefono` varchar(20) NOT NULL,
  `cedula_rif` varchar(20) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `departamentos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `detalles_pagos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_factura` int(11) NOT NULL,
  `metodo_pago` enum('Pago Móvil','Punto de Venta','Efectivo','Divisa') NOT NULL,
  `referencia` varchar(50) DEFAULT NULL,
  `monto_usd` decimal(10,2) DEFAULT NULL,
  `monto_bs` decimal(15,2) DEFAULT NULL,
  `fecha` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `detalle_compras` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_compra` int(11) DEFAULT NULL,
  `id_producto` int(11) DEFAULT NULL,
  `cantidad` decimal(10,3) DEFAULT NULL,
  `costo_unitario` decimal(10,2) DEFAULT NULL,
  `total_linea` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `detalle_ventas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_venta` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `cantidad` decimal(10,3) DEFAULT NULL,
  `precio` double NOT NULL,
  `descuento` decimal(5,2) DEFAULT '0.00',
  PRIMARY KEY (`id`),
  KEY `id_venta` (`id_venta`),
  CONSTRAINT `fk_detalle_factura` FOREIGN KEY (`id_venta`) REFERENCES `ventas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `facturas_estaticas_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_venta` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `descripcion` varchar(255) NOT NULL,
  `cantidad` decimal(10,2) NOT NULL,
  `precio_usd` decimal(10,2) NOT NULL,
  `precio_bs` decimal(10,2) NOT NULL,
  `total_linea_bs` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_venta` (`id_venta`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `facturas_proveedores` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_proveedor` int(11) NOT NULL,
  `numero_factura` varchar(50) NOT NULL,
  `descripcion_mercancia` text NOT NULL,
  `monto_total` decimal(15,2) NOT NULL DEFAULT '0.00',
  `saldo_pendiente` decimal(15,2) NOT NULL DEFAULT '0.00',
  `estado` enum('Pendiente','Abonada','Pagada') NOT NULL DEFAULT 'Pendiente',
  `archivo_factura` varchar(255) DEFAULT NULL,
  `fecha_factura` date NOT NULL,
  `fecha_registro` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_proveedor` (`id_proveedor`),
  CONSTRAINT `facturas_proveedores_ibfk_1` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `gastos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `descripcion` varchar(200) DEFAULT NULL,
  `monto_usd` decimal(10,2) DEFAULT NULL,
  `monto_bs` decimal(10,2) DEFAULT NULL,
  `fecha` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `historial_abonos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_cliente` int(11) DEFAULT NULL,
  `monto_abonado` decimal(10,2) DEFAULT NULL,
  `fecha_pago` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `id_cliente` (`id_cliente`),
  CONSTRAINT `historial_abonos_ibfk_1` FOREIGN KEY (`id_cliente`) REFERENCES `clientes_credito` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `historial_movimientos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_producto` int(11) DEFAULT NULL,
  `tipo_movimiento` varchar(50) DEFAULT NULL,
  `cantidad` int(11) DEFAULT NULL,
  `detalle` text,
  `usuario` varchar(100) DEFAULT NULL,
  `fecha` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `historial_pagomovil` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_venta` int(11) DEFAULT NULL,
  `banco_emisor` varchar(100) NOT NULL,
  `referencia` varchar(50) NOT NULL,
  `monto_bs` decimal(10,2) NOT NULL,
  `monto_usd` decimal(10,2) NOT NULL,
  `fecha` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `historial_stock` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_producto` int(11) DEFAULT NULL,
  `descripcion_producto` varchar(255) DEFAULT NULL,
  `tipo_movimiento` enum('entrada','salida','ajuste') DEFAULT NULL,
  `cantidad_movida` int(11) DEFAULT NULL,
  `stock_anterior` int(11) DEFAULT NULL,
  `stock_nuevo` int(11) DEFAULT NULL,
  `usuario` varchar(100) DEFAULT NULL,
  `fecha_hora` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `licencia` (
  `id` int(11) NOT NOT DEFAULT '1',
  `codigo_licencia` varchar(255) NOT NULL DEFAULT '',
  `fecha_vencimiento` date NOT NULL DEFAULT '1970-01-01',
  `estado` enum('Activo','Expirado','Bloqueado') DEFAULT 'Bloqueado',
  `servidor_id` varchar(255) DEFAULT NULL,
  `ultimo_uso` date DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `licencia` (`id`, `codigo_licencia`, `fecha_vencimiento`, `estado`, `servidor_id`, `ultimo_uso`)
VALUES (1, '', '1970-01-01', 'Bloqueado', NULL, NULL)
ON DUPLICATE KEY UPDATE `id` = `id`;

CREATE TABLE IF NOT EXISTS `metodos_pago` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL,
  `valor_option` varchar(50) NOT NULL,
  `icono` varchar(20) DEFAULT '',
  `activo` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `metodos_pago` (`id`, `nombre`, `valor_option`, `icono`, `activo`) VALUES
(1, 'Pago Móvil', 'Pago Móvil', '📱', 1),
(2, 'Efectivo Bs.', 'Efectivo Bs.', '💸', 1),
(3, 'Dolares $', 'Efectivo $', '💵', 1),
(4, 'Punto de Venta', 'Punto', '💳', 1),
(5, 'Cashea', 'Cashea', '✨', 1),
(6, 'Pagos Múltiples', 'Multiple', '📑', 1),
(7, 'Crédito de Cliente', 'Crédito', '💳', 1),
(8, 'BioPago', 'BioPago', '👆', 1);

CREATE TABLE IF NOT EXISTS `pagos_credito` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_venta` int(11) NOT NULL,
  `monto` decimal(10,2) NOT NULL,
  `fecha` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pagos_ventas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_venta` int(11) DEFAULT NULL,
  `metodo_pago` varchar(50) DEFAULT NULL,
  `monto_usd` decimal(10,2) DEFAULT NULL,
  `monto_bs` decimal(10,2) DEFAULT NULL,
  `tasa_pago` decimal(10,2) DEFAULT NULL,
  `fecha` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_venta` (`id_venta`),
  CONSTRAINT `pagos_ventas_ibfk_1` FOREIGN KEY (`id_venta`) REFERENCES `ventas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `plan_respaldos` (
  `id` tinyint(3) unsigned NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `frecuencia` enum('diario','semanal','mensual') NOT NULL DEFAULT 'semanal',
  `ultimo_respaldo` datetime DEFAULT NULL,
  `actualizado_en` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `plan_respaldos` (`id`, `activo`, `frecuencia`) VALUES (1, 1, 'semanal');

CREATE TABLE IF NOT EXISTS `productos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `codigo_barras` varchar(50) DEFAULT NULL,
  `nombre` varchar(100) NOT NULL,
  `precio_costo` decimal(10,2) DEFAULT NULL,
  `precio` double NOT NULL,
  `stock` decimal(10,3) DEFAULT '0.000',
  `tipo_venta` enum('unidad','granel','paquete') DEFAULT 'unidad',
  `unidad_medida` varchar(10) DEFAULT 'Unid',
  `id_departamento` int(11) DEFAULT NULL,
  `usa_inventario` tinyint(1) DEFAULT '1',
  `moneda` varchar(5) DEFAULT 'USD',
  `moneda_base` varchar(10) DEFAULT NULL,
  `precio_mayor` decimal(10,2) DEFAULT '0.00',
  `cantidad_mayor` int(11) DEFAULT '0',
  `precio_bulto` decimal(10,2) DEFAULT '0.00',
  `cantidad_bulto` int(11) DEFAULT '0',
  `id_proveedor` int(11) DEFAULT NULL,
  `usa_parametros_fiscales` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo_barras` (`codigo_barras`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `proveedores` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_empresa` varchar(150) NOT NULL,
  `rif_cedula` varchar(50) DEFAULT NULL,
  `telefono` varchar(50) DEFAULT NULL,
  `direccion` text,
  `fecha_registro` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `registro_pago_movil` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_venta` int(11) NOT NULL,
  `banco_origen` varchar(100) NOT NULL,
  `referencia` varchar(50) NOT NULL,
  `monto_bs` decimal(12,2) NOT NULL,
  `usuario` varchar(50) NOT NULL,
  `fecha` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `turnos_caja` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario` varchar(50) NOT NULL,
  `fecha_apertura` datetime NOT NULL,
  `fecha_cierre` datetime DEFAULT NULL,
  `fondo_usd` decimal(10,2) NOT NULL,
  `fondo_bs` decimal(10,2) NOT NULL,
  `estado` enum('Abierto','Cerrado') DEFAULT 'Abierto',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nombre` varchar(100) DEFAULT NULL,
  `rol` enum('Admin','Cajero') DEFAULT 'Cajero',
  `fecha_creacion` datetime DEFAULT CURRENT_TIMESTAMP,
  `p_pos` tinyint(1) DEFAULT '1',
  `p_inventario` tinyint(1) DEFAULT '0',
  `p_facturas` tinyint(1) DEFAULT '0',
  `p_corte` tinyint(1) DEFAULT '0',
  `p_config` tinyint(1) DEFAULT '0',
  `permisos` text,
  `estado` varchar(20) DEFAULT 'Activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Usuario temporal para el primer acceso. Cámbielo inmediatamente después de instalar.
INSERT IGNORE INTO `usuarios`
  (`id`, `username`, `password`, `nombre`, `rol`, `p_pos`, `p_inventario`, `p_facturas`, `p_corte`, `p_config`, `estado`)
VALUES
  (1, 'admin', 'Cambiar123!', 'Administrador', 'Admin', 1, 1, 1, 1, 1, 'Activo');

CREATE TABLE IF NOT EXISTS `ventas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cliente` varchar(255) NOT NULL DEFAULT 'Público General',
  `id_cliente` int(11) DEFAULT NULL,
  `total` decimal(10,2) NOT NULL,
  `fecha` datetime NOT NULL,
  `estado` enum('PAGADA','ANULADA') NOT NULL DEFAULT 'PAGADA',
  `metodo_pago` varchar(50) DEFAULT 'Efectivo',
  `cashea_recargo` decimal(10,2) DEFAULT '0.00',
  `cashea_inicial` decimal(10,2) DEFAULT '0.00',
  `cashea_financiado_usd` decimal(10,2) DEFAULT '0.00',
  `cashea_metodo_inicial` varchar(50) DEFAULT NULL,
  `pago_efectivo_usd` decimal(10,2) DEFAULT '0.00',
  `usuario` varchar(100) DEFAULT NULL,
  `tasa_momento` decimal(10,2) DEFAULT NULL,
  `pagada` tinyint(1) NOT NULL DEFAULT '0',
  `pago_punto_bs` decimal(10,2) DEFAULT '0.00',
  `pago_efectivo_bs` decimal(10,2) DEFAULT '0.00',
  `pago_movil_bs` decimal(10,2) DEFAULT '0.00',
  `pago_biopago_bs` decimal(10,2) DEFAULT '0.00',
  `cambio_bs` decimal(10,2) DEFAULT '0.00',
  `cambio_usd` decimal(10,2) DEFAULT '0.00',
  `cashea_recargo_usd` decimal(10,2) DEFAULT '0.00',
  `cashea_inicial_usd` decimal(10,2) DEFAULT '0.00',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ventas_cashea` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_venta` int(11) NOT NULL,
  `monto_recargo` decimal(10,2) NOT NULL DEFAULT '0.00',
  `monto_inicial` decimal(10,2) NOT NULL DEFAULT '0.00',
  `monto_financiado` decimal(10,2) NOT NULL DEFAULT '0.00',
  `fecha_registro` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_venta` (`id_venta`),
  CONSTRAINT `ventas_cashea_ibfk_1` FOREIGN KEY (`id_venta`) REFERENCES `ventas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ventas_pagos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_venta` int(11) NOT NULL,
  `metodo_pago` varchar(50) NOT NULL,
  `monto_usd` decimal(10,2) DEFAULT '0.00',
  `monto_bs` decimal(10,2) DEFAULT '0.00',
  `vuelto_usd` decimal(10,2) DEFAULT '0.00',
  `vuelto_bs` decimal(10,2) DEFAULT '0.00',
  PRIMARY KEY (`id`),
  KEY `id_venta` (`id_venta`),
  CONSTRAINT `ventas_pagos_ibfk_1` FOREIGN KEY (`id_venta`) REFERENCES `ventas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
COMMIT;

SELECT 'Esquema POS System Pro instalado correctamente.' AS resultado;
