-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 02, 2025 at 05:32 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `myrestaurant`
--

-- --------------------------------------------------------

--
-- Table structure for table `menu_items`
--

CREATE TABLE `menu_items` (
  `item_id` int(11) NOT NULL,
  `item_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(8,2) NOT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `is_available` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `item_category` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `menu_items`
--

INSERT INTO `menu_items` (`item_id`, `item_name`, `description`, `price`, `image_url`, `is_available`, `created_at`, `item_category`) VALUES
(1, 'Sup Kambing', 'A rich, spicy mutton soup cooked with fragrant herbs and spices. Tender meat, warming flavors, and perfect comfort in a bowl.', 20.00, 'images/supkambing.jpg', 1, '2025-05-29 12:34:27', 'Sup ZZ'),
(2, 'Sup Gearbox Kambing', 'A bold and flavorful soup made with tender goat leg bone (gearbox), slow-cooked in rich, spiced broth. Loaded with marrow, herbs, and deep aroma – it’s a true Malaysian indulgence!', 19.00, 'images/supkambinggear.jpg', 1, '2025-05-29 12:34:27', 'Sup ZZ'),
(3, 'Sup Daging', ' A comforting beef soup simmered with tender meat, potatoes, and aromatic spices. Warm, hearty, and perfect with rice or roti on a rainy day.', 8.00, 'images/supdaging.jpg', 1, '2025-05-29 12:34:27', 'Sup ZZ'),
(4, 'Sup Ayam', 'A light and soothing chicken soup cooked with herbs, spices, and tender chicken pieces. Perfectly comforting and delicious with rice or bread.', 7.00, 'images/supayam.jpg', 1, '2025-05-29 12:34:27', 'Sup ZZ'),
(5, 'Add On (Mee/Mee Hoon/Kuey Teow)', 'Noodle add-on options', 2.00, 'images/kt.jpeg', 1, '2025-05-29 12:34:27', 'Add-on'),
(6, 'Add On Set', 'Nasi Putih + Telur Dadar + Sambal Belacan + Ulaman', 5.00, 'images/set.jpg', 1, '2025-05-29 12:34:27', 'Add-on'),
(7, 'Add On Roti Francis/Roti Gardenia', 'Bread add-on options', 2.50, 'images/add.jpeg', 1, '2025-05-29 12:34:27', 'Add-on'),
(9, 'Mee Rebus Gearbox Kambing', 'A rich and hearty noodle dish served in a thick, sweet-spicy gravy, topped with a tender kambing gearbox (goat leg bone). Packed with bold flavors, creamy bone marrow, and satisfying textures – the ultimate comfort meal with a twist!', 20.00, 'images/mee.jpeg', 1, '2025-05-29 12:34:27', 'Mee Rebus ZZ'),
(10, 'Mee Rebus Daging', 'Yellow noodles served in a thick, flavorful gravy made from sweet potatoes and spices, topped with tender beef slices. A deliciously satisfying dish with a perfect balance of sweet, spicy, and savory!', 9.50, 'images/meed.jpeg', 1, '2025-05-29 12:34:27', 'Mee Rebus ZZ'),
(11, 'Mee Rebus Ayam', 'Springy yellow noodles drenched in a thick, spiced gravy, topped with tender chicken slices. A tasty blend of sweet, savory, and mildly spicy flavors – comfort food at its best!', 9.00, 'images/meea.jpg', 1, '2025-05-29 12:34:27', 'Mee Rebus ZZ'),
(12, 'Lontong Kuah', 'Rice cakes in vegetable curry soup', 7.50, 'images/lk.jpg', 1, '2025-05-29 12:36:31', 'Breakfast - Hot Dishes'),
(13, 'Lontong Kering Ayam', 'A dry version of the classic lontong, served with compressed rice cakes, spiced chicken rendang, sambal, serunding (floss), and a rich coconut gravy.', 9.00, 'images/lke.jpeg', 1, '2025-05-29 12:36:31', 'Breakfast - Hot Dishes'),
(14, 'Lontong Kering Daging', 'A flavorful dry lontong dish served with tender beef rendang, nasi impit (rice cakes), spicy sambal.', 9.50, 'images/lkd.jpg', 1, '2025-05-29 12:36:31', 'Breakfast - Hot Dishes'),
(15, 'Nasi Lemak Basmathi Telur', 'Fragrant basmati rice with egg', 6.00, 'images/ns.jpg', 1, '2025-05-29 12:36:31', 'Breakfast - Hot Dishes'),
(16, 'Nasi Lemak Basmathi Ayam', 'Fragrant basmati rice with chicken', 9.00, 'images/nsa.jpg', 1, '2025-05-29 12:36:31', 'Breakfast - Hot Dishes'),
(17, 'Nasi Lemak Rendang Ayam', 'ragrant coconut rice served with spicy, tender chicken rendang, accompanied by crispy anchovies.', 8.50, 'images/nsag.jpg', 1, '2025-05-29 12:36:31', 'Breakfast - Hot Dishes'),
(18, 'Nasi Lemak Rendang Daging', 'Nasi lemak with beef rendang', 9.50, 'images/nsd.jpeg', 1, '2025-05-29 12:36:31', 'Breakfast - Hot Dishes'),
(19, 'Nasi Ayam Basmathi', 'Basmati chicken rice', 12.00, 'images/nab.jpeg', 1, '2025-05-29 12:36:31', 'Breakfast - Hot Dishes'),
(20, 'Nasi Ambang', 'Traditional Javanese rice dish', 9.50, 'images/na.jpeg', 1, '2025-05-29 12:36:31', 'Breakfast - Hot Dishes'),
(21, 'Bubur Nasi', 'A warm and comforting rice porridge cooked until soft and creamy', 7.50, 'images/bu.jpg', 1, '2025-05-29 12:36:31', 'Breakfast - Hot Dishes'),
(22, 'Bubur Ayam', 'A classic Indonesian chicken rice porridge, smooth and creamy, topped with shredded chicken.', 7.00, 'images/ba.jpeg', 1, '2025-05-29 12:36:31', 'Breakfast - Hot Dishes'),
(23, 'Laksa Johor', 'Johor-style laksa', 8.00, 'images/lj.jpeg', 1, '2025-05-29 12:36:31', 'Breakfast - Hot Dishes'),
(24, 'Laksa Penang', 'Penang-style laksa', 7.50, 'images/lp.jpg', 1, '2025-05-29 12:36:31', 'Breakfast - Hot Dishes'),
(25, 'Bakso Mee', 'Meatball soup with noodles', 7.50, 'images/bk.jpg', 1, '2025-05-29 12:36:31', 'Breakfast - Hot Dishes'),
(26, 'Bakso Mee Hoon', 'Meatball soup with rice vermicelli', 7.50, 'images/bm.jpg', 1, '2025-05-29 12:36:31', 'Breakfast - Hot Dishes'),
(27, 'Bakso Nasi', 'Meatball soup with rice', 7.50, 'images/bn.jpeg', 1, '2025-05-29 12:36:31', 'Breakfast - Hot Dishes'),
(28, 'Soto Mee', 'Indonesian soup with noodles', 8.00, 'images/sm.jpeg', 1, '2025-05-29 12:36:31', 'Breakfast - Hot Dishes'),
(29, 'Soto Mee Hoon', 'Indonesian soup with rice vermicelli', 8.00, 'images/sh.jpg', 1, '2025-05-29 12:36:31', 'Breakfast - Hot Dishes'),
(30, 'Soto Nasi', 'Indonesian soup with rice', 8.00, 'images/sn.jpeg', 1, '2025-05-29 12:36:31', 'Breakfast - Hot Dishes'),
(31, 'Roti Bakar', 'Traditional toasted bread', 2.50, 'images/r.jpg', 1, '2025-05-29 12:36:31', 'Breakfast - Toast'),
(32, 'Roti Kaya', 'Toast with coconut jam', 3.50, 'images/rk.jpg', 1, '2025-05-29 12:36:31', 'Breakfast - Toast'),
(33, 'Roti Garlic', 'Garlic toast', 3.50, 'images/g.jpg', 1, '2025-05-29 12:36:31', 'Breakfast - Toast'),
(34, 'Add On Telur 1/2 Masak', 'Soft-boiled egg add-on', 3.50, 'images/t.jpg', 1, '2025-05-29 12:36:31', 'Breakfast - Add-on'),
(35, 'Roti Kosong', 'Plain flaky flatbread', 1.50, 'images/rotikosong.jpg', 1, '2025-05-29 12:39:40', 'Roti Canai'),
(36, 'Roti Kosong Bawang', 'Plain roti with onions', 2.00, 'images/rotibawang.jpeg', 1, '2025-05-29 12:39:40', 'Roti Canai'),
(37, 'Roti Tampal', 'Roti with margarine spread', 2.80, 'images/tampal.jpg', 1, '2025-05-29 12:39:40', 'Roti Canai'),
(38, 'Roti Telur', 'Roti with egg', 2.80, 'images/rotitelur.jpg', 1, '2025-05-29 12:39:40', 'Roti Canai'),
(39, 'Roti Telur Bawang', 'Roti with egg and onions', 3.50, 'images/rotitelurbawang.jpg', 1, '2025-05-29 12:39:40', 'Roti Canai'),
(40, 'Roti Telur Double Jantan', 'Roti with double eggs', 5.50, 'images/rotijantan.jpg', 1, '2025-05-29 12:39:40', 'Roti Canai'),
(41, 'Roti Pisang', 'Roti with banana', 4.50, 'images/pisang.jpeg', 1, '2025-05-29 12:39:40', 'Roti Canai'),
(42, 'Roti Sardin', 'Roti with sardine filling', 6.00, 'images/sardin.jpeg', 1, '2025-05-29 12:39:40', 'Roti Canai'),
(43, 'Roti Bom', 'Sweet, thick roti', 2.50, 'images/bom.jpg', 1, '2025-05-29 12:39:40', 'Roti Canai'),
(44, 'Roti Planta', 'Roti with butter', 3.00, 'images/planta.jpeg', 1, '2025-05-29 12:39:40', 'Roti Canai'),
(45, 'Roti Sarang Burung Daging', 'Special roti with meat (bird\'s nest style)', 8.00, 'images/burung.jpeg', 1, '2025-05-29 12:39:40', 'Roti Canai'),
(46, 'Nasi Bawal Goreng Berlado', 'Fried pomfret fish with chili served with rice', 9.00, 'images/ngbg.jpg', 1, '2025-05-29 12:41:25', 'Lunch - Rice Sets'),
(47, 'Nasi Siakap Goreng Berlado', 'Fried seabass with chili served with rice', 15.00, 'images/nsgb.jpeg', 1, '2025-05-29 12:41:25', 'Lunch - Rice Sets'),
(48, 'Nasi Keli Goreng Berlado', 'Fried catfish with chili served with rice', 10.90, 'images/nkgb.jpg', 1, '2025-05-29 12:41:25', 'Lunch - Rice Sets'),
(49, 'Nasi Ayam Goreng Berlado', 'Fried chicken with chili served with rice', 8.50, 'images/nagb.jpg', 1, '2025-05-29 12:41:25', 'Lunch - Rice Sets'),
(50, 'Bubur Ayam (Lunch)', 'Chicken porridge', 6.50, 'images/ba.jpeg', 1, '2025-05-29 12:41:25', 'Lunch - Hot Dishes'),
(51, 'Bubur Nasi (Lunch)', 'Rice porridge', 7.50, 'images/bu.jpg', 1, '2025-05-29 12:41:25', 'Lunch - Hot Dishes'),
(52, 'Bakso Mee (Lunch)', 'Meatball soup with noodles', 7.50, 'images/bk.jpg', 1, '2025-05-29 12:41:25', 'Lunch - Hot Dishes'),
(53, 'Bakso Mee Hoon (Lunch)', 'Meatball soup with rice vermicelli', 7.50, 'images/bm.jpg', 1, '2025-05-29 12:41:25', 'Lunch - Hot Dishes'),
(54, 'Laksa Johor (Lunch)', 'Johor-style laksa', 8.00, 'images/lj.jpeg', 1, '2025-05-29 12:41:25', 'Lunch - Hot Dishes'),
(55, 'Laksa Penang (Lunch)', 'Penang-style laksa', 7.50, 'images/lp.jpg', 1, '2025-05-29 12:41:25', 'Lunch - Hot Dishes'),
(56, 'Soto Mee (Lunch)', 'Indonesian soup with noodles', 8.00, 'images/sm.jpeg', 1, '2025-05-29 12:41:25', 'Lunch - Hot Dishes'),
(57, 'Soto Mee Hoon (Lunch)', 'Indonesian soup with rice vermicelli', 8.00, 'images/sh.jpg', 1, '2025-05-29 12:41:25', 'Lunch - Hot Dishes'),
(58, 'Nasi Lemak Basmathi Telur (Lunch)', 'Fragrant basmati rice with egg', 6.00, 'images/ns.jpg', 1, '2025-05-29 12:41:25', 'Lunch - Hot Dishes'),
(59, 'Nasi Lemak Basmathi Ayam (Lunch)', 'Fragrant basmati rice with chicken', 9.00, 'images/nsa.jpg', 1, '2025-05-29 12:41:25', 'Lunch - Hot Dishes'),
(60, 'Siakap Tiga Rasa', 'Seabass three flavor style (sweet, sour, spicy)', 35.00, 'images/st.jpg', 1, '2025-05-29 15:19:35', 'Fish - Seabass'),
(61, 'Siakap Masam Manis', 'Sweet and sour seabass', 35.00, 'images/ss.jpg', 1, '2025-05-29 15:19:35', 'Fish - Seabass'),
(62, 'Siakap Steam Lemon', 'Steamed seabass with lemon', 35.00, 'images/sl.jpg', 1, '2025-05-29 15:19:35', 'Fish - Seabass'),
(63, 'Siakap Laprik', 'Seabass with sambal (spicy chili paste)', 35.00, 'images/sp.jpg', 1, '2025-05-29 15:19:35', 'Fish - Seabass'),
(64, 'Siakap Goreng Kunyit', 'Turmeric fried seabass', 35.00, 'images/sk.jpeg', 1, '2025-05-29 15:19:35', 'Fish - Seabass'),
(65, 'Siakap Bakar', 'Grilled seabass', 35.00, 'images/sb.jpg', 1, '2025-05-29 15:19:35', 'Fish - Grilled'),
(66, 'Caru Bakar', 'Grilled fish (price varies by size)', 8.00, 'images/cb.jpeg', 1, '2025-05-29 15:19:35', 'Fish - Grilled'),
(67, 'Kerang Bakar', 'Grilled clams', 15.00, 'images/kerangbakar.jpg', 1, '2025-05-29 15:19:35', 'Seafood - Grilled'),
(68, 'Sotong Bakar', 'Grilled squid', 15.00, 'images/sotong.jpg', 1, '2025-05-29 15:19:35', 'Seafood - Grilled'),
(69, 'Sup Ayam Ala Thai', 'Thai-style chicken soup', 8.00, 'images/thai2.jpg', 1, '2025-05-29 15:36:03', 'Thai - Soup'),
(70, 'Sup Daging Ala Thai', 'Thai-style beef soup', 9.00, 'images/thai.jpg', 1, '2025-05-29 15:36:03', 'Thai - Soup'),
(71, 'Add On Mee/Mee Hoon/Kuey Teow (Thai)', 'Noodle add-on for Thai soups', 2.00, 'images/pt7.jpg', 1, '2025-05-29 15:36:03', 'Thai - Add-on'),
(74, 'Tom Yam Ayam', ' A spicy and tangy Thai-inspired chicken soup bursting with fresh herbs, chili, lime, and fragrant spices.', 8.00, 'images/tya.jpeg', 1, '2025-05-29 15:36:03', 'Thai - Tom Yam'),
(75, 'Tom Yam Daging', ' A spicy and tangy Thai-inspired beef soup bursting with fresh herbs, chili, lime, and fragrant spices.', 9.00, 'images/tyd.jpg', 1, '2025-05-29 15:36:03', 'Thai - Tom Yam'),
(76, 'Tom Yam Ayam + Daging', 'Combination chicken and beef tom yum', 12.00, 'images/tyad.jpg', 1, '2025-05-29 15:36:03', 'Thai - Tom Yam'),
(77, 'Tom Yam Seafood', 'Seafood tom yum', 13.00, 'images/tys.jpeg', 1, '2025-05-29 15:36:03', 'Thai - Tom Yam'),
(78, 'Tom Yam Campur', 'Mixed ingredients tom yum', 13.00, 'images/tyc.jpeg', 1, '2025-05-29 15:36:03', 'Thai - Tom Yam'),
(79, 'Tom Yam Sayur', 'Vegetable tom yum', 8.00, 'images/tysa.jpeg', 1, '2025-05-29 15:36:03', 'Thai - Tom Yam'),
(80, 'Tom Yam Cendawan', 'Mushroom tom yum', 8.00, 'images/tyce.png', 1, '2025-05-29 15:36:03', 'Thai - Tom Yam'),
(81, 'Add On Mee/Mee Hoon/Kuey Teow (Tom Yam)', 'Noodle add-on for tom yum', 2.00, 'images/pt8.jpeg', 1, '2025-05-29 15:36:03', 'Thai - Add-on'),
(82, 'Mee Bandung', 'Bandung-style noodles', 10.50, 'images/meebandung.jpg', 1, '2025-05-29 15:36:03', 'Noodles - Specialty'),
(83, 'Mee Hong Kong', 'Hong Kong-style noodles', 10.50, 'images/meehong.jpg', 1, '2025-05-29 15:36:03', 'Noodles - Specialty'),
(84, 'Mee Hailem', 'Hailem-style noodles', 10.50, 'images/meehailem.jpg', 1, '2025-05-29 15:36:03', 'Noodles - Specialty'),
(85, 'Mee Kung Fu', 'Kung Fu-style noodles', 10.50, 'images/meekung.jpeg', 1, '2025-05-29 15:36:03', 'Noodles - Specialty'),
(86, 'Kailan Biasa', 'Stir-fried kailan (Chinese broccoli)', 7.00, 'images/kailan.jpeg', 1, '2025-05-29 15:37:25', 'Vegetable'),
(87, 'Kailan Ikan Masin', 'Kailan with salted fish', 7.00, 'images/kailnaikan.jpg', 1, '2025-05-29 15:37:25', 'Vegetable'),
(88, 'Kangkung Biasa', 'Stir-fried water spinach', 7.00, 'images/kankkung.jpeg', 1, '2025-05-29 15:37:25', 'Vegetable'),
(89, 'Kangkung Belacan', 'Water spinach with shrimp paste', 7.00, 'images/kangkungbelacan.jpg', 1, '2025-05-29 15:37:25', 'Vegetable'),
(90, 'Taugeh Biasa', 'Stir-fried bean sprouts', 7.00, 'images/taugeh.jpeg', 1, '2025-05-29 15:37:25', 'Vegetable'),
(91, 'Taugeh Ikan Masin', 'Bean sprouts with salted fish', 7.00, 'images/taugehikan.jpeg', 1, '2025-05-29 15:37:25', 'Vegetable'),
(92, 'Sawi Biasa', 'Stir-fried mustard greens', 7.00, 'images/sawi.jpg', 1, '2025-05-29 15:37:25', 'Vegetable'),
(93, 'Sawi Ikan Masin', 'Mustard greens with salted fish', 7.00, 'images/sawiikan.jpg', 1, '2025-05-29 15:37:25', 'Vegetable'),
(94, 'Cendawan Goreng Biasa', 'Fried mushrooms', 7.00, 'images/cen.jpeg', 1, '2025-05-29 15:37:25', 'Vegetable'),
(95, 'Ayam Black Pepper', 'Chicken in black pepper sauce', 7.50, 'images/ayamblack.jpg', 1, '2025-05-29 15:37:25', 'Thai - Side Dish'),
(96, 'Daging Black Pepper', 'Beef in black pepper sauce', 8.50, 'images/dagingblack.jpg', 1, '2025-05-29 15:37:25', 'Thai - Side Dish'),
(97, 'Sotong Black Pepper', 'Squid in black pepper sauce', 9.50, 'images/sotongblack.jpeg', 1, '2025-05-29 15:37:25', 'Thai - Side Dish'),
(98, 'Ayam Sambal', 'Chicken in sambal sauce', 7.50, 'images/ayamsambal.jpg', 1, '2025-05-29 15:37:25', 'Thai - Side Dish'),
(99, 'Daging Sambal', 'Beef in sambal sauce', 8.50, 'images/dagingsambal.jpeg', 1, '2025-05-29 15:37:25', 'Thai - Side Dish'),
(100, 'Sotong Sambal', 'Squid in sambal sauce', 9.50, 'images/sotongsambal.jpg', 1, '2025-05-29 15:37:25', 'Thai - Side Dish'),
(101, 'Ayam Merah', 'Chicken in red sauce', 7.50, 'images/ayammerah.jpeg', 1, '2025-05-29 15:37:25', 'Thai - Side Dish'),
(102, 'Daging Merah', 'Beef in red sauce', 8.50, 'images/dagingmerah.jpg', 1, '2025-05-29 15:37:25', 'Thai - Side Dish'),
(103, 'Sotong Merah', 'Squid in red sauce', 9.50, 'images/sotongmerah.jpg', 1, '2025-05-29 15:37:25', 'Thai - Side Dish'),
(104, 'Ayam Paprik', 'Chicken in paprika sauce', 7.50, 'images/ayampaprik.jpeg', 1, '2025-05-29 15:37:25', 'Thai - Side Dish'),
(105, 'Daging Paprik', 'Beef in paprika sauce', 8.50, 'images/dagingpapril.jpeg', 1, '2025-05-29 15:37:25', 'Thai - Side Dish'),
(106, 'Sotong Paprik', 'Squid in paprika sauce', 9.50, 'images/sotongpaprik.jpeg', 1, '2025-05-29 15:37:25', 'Thai - Side Dish'),
(107, 'Ayam Pha Khra Phao', 'Chicken with chili paste', 8.00, 'images/phadayam.jpeg', 1, '2025-05-29 15:37:25', 'Thai - Side Dish'),
(108, 'Daging Pha Khra Phao', 'Beef with chili paste', 9.00, 'images/phaddaging.jpeg', 1, '2025-05-29 15:37:25', 'Thai - Side Dish'),
(109, 'Ayam Kunyit', 'Turmeric chicken', 7.50, 'images/ayamkunyit.jpeg', 1, '2025-05-29 15:37:25', 'Thai - Side Dish'),
(110, 'Daging Kunyit', 'Turmeric beef', 9.50, 'images/dagingkunyit.jpg', 1, '2025-05-29 15:37:25', 'Thai - Side Dish'),
(111, 'Sotong Kunyit', 'Turmeric squid', 9.50, 'images/sotongkunyit.jpg', 1, '2025-05-29 15:37:25', 'Thai - Side Dish'),
(112, 'Udang Kunyit', 'Turmeric prawns', 9.50, 'images/udangkunyit.png', 1, '2025-05-29 15:37:25', 'Thai - Side Dish'),
(113, 'Sotong Goreng Tepung', 'Battered fried squid', 10.50, 'images/sg.jpg', 1, '2025-05-29 15:37:25', 'Fried'),
(114, 'Udang Goreng Tepung', 'Battered fried prawns', 10.50, 'images/ug.jpg', 1, '2025-05-29 15:37:25', 'Fried'),
(115, 'Cendawan Goreng Tepung', 'Battered fried mushrooms', 7.00, 'images/cg.jpg', 1, '2025-05-29 15:37:25', 'Fried'),
(116, 'Inokki Goreng Tepung', 'Battered fried enoki mushrooms', 7.00, 'images/ig.jpg', 1, '2025-05-29 15:37:25', 'Fried'),
(117, 'Nasi Putih', 'Steamed white rice', 2.00, 'images/np.jpeg', 1, '2025-05-29 15:37:25', 'Add-on'),
(118, 'Nasi Goreng', 'Fried rice', 3.00, 'images/ng.jpg', 1, '2025-05-29 15:37:25', 'Add-on'),
(119, 'Chicken Chop (Fried)', 'Breaded fried chicken chop', 18.50, 'images/chick.jpeg', 1, '2025-05-29 15:38:32', 'Western - Main'),
(120, 'Chicken Chop (Grill)', 'Grilled chicken chop', 18.50, 'images/grill.jpeg', 1, '2025-05-29 15:38:32', 'Western - Main'),
(121, 'Fish N Chips', 'Battered fish with french fries', 16.50, 'images/fish.jpeg', 1, '2025-05-29 15:38:32', 'Western - Main'),
(122, 'Lamb Chop', 'Grilled lamb chop', 30.90, 'images/lamb.jpg', 1, '2025-05-29 15:38:32', 'Western - Main'),
(123, 'Spaghetti Aglio Olio Seafood', 'Garlic olive oil pasta with seafood', 17.00, 'images/aglio1.jpeg', 1, '2025-05-29 15:38:32', 'Western - Pasta'),
(124, 'Spaghetti Aglio Olio Beef Bacon', 'Garlic olive oil pasta with beef bacon', 15.00, 'images/aglio2.jpg', 1, '2025-05-29 15:38:32', 'Western - Pasta'),
(125, 'Spaghetti Aglio Olio Chicken', 'Garlic olive oil pasta with chicken', 13.00, 'images/spag7.jpg', 1, '2025-05-29 15:38:32', 'Western - Pasta'),
(126, 'Spaghetti Carbonara Seafood', 'Creamy pasta with seafood', 18.00, 'images/spag2.jpg', 1, '2025-05-29 15:38:32', 'Western - Pasta'),
(127, 'Spaghetti Carbonara Beef Bacon', 'Creamy pasta with beef bacon', 16.00, 'images/spag3.jpeg', 1, '2025-05-29 15:38:32', 'Western - Pasta'),
(128, 'Spaghetti Carbonara Chicken', 'Creamy pasta with chicken', 14.00, 'images/spag4.jpeg', 1, '2025-05-29 15:38:32', 'Western - Pasta'),
(129, 'Spaghetti Bolognese', 'Meat sauce pasta', 15.00, 'images/spag5.jpeg', 1, '2025-05-29 15:38:32', 'Western - Pasta'),
(130, 'Mac & Cheese', 'Macaroni with cheese sauce', 15.00, 'images/mac1.jpeg', 1, '2025-05-29 15:38:32', 'Western - Pasta'),
(131, 'Smash Beef Burger (Single)', 'Single patty beef burger', 8.00, 'images/beef.jpeg', 1, '2025-05-29 15:38:32', 'Western - Burger'),
(132, 'Smash Beef Burger (Double)', 'Double patty beef burger', 10.00, 'images/double.jpg', 1, '2025-05-29 15:38:32', 'Western - Burger'),
(133, 'Crispy Chicken Burger', 'Fried chicken burger', 7.50, 'images/chicken.jpg', 1, '2025-05-29 15:38:32', 'Western - Burger'),
(134, 'Add On: Fries (Burger)', 'French fries add-on', 2.00, 'images/fries.jpeg', 1, '2025-05-29 15:38:32', 'Western - Add-on'),
(135, 'Fries', 'French fries', 7.50, 'images/fries2.jpg', 1, '2025-05-29 15:38:32', 'Western - Side'),
(136, 'Nugget 8pcs', 'Chicken nuggets (8 pieces)', 8.00, 'images/nugget.jpg', 1, '2025-05-29 15:38:32', 'Western - Side'),
(137, 'Cheesy Wedges', 'Potato wedges with cheese', 8.50, 'images/cheese.jpg', 1, '2025-05-29 15:38:32', 'Western - Side'),
(138, 'Nasi Goreng Biasa Daging', 'Regular fried rice with beef', 8.50, 'images/ngd.jpg', 1, '2025-05-29 15:42:20', 'Fried Rice'),
(139, 'Nasi Goreng Biasa Udang', 'Regular fried rice with prawns', 10.50, 'images/ngu.jpeg', 1, '2025-05-29 15:42:20', 'Fried Rice'),
(140, 'Nasi Goreng Biasa Sotong', 'Regular fried rice with squid', 10.50, 'images/ngs.jpg', 1, '2025-05-29 15:42:20', 'Fried Rice'),
(141, 'Nasi Goreng Kampung Daging', 'Village-style fried rice with beef', 9.00, 'images/ngkd.jpeg', 1, '2025-05-29 15:42:20', 'Fried Rice'),
(142, 'Nasi Goreng Kampung Udang', 'Village-style fried rice with prawns', 11.00, 'images/ngku.jpg', 1, '2025-05-29 15:42:20', 'Fried Rice'),
(143, 'Nasi Goreng Kampung Sotong', 'Village-style fried rice with squid', 11.00, 'images/ngks.jpg', 1, '2025-05-29 15:42:20', 'Fried Rice'),
(144, 'Nasi Goreng Cina Daging', 'Chinese-style fried rice with beef', 8.50, 'images/ngcd.jpg', 1, '2025-05-29 15:42:20', 'Fried Rice'),
(145, 'Nasi Goreng Cina Udang', 'Chinese-style fried rice with prawns', 10.50, 'images/ngcu.jpg', 1, '2025-05-29 15:42:20', 'Fried Rice'),
(146, 'Nasi Goreng Cina Sotong', 'Chinese-style fried rice with squid', 10.50, 'images/ngcs.jpg', 1, '2025-05-29 15:42:20', 'Fried Rice'),
(147, 'Nasi Goreng Ikan Masin', 'Fried rice with salted fish (no protein option)', 8.50, 'images/ngim.jpeg', 1, '2025-05-29 15:42:20', 'Fried Rice'),
(148, 'Nasi Goreng Cili Padi', 'Fried rice with bird\'s eye chili (no protein option)', 8.50, 'images/ngcp.jpg', 1, '2025-05-29 15:42:20', 'Fried Rice'),
(149, 'Nasi Goreng Pattaya', 'Omelette-wrapped fried rice (no protein option)', 8.50, 'images/ngp.jpg', 1, '2025-05-29 15:42:20', 'Fried Rice'),
(150, 'Nasi Goreng Tom Yam', 'Tom yum flavored fried rice (no protein option)', 9.00, 'images/ngt.jpeg', 1, '2025-05-29 15:42:20', 'Fried Rice'),
(151, 'Nasi Goreng Belacan', 'Shrimp paste fried rice (no protein option)', 12.00, 'images/ngb.jpg', 1, '2025-05-29 15:42:20', 'Fried Rice'),
(152, 'Mee Goreng Daging', 'Fried noodles with beef', 8.50, 'images/md.jpeg', 1, '2025-05-29 15:42:20', 'Fried Noodles'),
(153, 'Mee Goreng Udang', 'Fried noodles with prawns', 10.50, 'images/mu.jpg', 1, '2025-05-29 15:42:20', 'Fried Noodles'),
(154, 'Mee Goreng Sotong', 'Fried noodles with squid', 10.50, 'images/ms.jpg', 1, '2025-05-29 15:42:20', 'Fried Noodles'),
(155, 'Mee Hoon Goreng Singapore Daging', 'Singapore-style fried vermicelli with beef', 8.50, 'images/mhg.jpeg', 1, '2025-05-29 15:42:20', 'Fried Noodles'),
(156, 'Mee Hoon Goreng Singapore Udang', 'Singapore-style fried vermicelli with prawns', 10.50, 'images/mhgs.jpg', 1, '2025-05-29 15:42:20', 'Fried Noodles'),
(157, 'Mee Hoon Goreng Singapore Sotong', 'Singapore-style fried vermicelli with squid', 10.50, 'images/mhs.jpeg', 1, '2025-05-29 15:42:20', 'Fried Noodles'),
(158, 'Char Kuey Teow Daging', 'Stir-fried flat rice noodles with beef', 9.00, 'images/kt.jpeg', 1, '2025-05-29 15:42:20', 'Fried Noodles'),
(159, 'Char Kuey Teow Udang', 'Stir-fried flat rice noodles with prawns', 11.00, 'images/kwu.jpeg', 1, '2025-05-29 15:42:20', 'Fried Noodles'),
(160, 'Char Kuey Teow Sotong', 'Stir-fried flat rice noodles with squid', 11.00, 'images/kws.jpeg', 1, '2025-05-29 15:42:20', 'Fried Noodles'),
(164, 'TEH O\' (Hot)', 'Classic Malaysian hot black tea served without milk or sugar, highlighting the rich, bold tea flavor. Simple, refreshing, and perfect anytime you need a warm pick-me-up.', 2.30, 'images/th.jpg', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(165, 'TEH O\' (Cold)', 'Refreshing Malaysian-style iced black tea served without milk or sugar. Light, cool, and perfect to beat the heat while enjoying the pure, bold tea taste.', 2.50, 'images/ti.jpg', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(167, 'TEH TARIK (Hot)', 'Malaysia’s iconic “pulled tea,” made by skillfully pouring strong black tea.Warm, comforting, and full of flavor.', 2.50, 'images/tt.jpeg', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(168, 'TEH TARIK (Cold)', 'The classic Malaysian pulled tea, chilled and served over ice. Creamy, sweet, and frothy with a refreshing twist—perfect for cooling down while enjoying that signature rich tea flavor.', 3.00, 'images/tti.png', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(170, 'TEH HALIA (Hot)', 'Warm black tea infused with fresh ginger, offering a spicy, soothing flavor that’s perfect for calming the senses and warming you up on chilly days.', 3.50, 'images/th.jpg', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(171, 'TEH HALIA (Cold)', 'Refreshing iced black tea infused with zesty fresh ginger, delivering a cool yet spicy kick—perfect for a soothing and invigorating drink on hot days.', 4.00, 'images/thi.png', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(173, 'TEH SARBAT (Hot)', ' A traditional herbal tea brewed with fragrant herbs and sometimes infused with lemon or rose syrup. Warm, soothing, and lightly sweet—great for calming the body and mind.', 3.50, 'images/ts.jpg', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(174, 'TEH SARBAT (Cold)', ' A refreshing chilled herbal tea infused with fragrant herbs and a hint of lemon or rose syrup. Lightly sweet and cooling, perfect for a revitalizing drink on warm days.', 4.00, 'images/tsi.png', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(176, 'SIRAP (Hot)', 'Warm rose-flavored syrup drink, sweet and fragrant, offering a comforting and soothing treat especially during cooler weather.', 2.00, 'images/sih.jpg', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(177, 'SIRAP (Cold)', 'A refreshing iced rose syrup drink, sweet and fragrant with a floral twist—perfect to cool you down on a hot day!\n\n\n\n\n\n\n\n', 2.50, 'images/sii.png', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(179, 'SIRAP SELASIH (Hot)', 'A warm and comforting rose syrup drink with basil seeds, combining fragrant sweetness and a gentle, unique texture—ideal for relaxing on chilly days.', 2.50, 'images/sis.jpeg', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(180, 'SIRAP SELASIH (Cold)', 'A warm and comforting rose syrup drink with basil seeds, combining fragrant sweetness and a gentle, unique texture—ideal for relaxing on chilly days.', 3.00, 'images/sisi.jpg', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(182, 'SIRAP LIMAU (Hot)', 'A warm, tangy rose syrup drink with a fresh squeeze of lime, offering a perfect balance of sweet and citrusy flavors to soothe and refresh.', 2.70, 'images/siraphot.jpg', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(183, 'SIRAP LIMAU (Cold)', 'A warm, tangy rose syrup drink with a fresh squeeze of lime, offering a perfect balance of sweet and citrusy flavors to soothe and refresh.', 3.00, 'images/siraplimauice.jpeg', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(185, 'SIRAP LAICI (Hot)', ' A warm and fragrant rose syrup drink blended with sweet lychee flavor, creating a comforting and subtly fruity treat perfect for cozy moments.', 5.00, 'images/siraplycheehot.jpeg', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(186, 'SIRAP LAICI (Cold)', ' A warm and fragrant rose syrup drink blended with sweet lychee flavor, creating a comforting and subtly fruity treat perfect for cozy moments.', 5.50, 'images/siraplycheeic.jpg', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(188, 'SIRAP BANDUNG (Hot)', 'A popular Malaysian drink made from rose syrup and creamy evaporated milk, served cold over ice. ', 3.00, 'images/sbh.jpg', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(189, 'SIRAP BANDUNG (Cold)', 'A popular Malaysian drink made from rose syrup and creamy evaporated milk, served cold over ice. ', 3.50, 'images/sbi.jpg', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(191, 'SIRAP BANDUNG CINCAU (Hot)', ' A refreshing iced drink combining sweet rose syrup, creamy milk, and chewy grass jelly (cincau)', 3.50, 'images/sbch.jpg', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(192, 'SIRAP BANDUNG CINCAU (Cold)', ' A refreshing iced drink combining sweet rose syrup, creamy milk, and chewy grass jelly (cincau)', 4.00, 'images/sbci.jpg', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(194, 'SIRAP BANDUNG SODA (Hot)', ' A fizzy and refreshing twist on the classic Sirap Bandung, combining rose syrup', 4.00, 'images/sbsh.jpeg', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(195, 'SIRAP BANDUNG SODA (Cold)', ' A fizzy and refreshing twist on the classic Sirap Bandung, combining rose syrup', 4.00, 'images/sbsh.jpeg', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(197, 'LIMAU (Hot)', ' Fresh, tangy citrus fruit commonly used in Malaysian drinks and dishes. ', 2.70, 'images/lh.jpeg', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(198, 'LIMAU (Cold)', ' Fresh, tangy citrus fruit commonly used in Malaysian drinks and dishes. ', 3.00, 'images/lice.jpg', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(200, 'ASAM BOY (Hot)', 'A popular Malaysian fizzy drink with a tangy and slightly sweet tamarind (asam) flavor.', 2.70, 'images/asam.jpg', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(201, 'ASAM BOY (Cold)', 'A popular Malaysian fizzy drink with a tangy and slightly sweet tamarind (asam) flavor.', 3.00, 'images/asamice.jpeg', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(203, 'EXTRA JOSS SUSU (ANGGUR/MANGGA) (Hot)', 'A popular energy drink from Malaysia and Indonesia, combining the classic Extra Joss energy formula with creamy milk (susu). ', 3.50, 'images/josshot.jpeg', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(204, 'EXTRA JOSS SUSU (ANGGUR/MANGGA) (Cold)', 'A popular energy drink from Malaysia and Indonesia, combining the classic Extra Joss energy formula with creamy milk (susu). ', 4.00, 'images/joss.jpeg', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(206, 'VICO (Hot)', 'A beloved Malaysian chocolate malt drink', 3.00, 'images/vicohot.jpg', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(207, 'VICO (Cold)', 'A beloved Malaysian chocolate malt drink', 3.50, 'images/vicoice.jpeg', 1, '2025-05-30 12:32:45', 'Non-Coffee'),
(208, 'INDO CAFE O\'', 'A classic Malaysian-style black coffee served without milk or sugar.', 4.00, 'images/o.jpg', 1, '2025-05-30 12:32:45', 'Coffee'),
(209, 'INDO CAFE SUSU', 'A classic Malaysian-style black coffee served without milk or sugar.', 4.00, 'images/s.jpeg', 1, '2025-05-30 12:32:45', 'Coffee'),
(210, 'KOPI TENGGEK', 'A strong and robust Malaysian black coffee, often enjoyed without milk or sugar. ', 5.00, 'images/kp.jpeg', 1, '2025-05-30 12:32:45', 'Coffee'),
(211, 'KOPI SPECIAL', 'A strong and robust Malaysian black coffee, often enjoyed without milk or sugar. ', 6.00, 'images/ks.jpeg', 1, '2025-05-30 12:32:45', 'Coffee'),
(213, 'ORANGE (Hot)', ' soothing drink made from freshly squeezed orange juice', 4.70, 'images/oh.jpeg', 1, '2025-05-30 12:32:45', 'Jus'),
(214, 'ORANGE (Cold)', ' soothing drink made from freshly squeezed orange juice', 5.00, 'images/oi.jpg', 1, '2025-05-30 12:32:45', 'Jus'),
(216, 'APPLE (Hot)', 'made from simmered fresh apples or apple juice', 4.70, 'images/ao.jpeg', 1, '2025-05-30 12:32:45', 'Jus'),
(217, 'APPLE (Cold)', 'made from simmered fresh apples or apple juice', 5.00, 'images/ai.jpg', 1, '2025-05-30 12:32:45', 'Jus'),
(219, 'WATERMELON (Hot)', 'made from simmered fresh apples or apple juice', 4.70, 'images/wo.jpg', 1, '2025-05-30 12:32:45', 'Jus'),
(220, 'WATERMELON (Cold)', 'made from simmered fresh apples or apple juice', 5.00, 'images/wi.jpeg', 1, '2025-05-30 12:32:45', 'Jus'),
(222, 'LYCHEE (Hot)', ' fragrant drink made from sweet lychee fruit or syrup', 4.70, 'images/lo.jpeg', 1, '2025-05-30 12:32:45', 'Jus'),
(223, 'LYCHEE (Cold)', ' fragrant drink made from sweet lychee fruit or syrup', 5.00, 'images/li.jpg', 1, '2025-05-30 12:32:45', 'Jus'),
(225, 'LEMON (Hot)', 'drink made from fresh lemon juice, often mixed with honey', 4.70, 'images/leo.jpeg', 1, '2025-05-30 12:32:45', 'Jus'),
(226, 'LEMON (Cold)', 'drink made from fresh lemon juice, often mixed with honey', 5.00, 'images/lei.jpeg', 1, '2025-05-30 12:32:45', 'Jus'),
(227, 'CIKONG', ' A traditional Malaysian herbal drink made from boiled roots, herbs, and sometimes spices. ', 6.00, 'images/c.jpg', 1, '2025-05-30 12:32:45', 'Cold Dessert'),
(228, 'AIS JELLY LIMAU', 'A refreshing cold drink featuring zesty lime juice mixed with sweet, colorful jelly cubes ', 6.00, 'images/a.jpeg', 1, '2025-05-30 12:32:45', 'Cold Dessert'),
(229, 'CENDOL', 'A popular Southeast Asian dessert drink made with coconut milk, palm sugar syrup, shaved ice, and green pandan-flavored rice flour jelly.', 6.00, 'images/ce.jpg', 1, '2025-05-30 12:32:45', 'Cold Dessert');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `fullname` varchar(255) NOT NULL,
  `shipping_address` varchar(255) DEFAULT NULL,
  `staff_id` int(11) DEFAULT NULL,
  `table_id` int(11) DEFAULT NULL,
  `staff_id_assisted` int(11) DEFAULT NULL,
  `order_type` enum('walk-in','online') NOT NULL,
  `payment_method` varchar(20) NOT NULL,
  `payment_status` varchar(20) NOT NULL,
  `order_status` enum('Pending','In Progress','Ready','Completed','Cancelled') DEFAULT 'Pending',
  `total_price` decimal(10,2) DEFAULT 0.00,
  `order_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `cardholder_name` varchar(100) NOT NULL,
  `card_number` varchar(50) NOT NULL,
  `cvv` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `order_item_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `item_id` int(11) DEFAULT NULL,
  `quantity` int(11) DEFAULT 1,
  `price` decimal(8,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_receipts`
--

CREATE TABLE `payment_receipts` (
  `receipt_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `staff`
--

CREATE TABLE `staff` (
  `staff_id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `role` enum('waiter','kitchen','admin') NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `staff`
--

INSERT INTO `staff` (`staff_id`, `name`, `role`, `email`, `password`, `created_at`) VALUES
(1, 'Ali Bin Ahmad', 'admin', 'ali.ahmad@example.com', '$2y$10$eZnaKgtZTIGFsdbZ9SaVvOWElqjPTZbHeGg3B6ACQLgcuzGqVQyyK', '2025-05-31 09:23:02'),
(2, 'Siti Nurhaliza', 'waiter', 'siti.nurhaliza@example.com', '$2y$10$eZnaKgtZTIGFsdbZ9SaVvOWElqjPTZbHeGg3B6ACQLgcuzGqVQyyK', '2025-05-31 09:23:02'),
(3, 'Rahman Ismail', 'kitchen', 'rahman.ismail@example.com', '$2y$10$eZnaKgtZTIGFsdbZ9SaVvOWElqjPTZbHeGg3B6ACQLgcuzGqVQyyK', '2025-05-31 09:23:02'),
(4, 'Neeta', 'waiter', 'neeta@gmail.com', '$2y$10$eZnaKgtZTIGFsdbZ9SaVvOWElqjPTZbHeGg3B6ACQLgcuzGqVQyyK', '2025-06-01 07:24:24');

-- --------------------------------------------------------

--
-- Table structure for table `tables`
--

CREATE TABLE `tables` (
  `table_id` int(11) NOT NULL,
  `table_number` varchar(50) NOT NULL,
  `qr_code_value` varchar(255) DEFAULT NULL,
  `qr_code_image_path` varchar(255) DEFAULT NULL,
  `status` enum('available','occupied','reserved') DEFAULT 'available'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tables`
--

INSERT INTO `tables` (`table_id`, `table_number`, `qr_code_value`, `qr_code_image_path`, `status`) VALUES
(1, 'T1', 'http://localhost/myrestaurant/menu.php?table_id=1', 'qrcodes/table_1_1748769729.png', 'available'),
(2, 'T2', 'http://localhost/myrestaurant/menu.php?table_id=2', 'qrcodes/table_2_1748769849.png', 'available'),
(3, 'T3', 'http://localhost/myrestaurant/menu.php?table_id=3', 'qrcodes/table_3_1748769855.png', 'available'),
(4, 'T4', 'http://localhost/myrestaurant/menu.php?table_id=4', 'qrcodes/table_qr_temp_new_1748790678.png', 'available');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `user_type` enum('walk-in','online') DEFAULT 'online',
  `password` varchar(255) DEFAULT NULL,
  `role` varchar(50) DEFAULT 'customer',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `email`, `phone`, `user_type`, `password`, `role`, `created_at`) VALUES
(1, 'kishah', 'kishahwind2931@gmail.com', '0106602931', 'online', '$2y$10$FuUdkdQmz6oFo2LF6UovAeRsumAWiVmkxyTADA.zE9BqPGthuedYO$2y$10$eZnaKgtZTIGFsdbZ9SaVvOWElqjPTZbHeGg3B6ACQLgcuzGqVQyyK', 'customer', '2025-05-29 12:20:18'),
(2, 'shah', 'shah@gmail.com', '0106602931', 'online', NULL, 'customer', '2025-05-29 15:57:32'),
(3, 'tj', 'tj@gmail.com', '0103322344', 'online', NULL, 'customer', '2025-05-30 02:27:38'),
(4, 'sumee', 'sumee@gmail.com', '0128271412', 'online', NULL, 'customer', '2025-05-30 02:28:57'),
(5, 'shela', 'shela@Gmail.com', '0182399394', 'walk-in', NULL, 'customer', '2025-05-30 06:07:32'),
(6, 'khash', 'khash@gmail.com', '0196233344', 'online', NULL, 'customer', '2025-05-30 07:14:07'),
(8, 'LISHA', 'lisharoshinee@gmail.com', '0187430900', 'online', '$2y$10$eZnaKgtZTIGFsdbZ9SaVvOWElqjPTZbHeGg3B6ACQLgcuzGqVQyyK', 'customer', '2025-06-01 14:34:10');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `menu_items`
--
ALTER TABLE `menu_items`
  ADD PRIMARY KEY (`item_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `staff_id` (`staff_id`),
  ADD KEY `table_id` (`table_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`order_item_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `item_id` (`item_id`);

--
-- Indexes for table `payment_receipts`
--
ALTER TABLE `payment_receipts`
  ADD PRIMARY KEY (`receipt_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `staff`
--
ALTER TABLE `staff`
  ADD PRIMARY KEY (`staff_id`);

--
-- Indexes for table `tables`
--
ALTER TABLE `tables`
  ADD PRIMARY KEY (`table_id`),
  ADD UNIQUE KEY `table_number` (`table_number`),
  ADD UNIQUE KEY `qr_code_value` (`qr_code_value`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `menu_items`
--
ALTER TABLE `menu_items`
  MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=230;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=100;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `order_item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=147;

--
-- AUTO_INCREMENT for table `payment_receipts`
--
ALTER TABLE `payment_receipts`
  MODIFY `receipt_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=63;

--
-- AUTO_INCREMENT for table `staff`
--
ALTER TABLE `staff`
  MODIFY `staff_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `tables`
--
ALTER TABLE `tables`
  MODIFY `table_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_to_tables_table_id` FOREIGN KEY (`table_id`) REFERENCES `tables` (`table_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`staff_id`);

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`item_id`) REFERENCES `menu_items` (`item_id`);

--
-- Constraints for table `payment_receipts`
--
ALTER TABLE `payment_receipts`
  ADD CONSTRAINT `payment_receipts_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
