SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

CREATE DATABASE IF NOT EXISTS `bike_store` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `bike_store`;

CREATE TABLE `categorias` (
  `category_id` int(11) NOT NULL,
  `descripcion` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `categorias` (`category_id`, `descripcion`) VALUES
(1, 'Monteñeras'),
(2, 'Accesorios'),
(3, 'Senderismo');

CREATE TABLE `productos` (
  `product_id` int(11) NOT NULL,
  `product_name` varchar(250) NOT NULL,
  `foto` varchar(250) DEFAULT NULL,
  `model_year` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `category_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `productos` (`product_id`, `product_name`, `foto`, `model_year`, `price`, `category_id`) VALUES
(1, 'Trek 820 - 2017', NULL, 2017, 380.00, 1),
(3, 'Trek Fuel EX 8 29 - 2017', NULL, 2017, 380.00, 1),
(4, 'bici azil', '1760111559_Bicy-PNG-Image.png', 2000, 1500.00, 1),
(6, 'bicicleta carbón blanco ', '1760371258_BENELLI_PRO_CARBON_BLANCO_ROJO04-1024x576-1607355318.png', 2012, 2500.00, 1);

CREATE TABLE `usuarios` (
  `user_id` int(11) NOT NULL,
  `usuario` varchar(50) NOT NULL,
  `password` varchar(250) NOT NULL,
  `email` varchar(250) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `usuarios` (`user_id`, `usuario`, `password`, `email`) VALUES
(1, 'jefer', '123456789', 'ciroayma@gmail.com');

ALTER TABLE `categorias`
  ADD PRIMARY KEY (`category_id`);

ALTER TABLE `productos`
  ADD PRIMARY KEY (`product_id`),
  ADD KEY `category_id` (`category_id`);

ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `usuario` (`usuario`);

ALTER TABLE `categorias`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

ALTER TABLE `productos`
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

ALTER TABLE `usuarios`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

ALTER TABLE `productos`
  ADD CONSTRAINT `productos_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categorias` (`category_id`);

COMMIT;