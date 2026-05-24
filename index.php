<?php
require_once __DIR__ . '/includes/config.php';
$pageTitle = 'TechStore — интернет-магазин электроники';
$activePage = 'home';

$productsCount = $conn->query("SELECT COUNT(*) AS total FROM products")->fetch_assoc();
$usersCount = $conn->query("SELECT COUNT(*) AS total FROM users")->fetch_assoc();
$ordersCount = $conn->query("SELECT COUNT(*) AS total FROM orders")->fetch_assoc();

$popular = $conn->query("
    SELECT p.id, p.name, p.price, p.photo, c.name AS category_name
    FROM products p
    INNER JOIN categories c ON c.id = p.category_id
    ORDER BY p.id DESC
    LIMIT 4
");

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <span class="eyebrow">Добро пожаловать в TechStore</span>
    <h1>Новейшая электроника и гаджеты</h1><br>
    <p>
        Смартфоны, ноутбуки, наушники, планшеты и аксессуары от ведущих брендов: Apple, Samsung, Sony, Xiaomi и других.<br>
        Быстрая доставка, гарантия, удобный каталог с фильтрами и поиском.
    </p><br>
    <div class="hero-actions">
        <a class="btn btn-success" href="pages/catalog.php">Перейти в каталог</a>
        <?php if (!$currentUser): ?>
            <a class="btn" href="auth/register.php">Создать аккаунт</a>
        <?php else: ?>
            <a class="btn" href="pages/profile.php">Личный кабинет</a>
        <?php endif; ?>
    </div>
</section>

<section class="stats-grid">
    <div class="card stat-card">
        <div class="stat-value"><?php echo (int)$productsCount['total']; ?></div>
        <p>товаров в каталоге</p>
    </div>
    <div class="card stat-card">
        <div class="stat-value"><?php echo (int)$usersCount['total']; ?></div>
        <p>довольных клиентов</p>
    </div>
    <div class="card stat-card">
        <div class="stat-value"><?php echo (int)$ordersCount['total']; ?></div>
        <p>успешных заказов</p>
    </div>
</section>

<section class="grid-3">
    <article class="card">
        <h3>📱 Смартфоны и планшеты</h3><br>
        <p>iPhone, Galaxy, Xiaomi, iPad – модели с лучшими характеристиками.</p>
    </article>
    <article class="card">
        <h3>💻 Ноутбуки и аксессуары</h3><br>
        <p>MacBook, Surface, мыши, клавиатуры, чехлы и зарядные устройства.</p>
    </article>
    <article class="card">
        <h3>🎧 Аудиотехника</h3><br>
        <p>Наушники с шумоподавлением, колонки, гарнитуры для игр и работы.</p>
    </article>
</section>

<?php if ($popular && $popular->num_rows > 0): ?>
<section class="card">
    <div class="card-header">
        <div>
            <h2>🔥 Новинки и хиты продаж</h2><br>
            <p>Самые популярные товары этой недели.</p><br>
        </div>
        <a class="btn btn-small" href="pages/catalog.php">Смотреть все</a>
    </div>
    <div class="product-grid">
        <?php while ($item = $popular->fetch_assoc()): ?>
            <article class="product-card">
                <?php echo product_img($item['photo'], $item['name']); ?>
                <span class="badge"><?php echo e($item['category_name']); ?></span>
                <h3><?php echo e($item['name']); ?></h3>
                <div class="price"><?php echo money($item['price']); ?></div>
                <a class="btn btn-small" href="pages/catalog.php?search=<?php echo urlencode($item['name']); ?>">Подробнее</a>
            </article>
        <?php endwhile; ?>
    </div>
</section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
