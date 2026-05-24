<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

$currentUser = current_user($conn);
$cartTotal = cart_count($conn);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?php echo e($pageTitle ?? 'TechStore — интернет-магазин электроники'); ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="/techstore/css/style.css">
</head>
<body>
<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', 'Roboto', Arial, sans-serif;
    background: #f5f7fa;
    color: #1e2a3a;
}

.wrapper {
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}

.container {
    width: min(1280px, calc(100% - 40px));
    margin: 0 auto;
}

.site-header {
    background: linear-gradient(135deg, #1e2a3a 0%, #0f1a24 100%);
    color: #fff;
    padding: 22px 0;
    box-shadow: 0 8px 20px rgba(0,0,0,0.1);
}

.header-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
}

.logo {
    color: #fff;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 12px;
}

.logo-mark {
    width: 52px;
    height: 52px;
    background: #f39c12;
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 900;
    font-size: 28px;
    color: #1e2a3a;
}

.logo strong {
    font-size: 28px;
    letter-spacing: 1px;
}

.logo small {
    font-size: 13px;
    opacity: 0.8;
}

.header-actions {
    display: flex;
    gap: 12px;
    align-items: center;
    flex-wrap: wrap;
}

.cart-link, .user-pill {
    background: rgba(255,255,255,0.15);
    padding: 8px 16px;
    border-radius: 40px;
    text-decoration: none;
    color: #fff;
    font-weight: 600;
    transition: 0.2s;
}

.cart-link:hover, .user-pill:hover {
    background: #f39c12;
    color: #1e2a3a;
}

.plain-link {
    color: #fff;
    text-decoration: none;
    font-weight: 500;
}

.btn {
    border: none;
    border-radius: 40px;
    background: #2c3e50;
    color: #fff;
    cursor: pointer;
    display: inline-block;
    font-weight: 700;
    padding: 10px 20px;
    text-decoration: none;
    transition: 0.2s;
}

.btn:hover {
    background: #f39c12;
    color: #1e2a3a;
}

.btn-success {
    background: #f39c12;
    color: #1e2a3a;
}
.btn-success:hover {
    background: #e67e22;
    color: #fff;
}

.btn-danger {
    background: #e74c3c;
}
.btn-danger:hover {
    background: #c0392b;
}

.btn-secondary {
    background: #7f8c8d;
}

.site-nav {
    background: #fff;
    border-bottom: 1px solid #e2e8f0;
    box-shadow: 0 2px 6px rgba(0,0,0,0.05);
}

.nav-row {
    display: flex;
    gap: 8px;
    padding: 12px 0;
    flex-wrap: wrap;
}

.nav-row a {
    padding: 10px 18px;
    border-radius: 40px;
    color: #2c3e50;
    font-weight: 600;
    text-decoration: none;
    transition: 0.2s;
}

.nav-row a:hover, .nav-row a.active {
    background: #f39c12;
    color: #1e2a3a;
}

.card, .filter-box, .form-card, .notice {
    background: #fff;
    border-radius: 24px;
    box-shadow: 0 8px 24px rgba(0,0,0,0.05);
    padding: 24px;
    margin: 20px 0;
}

.hero {
    background: linear-gradient(105deg, #ffffff 0%, #f0f4f8 100%);
    border-radius: 32px;
    padding: 48px;
    margin: 20px 0;
    box-shadow: 0 12px 32px rgba(0,0,0,0.08);
}

.hero h1 {
    font-size: 48px;
    color: #1e2a3a;
    margin: 16px 0;
}

.eyebrow {
    color: #f39c12;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 2px;
}

.stats-grid, .grid-3 {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 24px;
}

.product-grid, .gallery-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 24px;
}

.product-card {
    background: #fff;
    border-radius: 24px;
    padding: 16px;
    box-shadow: 0 6px 14px rgba(0,0,0,0.05);
    transition: transform 0.2s;
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.product-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 16px 32px rgba(0,0,0,0.1);
}

.product-img, .gallery-img {
    width: 100%;
    height: 180px;
    object-fit: contain;
    background: #f8fafc;
    border-radius: 20px;
    padding: 12px;
}

.price {
    font-size: 22px;
    font-weight: 800;
    color: #f39c12;
}

.badge {
    background: #f1c40f20;
    color: #e67e22;
    padding: 6px 12px;
    border-radius: 40px;
    font-size: 13px;
    font-weight: 700;
    display: inline-block;
    width: fit-content;
}

input, select, textarea {
    border: 1px solid #cbd5e1;
    border-radius: 16px;
    padding: 12px 16px;
    font-family: inherit;
    background: #fff;
}

input:focus, select:focus, textarea:focus {
    outline: none;
    border-color: #f39c12;
    box-shadow: 0 0 0 3px rgba(243,156,18,0.2);
}

.table-wrap {
    overflow-x: auto;
}
table {
    width: 100%;
    border-collapse: collapse;
}
th, td {
    padding: 14px 12px;
    border-bottom: 1px solid #e2e8f0;
    text-align: left;
}
th {
    background: #1e2a3a;
    color: white;
}

.site-footer {
    background: #0f1720;
    color: #94a3b8;
    padding: 24px 0;
    margin-top: 40px;
}
.footer-row {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
}

@media (max-width: 1000px) {
    .product-grid, .gallery-grid, .stats-grid, .grid-3 {
        grid-template-columns: repeat(2, 1fr);
    }
}
@media (max-width: 680px) {
    .product-grid, .gallery-grid, .stats-grid, .grid-3 {
        grid-template-columns: 1fr;
    }
    .hero h1 { font-size: 32px; }
}
</style>
<div class="wrapper">
<header class="site-header">
    <div class="container header-row">
        <a class="logo" href="<?php echo e(url_to('index.php')); ?>">
            <span class="logo-mark">T</span>
            <span>
                <strong>TechStore</strong>
                <small>цифровая техника и аксессуары</small>
            </span>
        </a>
        <div class="header-actions">
            <a class="cart-link" href="<?php echo e(url_to('pages/cart.php')); ?>">🛒 Корзина: <?php echo $cartTotal; ?></a>
            <?php if ($currentUser): ?>
                <a class="user-pill" href="<?php echo e(url_to('pages/profile.php')); ?>">👤 <?php echo e($currentUser['login']); ?></a>
                <a class="plain-link" href="<?php echo e(url_to('auth/logout.php')); ?>">Выход</a>
            <?php else: ?>
                <a class="plain-link" href="<?php echo e(url_to('auth/login.php')); ?>">Вход</a>
                <a class="btn btn-small" href="<?php echo e(url_to('auth/register.php')); ?>">Регистрация</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<nav class="site-nav">
    <div class="container nav-row">
        <a class="<?php echo active($activePage ?? '', 'home'); ?>" href="<?php echo e(url_to('index.php')); ?>">Главная</a>
        <a class="<?php echo active($activePage ?? '', 'about'); ?>" href="<?php echo e(url_to('pages/about.php')); ?>">О магазине</a>
        <a class="<?php echo active($activePage ?? '', 'gallery'); ?>" href="<?php echo e(url_to('pages/gallery.php')); ?>">Галерея</a>
        <a class="<?php echo active($activePage ?? '', 'catalog'); ?>" href="<?php echo e(url_to('pages/catalog.php')); ?>">Каталог</a>
        <a class="<?php echo active($activePage ?? '', 'cart'); ?>" href="<?php echo e(url_to('pages/cart.php')); ?>">Корзина</a>
        <a class="<?php echo active($activePage ?? '', 'guestbook'); ?>" href="<?php echo e(url_to('pages/guestbook.php')); ?>">Отзывы</a>
        <a class="<?php echo active($activePage ?? '', 'contacts'); ?>" href="<?php echo e(url_to('pages/contacts.php')); ?>">Контакты</a>
    </div>
</nav>

<main class="content">
    <div class="container">
        <?php flash_show(); ?>
