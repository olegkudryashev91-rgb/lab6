<?php
require_once __DIR__ . '/../includes/config.php';
$pageTitle = 'О магазине — TechStore';
$activePage = 'about';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="card">
    <h2 class="page-title">О магазине TechStore</h2><br>
    <p>
        TechStore — это современный интернет-магазин цифровой техники и электроники.
        Мы предлагаем только оригинальные смартфоны, ноутбуки, планшеты, наушники,
        аксессуары и другие гаджеты от ведущих брендов: Apple, Samsung, Sony, Xiaomi, Logitech, Microsoft.
    </p>
    <p>
        Наша цель — сделать покупку гаджетов удобной, безопасной и выгодной.
        У нас вы найдёте актуальные модели по конкурентным ценам, с гарантией и быстрой доставкой.
    </p>
</section>

<section class="grid-3">
    <div class="card">
        <h3>📱 Смартфоны</h3><br>
        <p>iPhone, Galaxy, Xiaomi, Google Pixel — новинки и проверенные модели.</p>
    </div>
    <div class="card">
        <h3>💻 Ноутбуки и планшеты</h3><br>
        <p>MacBook, Surface, iPad, игровые и ультрабуки для работы и развлечений.</p>
    </div>
    <div class="card">
        <h3>🎧 Аксессуары</h3><br>
        <p>Наушники, колонки, мыши, клавиатуры, чехлы, зарядные устройства.</p>
    </div>
</section>

<section class="notice">
    TechStore — только проверенная электроника с официальной гарантией. Быстрая доставка по всей России.
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
