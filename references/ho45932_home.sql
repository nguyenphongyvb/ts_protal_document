-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Máy chủ: localhost:3306
-- Thời gian đã tạo: Th4 17, 2026 lúc 01:36 PM
-- Phiên bản máy phục vụ: 10.6.23-MariaDB-cll-lve
-- Phiên bản PHP: 8.4.11

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `ho45932_home`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `address_blocks`
--

CREATE TABLE `address_blocks` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `code` varchar(50) NOT NULL,
  `id_dictrict` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `address_cities`
--

CREATE TABLE `address_cities` (
  `id` int(11) NOT NULL,
  `no` int(11) NOT NULL DEFAULT 0,
  `name` varchar(50) NOT NULL,
  `code` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `address_dictricts`
--

CREATE TABLE `address_dictricts` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `code` varchar(50) NOT NULL,
  `id_city` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `banners`
--

CREATE TABLE `banners` (
  `id` int(11) UNSIGNED NOT NULL,
  `no` int(11) DEFAULT NULL,
  `title` varchar(512) NOT NULL,
  `slug` varchar(512) NOT NULL,
  `description` text DEFAULT NULL,
  `image` text DEFAULT NULL,
  `link` varchar(512) DEFAULT NULL,
  `status` int(2) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `comments`
--

CREATE TABLE `comments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
  `message` varchar(255) NOT NULL,
  `type` enum('product','post') NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `comment_discounts`
--

CREATE TABLE `comment_discounts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `transaction_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `value` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `common_indices`
--

CREATE TABLE `common_indices` (
  `id` int(11) NOT NULL,
  `code` varchar(50) NOT NULL,
  `value` bigint(20) NOT NULL DEFAULT 0,
  `updated_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `contacts`
--

CREATE TABLE `contacts` (
  `id` int(11) UNSIGNED NOT NULL,
  `name` varchar(512) NOT NULL,
  `slogan` varchar(512) DEFAULT NULL,
  `tin` varchar(512) DEFAULT NULL,
  `content` mediumtext DEFAULT NULL,
  `logo` text DEFAULT NULL,
  `sub_logo` text DEFAULT NULL,
  `email` varchar(512) DEFAULT NULL,
  `sale_phone` varchar(512) DEFAULT NULL,
  `sale_phone1` varchar(512) DEFAULT NULL,
  `sale_phone2` varchar(512) DEFAULT NULL,
  `sale_phone3` varchar(512) DEFAULT NULL,
  `service_phone` varchar(512) DEFAULT NULL,
  `support_phone` varchar(512) DEFAULT NULL,
  `address` varchar(512) DEFAULT NULL,
  `fanpage` varchar(512) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `priceRegulations` varchar(512) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `custom_price`
--

CREATE TABLE `custom_price` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `id_kiotviet_product` int(11) NOT NULL,
  `update_price` double(19,4) NOT NULL,
  `id_kiotviet_book` int(10) UNSIGNED NOT NULL,
  `price_type` tinyint(4) NOT NULL DEFAULT 1,
  `price_value` double(19,4) NOT NULL,
  `price_unit` double(19,4) DEFAULT NULL,
  `update_kiotviet` varchar(50) NOT NULL,
  `kiotviet_sync_status` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `delivery_units`
--

CREATE TABLE `delivery_units` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(20) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `discounts`
--

CREATE TABLE `discounts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `type` enum('order','group','comment') NOT NULL,
  `value_type` enum('rate','value') NOT NULL,
  `condition` double(19,4) NOT NULL,
  `value` double(19,4) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `name` varchar(512) NOT NULL,
  `status` enum('active','unactive') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `discount_groups`
--

CREATE TABLE `discount_groups` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `discount_id` bigint(20) UNSIGNED NOT NULL,
  `product_lv3_id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `favorites`
--

CREATE TABLE `favorites` (
  `id` int(11) UNSIGNED NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_product` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `ghn_map_national_code_cities`
--

CREATE TABLE `ghn_map_national_code_cities` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `national_code` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `ghn_code` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `ghn_map_national_code_districts`
--

CREATE TABLE `ghn_map_national_code_districts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ghn_district_code` varchar(255) NOT NULL,
  `national_city_code` varchar(255) NOT NULL,
  `ghn_city_code` varchar(255) NOT NULL,
  `name_district` varchar(255) NOT NULL,
  `national_district_code` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `ghn_map_national_code_wards`
--

CREATE TABLE `ghn_map_national_code_wards` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ward_name` varchar(255) NOT NULL,
  `ward_national_code` varchar(255) NOT NULL,
  `ward_ghn_code` varchar(255) NOT NULL,
  `district_map_id` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `giao_hang_nhanh_cities`
--

CREATE TABLE `giao_hang_nhanh_cities` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `province_id` varchar(255) NOT NULL,
  `province_code` varchar(255) NOT NULL,
  `province_name` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `giao_hang_nhanh_district`
--

CREATE TABLE `giao_hang_nhanh_district` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `district_id` varchar(255) NOT NULL,
  `district_name` varchar(255) NOT NULL,
  `province_id` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `giao_hang_nhanh_wards`
--

CREATE TABLE `giao_hang_nhanh_wards` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ward_code` varchar(255) NOT NULL,
  `ward_name` varchar(255) NOT NULL,
  `district_id` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `group_discounts`
--

CREATE TABLE `group_discounts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `transaction_id` int(11) NOT NULL,
  `product_lv3_id` int(10) UNSIGNED DEFAULT NULL,
  `value` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `introductions`
--

CREATE TABLE `introductions` (
  `id` int(11) UNSIGNED NOT NULL,
  `no` int(11) DEFAULT NULL,
  `title` varchar(512) NOT NULL,
  `description` text DEFAULT NULL,
  `content` mediumtext DEFAULT NULL,
  `image` text DEFAULT NULL,
  `slug` varchar(512) NOT NULL,
  `status` int(2) UNSIGNED NOT NULL,
  `meta_description` text DEFAULT NULL,
  `meta_title` varchar(512) DEFAULT NULL,
  `meta_keywords` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `kiot_sync_locks`
--

CREATE TABLE `kiot_sync_locks` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `modifiedDate` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `meta_pages`
--

CREATE TABLE `meta_pages` (
  `id` int(11) UNSIGNED NOT NULL,
  `no` int(11) DEFAULT NULL,
  `title` varchar(512) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `slug` varchar(512) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `link` varchar(512) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `image` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `meta_description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `meta_title` varchar(512) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `meta_keywords` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` int(2) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `options`
--

CREATE TABLE `options` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `value` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `order_carts`
--

CREATE TABLE `order_carts` (
  `id` int(10) UNSIGNED NOT NULL,
  `id_user` int(10) UNSIGNED NOT NULL,
  `id_product` int(10) UNSIGNED NOT NULL,
  `qty` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `item_discount` double(19,4) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `order_transactions`
--

CREATE TABLE `order_transactions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `code` varchar(11) NOT NULL,
  `pick_store_adress` varchar(255) NOT NULL,
  `pick_store_id` int(11) DEFAULT NULL,
  `pick_store_name` varchar(50) DEFAULT NULL,
  `pick_store_phone` varchar(50) DEFAULT NULL,
  `receiver_name` varchar(50) NOT NULL,
  `receiver_phone` varchar(50) NOT NULL,
  `destination_city` varchar(50) NOT NULL,
  `destination_dictrict` varchar(50) NOT NULL,
  `destination_block` varchar(50) DEFAULT NULL,
  `destination_line_one` varchar(255) NOT NULL,
  `destination_type` int(11) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `ship_cost` float(19,4) NOT NULL,
  `total_weight` float(19,4) NOT NULL,
  `total_amount` float(19,4) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `delivery_unit_code` varchar(20) DEFAULT NULL,
  `order_discount` double(19,4) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `order_transaction_details`
--

CREATE TABLE `order_transaction_details` (
  `id` int(11) NOT NULL,
  `id_transaction` int(11) NOT NULL,
  `id_product` int(11) NOT NULL,
  `name` text NOT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `qty` int(11) NOT NULL,
  `price` float(19,4) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `item_discount` double(19,4) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `order_transaction_states`
--

CREATE TABLE `order_transaction_states` (
  `id` int(11) NOT NULL,
  `id_transaction` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `code` tinyint(2) NOT NULL,
  `name` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `policies`
--

CREATE TABLE `policies` (
  `id` int(11) UNSIGNED NOT NULL,
  `no` int(11) DEFAULT NULL,
  `title` varchar(512) NOT NULL,
  `description` text DEFAULT NULL,
  `content` mediumtext DEFAULT NULL,
  `image` text DEFAULT NULL,
  `slug` varchar(512) NOT NULL,
  `status` int(2) UNSIGNED NOT NULL,
  `meta_description` text DEFAULT NULL,
  `meta_title` varchar(512) DEFAULT NULL,
  `meta_keywords` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `posters`
--

CREATE TABLE `posters` (
  `id` int(11) UNSIGNED NOT NULL,
  `no` int(11) DEFAULT NULL,
  `title` varchar(512) NOT NULL,
  `slug` varchar(512) NOT NULL,
  `description` text DEFAULT NULL,
  `image` text DEFAULT NULL,
  `link` varchar(512) DEFAULT NULL,
  `status` int(2) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `posts`
--

CREATE TABLE `posts` (
  `id` int(11) UNSIGNED NOT NULL,
  `no` int(11) DEFAULT NULL,
  `title` varchar(512) NOT NULL,
  `description` text DEFAULT NULL,
  `content` mediumtext DEFAULT NULL,
  `image` text DEFAULT NULL,
  `slug` varchar(512) NOT NULL,
  `status` int(2) UNSIGNED NOT NULL,
  `meta_description` text DEFAULT NULL,
  `meta_title` varchar(512) DEFAULT NULL,
  `meta_keywords` text DEFAULT NULL,
  `id_post_lv1` int(11) NOT NULL,
  `id_post_lv2` int(11) DEFAULT NULL,
  `id_post_lv3` int(11) DEFAULT NULL,
  `author` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `post_lv1s`
--

CREATE TABLE `post_lv1s` (
  `id` int(11) UNSIGNED NOT NULL,
  `no` int(11) DEFAULT NULL,
  `title` varchar(512) NOT NULL,
  `description` text DEFAULT NULL,
  `content` mediumtext DEFAULT NULL,
  `image` text DEFAULT NULL,
  `slug` varchar(512) NOT NULL,
  `status` int(2) UNSIGNED NOT NULL,
  `meta_description` text DEFAULT NULL,
  `meta_title` varchar(512) DEFAULT NULL,
  `meta_keywords` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `post_lv2s`
--

CREATE TABLE `post_lv2s` (
  `id` int(11) UNSIGNED NOT NULL,
  `no` int(11) DEFAULT NULL,
  `title` varchar(512) NOT NULL,
  `description` text DEFAULT NULL,
  `content` mediumtext DEFAULT NULL,
  `image` text DEFAULT NULL,
  `slug` varchar(512) NOT NULL,
  `status` int(2) UNSIGNED NOT NULL,
  `meta_description` text DEFAULT NULL,
  `meta_title` varchar(512) DEFAULT NULL,
  `meta_keywords` text DEFAULT NULL,
  `id_post_lv1` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `post_lv3s`
--

CREATE TABLE `post_lv3s` (
  `id` int(11) UNSIGNED NOT NULL,
  `no` int(11) DEFAULT NULL,
  `title` varchar(512) NOT NULL,
  `description` text DEFAULT NULL,
  `content` mediumtext DEFAULT NULL,
  `image` text DEFAULT NULL,
  `slug` varchar(512) NOT NULL,
  `status` int(2) UNSIGNED NOT NULL,
  `meta_description` text DEFAULT NULL,
  `meta_title` varchar(512) DEFAULT NULL,
  `meta_keywords` text DEFAULT NULL,
  `id_post_lv1` int(11) NOT NULL,
  `id_post_lv2` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `post_relation_product`
--

CREATE TABLE `post_relation_product` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `id_product` bigint(20) UNSIGNED NOT NULL,
  `id_post` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `price_books`
--

CREATE TABLE `price_books` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `id_kiotviet_book` int(10) UNSIGNED NOT NULL,
  `book_description` varchar(256) NOT NULL,
  `no` int(11) NOT NULL,
  `status` tinyint(4) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `products`
--

CREATE TABLE `products` (
  `id` int(11) UNSIGNED NOT NULL,
  `no` int(11) DEFAULT NULL,
  `bar_code` varchar(50) DEFAULT NULL,
  `title` varchar(512) NOT NULL,
  `full_title` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `brand` varchar(255) DEFAULT NULL,
  `author` varchar(256) DEFAULT NULL,
  `content` mediumtext DEFAULT NULL,
  `image` text DEFAULT NULL,
  `allow_sale` tinyint(2) NOT NULL,
  `gallery` text DEFAULT NULL,
  `slug` varchar(512) NOT NULL,
  `status` int(2) UNSIGNED NOT NULL,
  `meta_title` varchar(512) DEFAULT NULL,
  `meta_description` text DEFAULT NULL,
  `meta_keywords` text DEFAULT NULL,
  `id_master_product` int(11) DEFAULT NULL,
  `id_master_unit` int(11) DEFAULT NULL,
  `id_kiotviet_lv1` int(11) NOT NULL,
  `id_kiotviet_lv2` int(11) DEFAULT NULL,
  `id_kiotviet_lv3` int(11) DEFAULT NULL,
  `id_kiotviet` int(11) NOT NULL,
  `image_kiotviet` text DEFAULT NULL,
  `update_kiotviet` varchar(50) NOT NULL,
  `code_kiotviet` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `tax_product_code` varchar(255) DEFAULT NULL,
  `warranty` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `product_attributes`
--

CREATE TABLE `product_attributes` (
  `id` int(11) NOT NULL,
  `id_kiotviet_product` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `value` text NOT NULL,
  `update_kiotviet` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `product_images`
--

CREATE TABLE `product_images` (
  `id` int(11) NOT NULL,
  `id_kiotviet_product` int(11) NOT NULL,
  `image` text NOT NULL,
  `thumb` text NOT NULL,
  `update_kiotviet` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `product_image_file`
--

CREATE TABLE `product_image_file` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `id_kiotviet_product` bigint(20) UNSIGNED NOT NULL,
  `image` text NOT NULL,
  `thumb` text NOT NULL,
  `update_kiotviet` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `product_inventories`
--

CREATE TABLE `product_inventories` (
  `id` int(11) NOT NULL,
  `id_kiotviet_product` int(11) NOT NULL,
  `branch_id` int(11) NOT NULL,
  `branch_name` varchar(255) DEFAULT NULL,
  `cost` float(19,4) NOT NULL,
  `on_hand` double NOT NULL DEFAULT 0,
  `reserved` bigint(20) NOT NULL DEFAULT 0,
  `actual_reserved` bigint(20) NOT NULL DEFAULT 0,
  `min_quantity` bigint(20) NOT NULL DEFAULT 0,
  `max_quantity` bigint(20) NOT NULL DEFAULT 0,
  `status` int(2) NOT NULL,
  `update_kiotviet` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `product_lv1s`
--

CREATE TABLE `product_lv1s` (
  `id` int(11) UNSIGNED NOT NULL,
  `no` int(11) DEFAULT NULL,
  `title` varchar(512) NOT NULL,
  `description` text DEFAULT NULL,
  `content` mediumtext DEFAULT NULL,
  `image` text DEFAULT NULL,
  `slug` varchar(512) NOT NULL,
  `status` int(2) UNSIGNED NOT NULL,
  `meta_description` text DEFAULT NULL,
  `meta_title` varchar(512) DEFAULT NULL,
  `meta_keywords` text DEFAULT NULL,
  `id_kiotviet` int(11) NOT NULL,
  `update_kiotviet` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `product_lv2s`
--

CREATE TABLE `product_lv2s` (
  `id` int(11) UNSIGNED NOT NULL,
  `no` int(11) DEFAULT NULL,
  `title` varchar(512) NOT NULL,
  `description` text DEFAULT NULL,
  `content` mediumtext DEFAULT NULL,
  `image` text DEFAULT NULL,
  `slug` varchar(512) NOT NULL,
  `status` int(2) UNSIGNED NOT NULL,
  `meta_description` text DEFAULT NULL,
  `meta_title` varchar(512) DEFAULT NULL,
  `meta_keywords` text DEFAULT NULL,
  `id_kiotviet_lv1` int(11) NOT NULL,
  `id_kiotviet` int(11) NOT NULL,
  `update_kiotviet` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `product_lv3s`
--

CREATE TABLE `product_lv3s` (
  `id` int(11) UNSIGNED NOT NULL,
  `no` int(11) DEFAULT NULL,
  `title` varchar(512) NOT NULL,
  `description` text DEFAULT NULL,
  `content` mediumtext DEFAULT NULL,
  `image` text DEFAULT NULL,
  `slug` varchar(512) NOT NULL,
  `status` int(2) UNSIGNED NOT NULL,
  `meta_description` text DEFAULT NULL,
  `meta_title` varchar(512) DEFAULT NULL,
  `meta_keywords` text DEFAULT NULL,
  `id_kiotviet_lv1` int(11) NOT NULL,
  `id_kiotviet_lv2` int(11) NOT NULL,
  `id_kiotviet` int(11) NOT NULL,
  `update_kiotviet` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `product_prices`
--

CREATE TABLE `product_prices` (
  `id` int(10) UNSIGNED NOT NULL,
  `id_kiotviet_product` int(10) UNSIGNED NOT NULL,
  `id_kiotviet_book` int(10) UNSIGNED NOT NULL,
  `book_description` varchar(256) NOT NULL,
  `price` float(19,4) UNSIGNED NOT NULL,
  `status` float(19,4) UNSIGNED NOT NULL,
  `update_kiotviet` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `product_units`
--

CREATE TABLE `product_units` (
  `id` int(11) NOT NULL,
  `id_kiotviet_product` int(11) NOT NULL,
  `unit` varchar(50) DEFAULT NULL,
  `type` varchar(50) NOT NULL,
  `weight` float(19,4) DEFAULT NULL,
  `conversion_value` float(19,4) NOT NULL,
  `update_kiotviet` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `profile_addresses`
--

CREATE TABLE `profile_addresses` (
  `id` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_city` int(11) NOT NULL,
  `id_dictrict` int(11) NOT NULL,
  `id_block` int(11) NOT NULL,
  `line_one` varchar(255) NOT NULL,
  `receiver_name` varchar(50) NOT NULL,
  `receiver_phone` varchar(50) NOT NULL,
  `type` tinyint(4) NOT NULL,
  `default` tinyint(4) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `rating_articles`
--

CREATE TABLE `rating_articles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `article_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `point` int(11) NOT NULL,
  `message` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `rating_products`
--

CREATE TABLE `rating_products` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `point` int(11) NOT NULL,
  `message` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `recruitments`
--

CREATE TABLE `recruitments` (
  `id` int(11) UNSIGNED NOT NULL,
  `no` int(11) DEFAULT NULL,
  `title` varchar(512) NOT NULL,
  `description` text DEFAULT NULL,
  `content` mediumtext DEFAULT NULL,
  `image` text DEFAULT NULL,
  `slug` varchar(512) NOT NULL,
  `status` int(2) UNSIGNED NOT NULL,
  `meta_description` text DEFAULT NULL,
  `meta_title` varchar(512) DEFAULT NULL,
  `meta_keywords` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `sendo_attributes`
--

CREATE TABLE `sendo_attributes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sendo_id` bigint(20) UNSIGNED NOT NULL,
  `sendo_category_id` bigint(20) UNSIGNED NOT NULL,
  `control_type` varchar(512) NOT NULL,
  `name` varchar(512) NOT NULL,
  `is_required` tinyint(1) NOT NULL,
  `is_checkout` tinyint(1) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `sendo_attribute_values`
--

CREATE TABLE `sendo_attribute_values` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sendo_id` bigint(20) NOT NULL,
  `sendo_attribute_id` bigint(20) UNSIGNED NOT NULL,
  `value` varchar(255) DEFAULT NULL,
  `is_selected` tinyint(1) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `sendo_categories`
--

CREATE TABLE `sendo_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sendo_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(512) NOT NULL,
  `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
  `level` enum('1','2','3','4') NOT NULL,
  `is_config_variant` tinyint(1) NOT NULL,
  `is_self_shipping` tinyint(1) NOT NULL,
  `is_product_type` tinyint(1) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `sendo_category_queue`
--

CREATE TABLE `sendo_category_queue` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sendo_id` bigint(20) UNSIGNED NOT NULL,
  `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
  `last_sync_date` datetime NOT NULL,
  `status` enum('pending','running','completed','error') NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `sendo_sync_with_group_lv3s`
--

CREATE TABLE `sendo_sync_with_group_lv3s` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `product_lv3_id` bigint(20) UNSIGNED NOT NULL,
  `sendo_lv2_id` bigint(20) UNSIGNED NOT NULL,
  `sendo_lv3_id` bigint(20) UNSIGNED NOT NULL,
  `sendo_lv4_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `services`
--

CREATE TABLE `services` (
  `id` int(11) UNSIGNED NOT NULL,
  `no` int(11) DEFAULT NULL,
  `title` varchar(512) NOT NULL,
  `description` text DEFAULT NULL,
  `content` mediumtext DEFAULT NULL,
  `image` text DEFAULT NULL,
  `slug` varchar(512) NOT NULL,
  `status` int(2) UNSIGNED NOT NULL,
  `meta_description` text DEFAULT NULL,
  `meta_title` varchar(512) DEFAULT NULL,
  `meta_keywords` text DEFAULT NULL,
  `id_service_lv1` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `service_lv1s`
--

CREATE TABLE `service_lv1s` (
  `id` int(11) UNSIGNED NOT NULL,
  `no` int(11) DEFAULT NULL,
  `title` varchar(512) NOT NULL,
  `description` text DEFAULT NULL,
  `content` mediumtext DEFAULT NULL,
  `image` text DEFAULT NULL,
  `slug` varchar(512) NOT NULL,
  `status` int(2) UNSIGNED NOT NULL,
  `meta_description` text DEFAULT NULL,
  `meta_title` varchar(512) DEFAULT NULL,
  `meta_keywords` varchar(512) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `socials`
--

CREATE TABLE `socials` (
  `id` int(11) UNSIGNED NOT NULL,
  `no` int(11) DEFAULT NULL,
  `title` varchar(512) NOT NULL,
  `slug` varchar(512) NOT NULL,
  `description` text DEFAULT NULL,
  `image` text DEFAULT NULL,
  `link` varchar(512) NOT NULL,
  `status` int(2) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `stores`
--

CREATE TABLE `stores` (
  `id` int(11) UNSIGNED NOT NULL,
  `id_kiotviet` int(11) NOT NULL,
  `no` int(11) DEFAULT NULL,
  `name` varchar(512) NOT NULL,
  `slug` varchar(512) NOT NULL,
  `description` text DEFAULT NULL,
  `image` text DEFAULT NULL,
  `address` varchar(512) NOT NULL,
  `phone` varchar(512) NOT NULL,
  `map` text DEFAULT NULL,
  `status` int(2) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `submit_form_logs`
--

CREATE TABLE `submit_form_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ip` varchar(255) NOT NULL,
  `time` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `submit_form_restrictions`
--

CREATE TABLE `submit_form_restrictions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ip` varchar(255) NOT NULL,
  `restrict_status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `supports`
--

CREATE TABLE `supports` (
  `id` int(11) UNSIGNED NOT NULL,
  `no` int(11) DEFAULT NULL,
  `title` varchar(512) NOT NULL,
  `description` text DEFAULT NULL,
  `content` mediumtext DEFAULT NULL,
  `image` text DEFAULT NULL,
  `slug` varchar(512) NOT NULL,
  `status` int(2) UNSIGNED NOT NULL,
  `meta_description` text DEFAULT NULL,
  `meta_title` varchar(512) DEFAULT NULL,
  `meta_keywords` varchar(512) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tax`
--

CREATE TABLE `tax` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `tax_code` varchar(255) NOT NULL,
  `value` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `test_crons`
--

CREATE TABLE `test_crons` (
  `id` int(11) UNSIGNED NOT NULL,
  `content` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tiktokcategories`
--

CREATE TABLE `tiktokcategories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `is_leaf` tinyint(1) NOT NULL DEFAULT 1,
  `local_display_name` varchar(255) NOT NULL,
  `parent_id` bigint(20) UNSIGNED NOT NULL,
  `level` int(11) NOT NULL,
  `status` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`status`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tiktok_images`
--

CREATE TABLE `tiktok_images` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `id_kiotviet` int(10) UNSIGNED DEFAULT NULL,
  `uri` varchar(255) DEFAULT NULL,
  `url` varchar(255) DEFAULT NULL,
  `width` int(11) DEFAULT NULL,
  `height` int(11) DEFAULT NULL,
  `use_case` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tiktok_info_autho`
--

CREATE TABLE `tiktok_info_autho` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `app_key` varchar(255) NOT NULL,
  `app_secret` varchar(255) NOT NULL,
  `auth_code` varchar(255) NOT NULL,
  `grant_type` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tiktok_products`
--

CREATE TABLE `tiktok_products` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sku` varchar(50) DEFAULT NULL,
  `id_product_tiktok` varchar(50) DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tiktok_sync_with_group_lv3s`
--

CREATE TABLE `tiktok_sync_with_group_lv3s` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_lv3_id` bigint(20) UNSIGNED NOT NULL,
  `tiktok_lv1_id` bigint(20) UNSIGNED NOT NULL,
  `tiktok_lv2_id` bigint(20) UNSIGNED NOT NULL,
  `tiktok_lv3_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `image` text DEFAULT NULL,
  `first_name` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `last_name` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci DEFAULT NULL,
  `gender` varchar(255) DEFAULT NULL,
  `birthday` varchar(255) DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `occupation` varchar(255) DEFAULT NULL,
  `company` varchar(255) DEFAULT NULL,
  `social_id` varchar(255) DEFAULT NULL,
  `social_token` varchar(255) DEFAULT NULL,
  `social_img` varchar(500) DEFAULT NULL,
  `roles` varchar(255) DEFAULT NULL,
  `actived` int(1) NOT NULL,
  `source` varchar(70) DEFAULT NULL,
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `user_activations`
--

CREATE TABLE `user_activations` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `code` varchar(255) NOT NULL,
  `completed` tinyint(1) NOT NULL DEFAULT 0,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `user_password_resets`
--

CREATE TABLE `user_password_resets` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `code` varchar(255) NOT NULL,
  `completed` int(1) NOT NULL DEFAULT 0,
  `updated_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `user_permissions`
--

CREATE TABLE `user_permissions` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `slug` varchar(50) NOT NULL,
  `code` int(3) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `group` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='permit access';

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `user_reminders`
--

CREATE TABLE `user_reminders` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `code` varchar(255) NOT NULL,
  `completed` tinyint(1) NOT NULL DEFAULT 0,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `user_roles`
--

CREATE TABLE `user_roles` (
  `id` int(10) UNSIGNED NOT NULL,
  `no` int(11) DEFAULT 0,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `permissions` text DEFAULT NULL,
  `status` tinyint(2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `viettel_map_national_codes`
--

CREATE TABLE `viettel_map_national_codes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `national_code` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `viettelpost_code` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `viettel_map_national_code_district`
--

CREATE TABLE `viettel_map_national_code_district` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `viettelpost_district_code` varchar(255) NOT NULL,
  `national_city_code` varchar(255) NOT NULL,
  `viettelpost_city_code` varchar(255) NOT NULL,
  `name_district` varchar(255) NOT NULL,
  `national_district_code` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `viettel_post_cities`
--

CREATE TABLE `viettel_post_cities` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `province_id` varchar(255) NOT NULL,
  `province_code` varchar(255) NOT NULL,
  `province_name` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `viettel_post_districts`
--

CREATE TABLE `viettel_post_districts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `district_id` varchar(255) NOT NULL,
  `district_name` varchar(255) NOT NULL,
  `province_id` varchar(255) NOT NULL,
  `district_value` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `address_blocks`
--
ALTER TABLE `address_blocks`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `address_cities`
--
ALTER TABLE `address_cities`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `address_dictricts`
--
ALTER TABLE `address_dictricts`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `banners`
--
ALTER TABLE `banners`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `comments`
--
ALTER TABLE `comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `comments_parent_id_foreign` (`parent_id`);

--
-- Chỉ mục cho bảng `comment_discounts`
--
ALTER TABLE `comment_discounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `comment_discounts_transaction_id_product_id_unique` (`transaction_id`,`product_id`),
  ADD KEY `comment_discounts_user_id_foreign` (`user_id`);

--
-- Chỉ mục cho bảng `common_indices`
--
ALTER TABLE `common_indices`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `contacts`
--
ALTER TABLE `contacts`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `custom_price`
--
ALTER TABLE `custom_price`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `custom_price_id_product_id_book` (`id_kiotviet_product`,`id_kiotviet_book`);

--
-- Chỉ mục cho bảng `delivery_units`
--
ALTER TABLE `delivery_units`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `delivery_units_code_unique` (`code`);

--
-- Chỉ mục cho bảng `discounts`
--
ALTER TABLE `discounts`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `discount_groups`
--
ALTER TABLE `discount_groups`
  ADD PRIMARY KEY (`id`),
  ADD KEY `discount_groups_discount_id_foreign` (`discount_id`),
  ADD KEY `discount_groups_product_lv3_id_foreign` (`product_lv3_id`);

--
-- Chỉ mục cho bảng `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Chỉ mục cho bảng `favorites`
--
ALTER TABLE `favorites`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `ghn_map_national_code_cities`
--
ALTER TABLE `ghn_map_national_code_cities`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `ghn_map_national_code_districts`
--
ALTER TABLE `ghn_map_national_code_districts`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `ghn_map_national_code_wards`
--
ALTER TABLE `ghn_map_national_code_wards`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `giao_hang_nhanh_cities`
--
ALTER TABLE `giao_hang_nhanh_cities`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `giao_hang_nhanh_cities_province_id_unique` (`province_id`);

--
-- Chỉ mục cho bảng `giao_hang_nhanh_district`
--
ALTER TABLE `giao_hang_nhanh_district`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `giao_hang_nhanh_district_district_id_unique` (`district_id`);

--
-- Chỉ mục cho bảng `giao_hang_nhanh_wards`
--
ALTER TABLE `giao_hang_nhanh_wards`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `giao_hang_nhanh_wards_ward_code_unique` (`ward_code`);

--
-- Chỉ mục cho bảng `group_discounts`
--
ALTER TABLE `group_discounts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `group_discounts_transaction_id_foreign` (`transaction_id`),
  ADD KEY `group_discounts_product_lv3_id_foreign` (`product_lv3_id`);

--
-- Chỉ mục cho bảng `introductions`
--
ALTER TABLE `introductions`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Chỉ mục cho bảng `kiot_sync_locks`
--
ALTER TABLE `kiot_sync_locks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kiot_sync_locks_name_unique` (`name`);

--
-- Chỉ mục cho bảng `meta_pages`
--
ALTER TABLE `meta_pages`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `options`
--
ALTER TABLE `options`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `options_name_unique` (`name`);

--
-- Chỉ mục cho bảng `order_carts`
--
ALTER TABLE `order_carts`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `order_transactions`
--
ALTER TABLE `order_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_transactions_delivery_unit_code_foreign` (`delivery_unit_code`);

--
-- Chỉ mục cho bảng `order_transaction_details`
--
ALTER TABLE `order_transaction_details`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_transaction_details_id_transaction_id_product_unique` (`id_transaction`,`id_product`);

--
-- Chỉ mục cho bảng `order_transaction_states`
--
ALTER TABLE `order_transaction_states`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `policies`
--
ALTER TABLE `policies`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `posters`
--
ALTER TABLE `posters`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `posts`
--
ALTER TABLE `posts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_id_post_lv1` (`id_post_lv1`),
  ADD KEY `idx_id_post_lv2` (`id_post_lv2`);

--
-- Chỉ mục cho bảng `post_lv1s`
--
ALTER TABLE `post_lv1s`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `post_lv2s`
--
ALTER TABLE `post_lv2s`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `post_lv3s`
--
ALTER TABLE `post_lv3s`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `post_relation_product`
--
ALTER TABLE `post_relation_product`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `price_books`
--
ALTER TABLE `price_books`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD UNIQUE KEY `products_id_product` (`id_kiotviet`),
  ADD KEY `idx_id_kiot_product_lv1` (`id_kiotviet_lv1`),
  ADD KEY `idx_id_kiot_product_lv2` (`id_kiotviet_lv2`),
  ADD KEY `idx_id_kiot_product_lv3` (`id_kiotviet_lv3`),
  ADD KEY `idx_active_product` (`allow_sale`,`status`,`id_master_product`,`update_kiotviet`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Chỉ mục cho bảng `product_attributes`
--
ALTER TABLE `product_attributes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_id_kiot_product` (`id_kiotviet_product`);

--
-- Chỉ mục cho bảng `product_images`
--
ALTER TABLE `product_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_id_kiot_product` (`id_kiotviet_product`);

--
-- Chỉ mục cho bảng `product_image_file`
--
ALTER TABLE `product_image_file`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `product_inventories`
--
ALTER TABLE `product_inventories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_id_kiot_product` (`id_kiotviet_product`);

--
-- Chỉ mục cho bảng `product_lv1s`
--
ALTER TABLE `product_lv1s`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Chỉ mục cho bảng `product_lv2s`
--
ALTER TABLE `product_lv2s`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `idx_id_kiot_product_lv1` (`id_kiotviet_lv1`);

--
-- Chỉ mục cho bảng `product_lv3s`
--
ALTER TABLE `product_lv3s`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `idx_id_kiot_product_lv2` (`id_kiotviet_lv2`);

--
-- Chỉ mục cho bảng `product_prices`
--
ALTER TABLE `product_prices`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_id_kiot_product` (`id_kiotviet_product`);

--
-- Chỉ mục cho bảng `product_units`
--
ALTER TABLE `product_units`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_id_kiot_product` (`id_kiotviet_product`);

--
-- Chỉ mục cho bảng `profile_addresses`
--
ALTER TABLE `profile_addresses`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `rating_articles`
--
ALTER TABLE `rating_articles`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `rating_products`
--
ALTER TABLE `rating_products`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `recruitments`
--
ALTER TABLE `recruitments`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `sendo_attributes`
--
ALTER TABLE `sendo_attributes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sendo_attributes_sendo_id_unique` (`sendo_id`),
  ADD KEY `sendo_attributes_sendo_category_id_foreign` (`sendo_category_id`),
  ADD KEY `sendo_attributes_control_type_index` (`control_type`),
  ADD KEY `sendo_attributes_name_index` (`name`);

--
-- Chỉ mục cho bảng `sendo_attribute_values`
--
ALTER TABLE `sendo_attribute_values`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sendo_attribute_values_sendo_id_unique` (`sendo_id`),
  ADD KEY `sendo_attribute_values_sendo_attribute_id_foreign` (`sendo_attribute_id`);

--
-- Chỉ mục cho bảng `sendo_categories`
--
ALTER TABLE `sendo_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sendo_categories_sendo_id_unique` (`sendo_id`),
  ADD KEY `sendo_categories_name_index` (`name`),
  ADD KEY `sendo_categories_parent_id_foreign` (`parent_id`);

--
-- Chỉ mục cho bảng `sendo_category_queue`
--
ALTER TABLE `sendo_category_queue`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sendo_category_queue_sendo_id_unique` (`sendo_id`),
  ADD KEY `sendo_category_queue_parent_id_foreign` (`parent_id`);

--
-- Chỉ mục cho bảng `sendo_sync_with_group_lv3s`
--
ALTER TABLE `sendo_sync_with_group_lv3s`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sendo_sync_with_group_lv3s_product_lv3_id_unique` (`product_lv3_id`);

--
-- Chỉ mục cho bảng `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `service_lv1s`
--
ALTER TABLE `service_lv1s`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `socials`
--
ALTER TABLE `socials`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `stores`
--
ALTER TABLE `stores`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `submit_form_logs`
--
ALTER TABLE `submit_form_logs`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `submit_form_restrictions`
--
ALTER TABLE `submit_form_restrictions`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `supports`
--
ALTER TABLE `supports`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `tax`
--
ALTER TABLE `tax`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `tax_tax_code_unique` (`tax_code`);

--
-- Chỉ mục cho bảng `test_crons`
--
ALTER TABLE `test_crons`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `tiktokcategories`
--
ALTER TABLE `tiktokcategories`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `tiktok_images`
--
ALTER TABLE `tiktok_images`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `tiktok_info_autho`
--
ALTER TABLE `tiktok_info_autho`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `tiktok_products`
--
ALTER TABLE `tiktok_products`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `tiktok_sync_with_group_lv3s`
--
ALTER TABLE `tiktok_sync_with_group_lv3s`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD UNIQUE KEY `facebook_id` (`social_id`);

--
-- Chỉ mục cho bảng `user_activations`
--
ALTER TABLE `user_activations`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `user_password_resets`
--
ALTER TABLE `user_password_resets`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `user_permissions`
--
ALTER TABLE `user_permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Chỉ mục cho bảng `user_reminders`
--
ALTER TABLE `user_reminders`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `user_roles`
--
ALTER TABLE `user_roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `title` (`name`);

--
-- Chỉ mục cho bảng `viettel_map_national_codes`
--
ALTER TABLE `viettel_map_national_codes`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `viettel_map_national_code_district`
--
ALTER TABLE `viettel_map_national_code_district`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `viettel_post_cities`
--
ALTER TABLE `viettel_post_cities`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `viettel_post_cities_province_id_unique` (`province_id`);

--
-- Chỉ mục cho bảng `viettel_post_districts`
--
ALTER TABLE `viettel_post_districts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `viettel_post_districts_province_id_foreign` (`province_id`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `address_blocks`
--
ALTER TABLE `address_blocks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `address_cities`
--
ALTER TABLE `address_cities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `address_dictricts`
--
ALTER TABLE `address_dictricts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `banners`
--
ALTER TABLE `banners`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `comments`
--
ALTER TABLE `comments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `comment_discounts`
--
ALTER TABLE `comment_discounts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `common_indices`
--
ALTER TABLE `common_indices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `contacts`
--
ALTER TABLE `contacts`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `custom_price`
--
ALTER TABLE `custom_price`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `delivery_units`
--
ALTER TABLE `delivery_units`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `discounts`
--
ALTER TABLE `discounts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `discount_groups`
--
ALTER TABLE `discount_groups`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `favorites`
--
ALTER TABLE `favorites`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `ghn_map_national_code_cities`
--
ALTER TABLE `ghn_map_national_code_cities`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `ghn_map_national_code_districts`
--
ALTER TABLE `ghn_map_national_code_districts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `ghn_map_national_code_wards`
--
ALTER TABLE `ghn_map_national_code_wards`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `giao_hang_nhanh_cities`
--
ALTER TABLE `giao_hang_nhanh_cities`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `giao_hang_nhanh_district`
--
ALTER TABLE `giao_hang_nhanh_district`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `giao_hang_nhanh_wards`
--
ALTER TABLE `giao_hang_nhanh_wards`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `group_discounts`
--
ALTER TABLE `group_discounts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `introductions`
--
ALTER TABLE `introductions`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `kiot_sync_locks`
--
ALTER TABLE `kiot_sync_locks`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `meta_pages`
--
ALTER TABLE `meta_pages`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `options`
--
ALTER TABLE `options`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `order_carts`
--
ALTER TABLE `order_carts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `order_transactions`
--
ALTER TABLE `order_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `order_transaction_details`
--
ALTER TABLE `order_transaction_details`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `order_transaction_states`
--
ALTER TABLE `order_transaction_states`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `policies`
--
ALTER TABLE `policies`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `posters`
--
ALTER TABLE `posters`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `posts`
--
ALTER TABLE `posts`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `post_lv1s`
--
ALTER TABLE `post_lv1s`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `post_lv2s`
--
ALTER TABLE `post_lv2s`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `post_lv3s`
--
ALTER TABLE `post_lv3s`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `post_relation_product`
--
ALTER TABLE `post_relation_product`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `price_books`
--
ALTER TABLE `price_books`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `product_attributes`
--
ALTER TABLE `product_attributes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `product_images`
--
ALTER TABLE `product_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `product_image_file`
--
ALTER TABLE `product_image_file`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `product_inventories`
--
ALTER TABLE `product_inventories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `product_lv1s`
--
ALTER TABLE `product_lv1s`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `product_lv2s`
--
ALTER TABLE `product_lv2s`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `product_lv3s`
--
ALTER TABLE `product_lv3s`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `product_prices`
--
ALTER TABLE `product_prices`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `product_units`
--
ALTER TABLE `product_units`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `profile_addresses`
--
ALTER TABLE `profile_addresses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `rating_articles`
--
ALTER TABLE `rating_articles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `rating_products`
--
ALTER TABLE `rating_products`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `recruitments`
--
ALTER TABLE `recruitments`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `sendo_attributes`
--
ALTER TABLE `sendo_attributes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `sendo_attribute_values`
--
ALTER TABLE `sendo_attribute_values`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `sendo_categories`
--
ALTER TABLE `sendo_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `sendo_category_queue`
--
ALTER TABLE `sendo_category_queue`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `sendo_sync_with_group_lv3s`
--
ALTER TABLE `sendo_sync_with_group_lv3s`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `services`
--
ALTER TABLE `services`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `service_lv1s`
--
ALTER TABLE `service_lv1s`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `socials`
--
ALTER TABLE `socials`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `stores`
--
ALTER TABLE `stores`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `submit_form_logs`
--
ALTER TABLE `submit_form_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `submit_form_restrictions`
--
ALTER TABLE `submit_form_restrictions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `supports`
--
ALTER TABLE `supports`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `tax`
--
ALTER TABLE `tax`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `test_crons`
--
ALTER TABLE `test_crons`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `tiktokcategories`
--
ALTER TABLE `tiktokcategories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `tiktok_images`
--
ALTER TABLE `tiktok_images`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `tiktok_info_autho`
--
ALTER TABLE `tiktok_info_autho`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `tiktok_products`
--
ALTER TABLE `tiktok_products`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `tiktok_sync_with_group_lv3s`
--
ALTER TABLE `tiktok_sync_with_group_lv3s`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `user_activations`
--
ALTER TABLE `user_activations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `user_password_resets`
--
ALTER TABLE `user_password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `user_reminders`
--
ALTER TABLE `user_reminders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `user_roles`
--
ALTER TABLE `user_roles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `viettel_map_national_codes`
--
ALTER TABLE `viettel_map_national_codes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `viettel_map_national_code_district`
--
ALTER TABLE `viettel_map_national_code_district`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `viettel_post_cities`
--
ALTER TABLE `viettel_post_cities`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `viettel_post_districts`
--
ALTER TABLE `viettel_post_districts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Ràng buộc đối với các bảng kết xuất
--

--
-- Ràng buộc cho bảng `comments`
--
ALTER TABLE `comments`
  ADD CONSTRAINT `comments_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `comments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ràng buộc cho bảng `comment_discounts`
--
ALTER TABLE `comment_discounts`
  ADD CONSTRAINT `comment_discounts_transaction_id_product_id_foreign` FOREIGN KEY (`transaction_id`,`product_id`) REFERENCES `order_transaction_details` (`id_transaction`, `id_product`),
  ADD CONSTRAINT `comment_discounts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Ràng buộc cho bảng `custom_price`
--
ALTER TABLE `custom_price`
  ADD CONSTRAINT `custom_price_id_kiotviet_product_foreign` FOREIGN KEY (`id_kiotviet_product`) REFERENCES `products` (`id_kiotviet`) ON DELETE CASCADE;

--
-- Ràng buộc cho bảng `discount_groups`
--
ALTER TABLE `discount_groups`
  ADD CONSTRAINT `discount_groups_discount_id_foreign` FOREIGN KEY (`discount_id`) REFERENCES `discounts` (`id`),
  ADD CONSTRAINT `discount_groups_product_lv3_id_foreign` FOREIGN KEY (`product_lv3_id`) REFERENCES `product_lv3s` (`id`);

--
-- Ràng buộc cho bảng `group_discounts`
--
ALTER TABLE `group_discounts`
  ADD CONSTRAINT `group_discounts_product_lv3_id_foreign` FOREIGN KEY (`product_lv3_id`) REFERENCES `discount_groups` (`product_lv3_id`),
  ADD CONSTRAINT `group_discounts_transaction_id_foreign` FOREIGN KEY (`transaction_id`) REFERENCES `order_transactions` (`id`);

--
-- Ràng buộc cho bảng `order_transactions`
--
ALTER TABLE `order_transactions`
  ADD CONSTRAINT `order_transactions_delivery_unit_code_foreign` FOREIGN KEY (`delivery_unit_code`) REFERENCES `delivery_units` (`code`);

--
-- Ràng buộc cho bảng `sendo_attributes`
--
ALTER TABLE `sendo_attributes`
  ADD CONSTRAINT `sendo_attributes_sendo_category_id_foreign` FOREIGN KEY (`sendo_category_id`) REFERENCES `sendo_categories` (`sendo_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ràng buộc cho bảng `sendo_attribute_values`
--
ALTER TABLE `sendo_attribute_values`
  ADD CONSTRAINT `sendo_attribute_values_sendo_attribute_id_foreign` FOREIGN KEY (`sendo_attribute_id`) REFERENCES `sendo_attributes` (`sendo_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ràng buộc cho bảng `sendo_categories`
--
ALTER TABLE `sendo_categories`
  ADD CONSTRAINT `sendo_categories_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `sendo_categories` (`sendo_id`) ON DELETE SET NULL ON UPDATE SET NULL;

--
-- Ràng buộc cho bảng `sendo_category_queue`
--
ALTER TABLE `sendo_category_queue`
  ADD CONSTRAINT `sendo_category_queue_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `sendo_categories` (`sendo_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ràng buộc cho bảng `viettel_post_districts`
--
ALTER TABLE `viettel_post_districts`
  ADD CONSTRAINT `viettel_post_districts_province_id_foreign` FOREIGN KEY (`province_id`) REFERENCES `viettel_post_cities` (`province_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
