<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (empty($_SESSION['admin_panel_id'])) {
    header('Location: index.php');
    exit;
}

function admin_flash($message, $type = 'success') {
    $_SESSION['admin_flash'] = ['message' => $message, 'type' => $type];
}
function admin_flash_show() {
    if (!empty($_SESSION['admin_flash'])) {
        $flash = $_SESSION['admin_flash'];
        unset($_SESSION['admin_flash']);
        echo '<div class="flash ' . e($flash['type']) . '">' . e($flash['message']) . '</div>';
    }
}

// ========== ОБРАБОТКА POST-ЗАПРОСОВ ==========

// Массовое обновление цены (через проценты)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mass_update_price'])) {
    $selected = $_POST['selected_products'] ?? [];
    $percentChange = (float)str_replace(',', '.', $_POST['percent_change'] ?? '0');
    
    if (!empty($selected) && $percentChange != 0) {
        $ids = implode(',', array_map('intval', $selected));
        // Формула: новая цена = старая цена * (1 + проценты / 100)
        $conn->query("UPDATE products SET price = price * (1 + $percentChange / 100) WHERE id IN ($ids)");
        admin_flash("Цена обновлена для " . count($selected) . " товаров на " . $percentChange . "%.");
    } else {
        admin_flash("Выберите товары и укажите ненулевое значение процента.", 'error');
    }
    $redirect = 'panel.php?' . http_build_query($_GET);
    header("Location: $redirect#products");
    exit;
}

// Inline-редактирование товара (ИСПРАВЛЕНО: строка типов 'sssdiiissi')
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['inline_edit'])) {
    $id = (int)$_POST['product_id'];
    $name = trim($_POST['name']);
    $brand = trim($_POST['brand']);
    $product_type = trim($_POST['product_type']);
    $price = (float)str_replace(',', '.', $_POST['price']);
    $release_year = (int)$_POST['release_year'];
    $supplier_id = (int)$_POST['supplier_id'];
    $category_id = (int)$_POST['category_id'];
    $photo = trim($_POST['photo']);
    $description = trim($_POST['description']);
    
    if ($name && $brand && $product_type && $price > 0 && $supplier_id && $category_id) {
        $stmt = $conn->prepare("UPDATE products SET name=?, brand=?, product_type=?, price=?, release_year=?, supplier_id=?, category_id=?, photo=?, description=? WHERE id=?");
        // Исправлено: 10 символов типов (sssdiiissi)
        $stmt->bind_param('sssdiiissi', $name, $brand, $product_type, $price, $release_year, $supplier_id, $category_id, $photo, $description, $id);
        if ($stmt->execute()) {
            admin_flash("Товар «$name» обновлён.");
        } else {
            admin_flash("Ошибка обновления: " . $stmt->error, 'error');
        }
    } else {
        admin_flash("Ошибка: заполните все обязательные поля.", 'error');
    }
    $redirect = 'panel.php?' . http_build_query($_GET);
    header("Location: $redirect#products");
    exit;
}

// Добавление нового товара
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = trim($_POST['name']);
    $brand = trim($_POST['brand']);
    $product_type = trim($_POST['product_type']);
    $price = (float)str_replace(',', '.', $_POST['price']);
    $release_year = (int)$_POST['release_year'];
    $supplier_id = (int)$_POST['supplier_id'];
    $category_id = (int)$_POST['category_id'];
    $photo = trim($_POST['photo']);
    $description = trim($_POST['description']);
    if ($name && $brand && $product_type && $price > 0 && $supplier_id && $category_id) {
        $stmt = $conn->prepare("INSERT INTO products (name, brand, product_type, price, release_year, supplier_id, category_id, photo, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('sssdiiiss', $name, $brand, $product_type, $price, $release_year, $supplier_id, $category_id, $photo, $description);
        $stmt->execute();
        admin_flash("Товар «$name» добавлен.");
    } else {
        admin_flash("Ошибка: заполните все обязательные поля.", 'error');
    }
    header("Location: panel.php#products");
    exit;
}

// Удаление товара
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product'])) {
    $id = (int)$_POST['product_id'];
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param('i', $id);
    if ($stmt->execute()) {
        admin_flash("Товар удалён.");
    } else {
        admin_flash("Нельзя удалить товар, который есть в заказах.", 'error');
    }
    header("Location: panel.php#products");
    exit;
}

// Обновление статуса заказа
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_order_status') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $status = trim($_POST['status'] ?? '');
    $allowed = ['Новый', 'В обработке', 'Передан в доставку', 'Выполнен', 'Отменен'];
    if ($orderId > 0 && in_array($status, $allowed, true)) {
        $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->bind_param('si', $status, $orderId);
        $stmt->execute();
        admin_flash('Статус заказа обновлен.');
    } else {
        admin_flash('Не удалось обновить статус заказа.', 'error');
    }
    header('Location: panel.php?user_id=' . (int)($_GET['user_id'] ?? 0) . '#orders');
    exit;
}

// ========== ПОЛУЧАЕМ ДАННЫЕ ДЛЯ ФИЛЬТРОВ ==========
$suppliers = $conn->query("SELECT id, name FROM suppliers ORDER BY name");
$categories = $conn->query("SELECT id, name FROM categories ORDER BY name");

// Фильтры для товаров
$filter_brand = $_GET['filter_brand'] ?? '';
$filter_type = trim($_GET['filter_type'] ?? '');
$filter_min_price = (float)($_GET['filter_min_price'] ?? 0);
$filter_max_price = (float)($_GET['filter_max_price'] ?? 0);

$products_query = "SELECT p.*, s.name AS supplier_name, c.name AS category_name 
                   FROM products p 
                   INNER JOIN suppliers s ON s.id = p.supplier_id 
                   INNER JOIN categories c ON c.id = p.category_id 
                   WHERE 1=1";
$params = [];
$types = '';

if ($filter_brand !== '') {
    $products_query .= " AND p.supplier_id = ?";
    $params[] = (int)$filter_brand;
    $types .= 'i';
}
if ($filter_type !== '') {
    $products_query .= " AND p.product_type LIKE ?";
    $params[] = '%' . $filter_type . '%';
    $types .= 's';
}
if ($filter_min_price > 0) {
    $products_query .= " AND p.price >= ?";
    $params[] = $filter_min_price;
    $types .= 'd';
}
if ($filter_max_price > 0) {
    $products_query .= " AND p.price <= ?";
    $params[] = $filter_max_price;
    $types .= 'd';
}
$products_query .= " ORDER BY p.id DESC";
$stmt = $conn->prepare($products_query);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$products = $stmt->get_result();

// Для inline-редактирования
$edit_row_id = isset($_GET['edit_row']) ? (int)$_GET['edit_row'] : 0;

// ========== ЗАКАЗЫ ==========
$selectedUserId = (int)($_GET['user_id'] ?? 0);
$usersForSelect = $conn->query("SELECT id, login, email FROM users WHERE is_admin = 0 ORDER BY login");
if ($selectedUserId > 0) {
    $ordersStmt = $conn->prepare("SELECT o.*, u.login, u.email FROM orders o INNER JOIN users u ON u.id = o.user_id WHERE o.user_id = ? ORDER BY o.order_date DESC");
    $ordersStmt->bind_param('i', $selectedUserId);
    $ordersStmt->execute();
    $orders = $ordersStmt->get_result();
} else {
    $orders = false;
}
$statusList = ['Новый', 'В обработке', 'Передан в доставку', 'Выполнен', 'Отменен'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Административная панель — TechStore</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        /* Общие стили для админки */
        body.admin-shell { background: #f1f5f9; font-family: sans-serif; padding-bottom: 40px; }
        .admin-topbar { background: #1e293b; color: white; padding: 20px 0; margin-bottom: 30px; }
        .admin-topbar .container { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
        .admin-topbar h1 { margin: 0; font-size: 24px; }
        .admin-topbar .muted { opacity: 0.8; font-size: 14px; margin-top: 4px; }
        .admin-topbar .actions { display: flex; gap: 10px; }
        
        .admin-shell .card { background: white; border-radius: 20px; padding: 25px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 30px; }
        .admin-shell .card h2 { margin-top: 0; border-bottom: 2px solid #e2e8f0; padding-bottom: 15px; margin-bottom: 20px; color: #1e293b; }
        
        /* Flash сообщения */
        .flash { padding: 15px 20px; border-radius: 30px; margin-bottom: 20px; border-left: 5px solid; }
        .flash.success { background: #f0fdf4; color: #166534; border-color: #22c55e; }
        .flash.error { background: #fef2f2; color: #991b1b; border-color: #ef4444; }

        /* Панель фильтрации */
        .filter-bar { background: #f8fafc; border-radius: 20px; padding: 20px; display: flex; flex-wrap: wrap; gap: 20px; align-items: flex-end; margin-bottom: 25px; }
        .filter-group { display: flex; flex-direction: column; gap: 6px; min-width: 150px; flex: 1 1 auto; }
        .filter-group label { font-size: 13px; font-weight: 600; color: #334155; }
        .filter-group select, .filter-group input { padding: 12px 16px; border-radius: 30px; border: 1px solid #d1d5db; background: white; font-size: 14px; transition: border-color 0.3s; width: 100%; box-sizing: border-box; outline: none; }
        .filter-group select:focus, .filter-group input:focus { border-color: #F59E0B; box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.15); }

        /* Кнопки */
        .btn { display: inline-block; padding: 10px 25px; border-radius: 30px; font-weight: 600; border: none; cursor: pointer; transition: all 0.3s; text-decoration: none; font-size: 14px; }
        .btn-primary { background: #F59E0B; color: #1e293b; box-shadow: 0 4px 8px rgba(245, 158, 11, 0.25); }
        .btn-primary:hover { background: #d97706; transform: translateY(-2px); }
        .btn-secondary { background: #94a3b8; color: white; }
        .btn-secondary:hover { background: #64748b; }
        .btn-danger { background: #ef4444; color: white; }
        .btn-danger:hover { background: #dc2626; }
        .btn-warning { background: #f59e0b; color: #1e293b; }
        .btn-warning:hover { background: #d97706; }
        .btn-sm { padding: 6px 14px; font-size: 13px; border-radius: 30px; }
        
        /* Таблицы */
        .table-wrap { overflow-x: auto; }
        .admin-table { width: 100%; border-collapse: collapse; font-size: 14px; }
        .admin-table th { background: #f1f5f9; color: #1e293b; font-weight: 700; padding: 14px 12px; text-align: left; white-space: nowrap; border-bottom: 2px solid #e2e8f0; }
        .admin-table td { padding: 14px 12px; border-bottom: 1px solid #e2e8f0; vertical-align: middle; }
        .admin-table tr:last-child td { border-bottom: none; }
        .admin-table .checkbox-col { width: 40px; text-align: center; }
        .admin-table .price { font-weight: 600; color: #1e293b; }
        
        /* Inline-редактирование */
        .editing-row td { background: #fefce8; border-left: 3px solid #F59E0B; }
        .admin-table input, .admin-table select, .admin-table textarea { width: 100%; padding: 8px 12px; border-radius: 20px; border: 1px solid #d1d5db; font-size: 13px; box-sizing: border-box; }
        .admin-table input:focus, .admin-table select:focus, .admin-table textarea:focus { border-color: #F59E0B; outline: none; }
        
        /* Массовое обновление */
        .mass-price-box { background: #f8fafc; border-radius: 20px; padding: 20px; display: flex; flex-wrap: wrap; align-items: flex-end; gap: 20px; margin: 20px 0; }
        
        /* Заказы */
        .order-card { border: 1px solid #e2e8f0; border-radius: 20px; padding: 20px; margin-bottom: 20px; background: white; }
        .order-header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; margin-bottom: 10px; }
        .order-header .total { font-size: 20px; font-weight: 700; color: #1e293b; }
        .order-status-form { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-top: 15px; }
        .order-items { margin-top: 15px; padding-left: 20px; color: #4b5563; }
        .order-items li { margin-bottom: 4px; }
        
        .admin-local-nav { background: white; border-radius: 30px; padding: 15px; margin-bottom: 30px; display: flex; gap: 15px; flex-wrap: wrap; }
        .admin-local-nav a { text-decoration: none; color: #1e293b; font-weight: 600; padding: 8px 20px; border-radius: 30px; background: #f1f5f9; transition: background 0.2s; }
        .admin-local-nav a:hover { background: #e2e8f0; }
        
        @media (max-width: 768px) {
            .admin-topbar .container { flex-direction: column; text-align: center; }
            .admin-topbar .actions { flex-direction: column; width: 100%; }
            .admin-topbar .actions .btn { width: 100%; text-align: center; }
            .filter-group { min-width: 100%; }
        }
    </style>
</head>
<body class="admin-shell">
<header class="admin-topbar">
    <div class="container">
        <div>
            <h1>Административная панель TechStore</h1>
            <div class="muted">Администратор: <?php echo e($_SESSION['admin_panel_login'] ?? 'admin'); ?></div>
        </div>
        <div class="actions">
            <a class="btn btn-secondary" href="../index.php">Открыть сайт</a>
            <a class="btn btn-danger" href="logout.php">Выйти</a>
        </div>
    </div>
</header>

<main class="container content">
    <?php admin_flash_show(); ?>
    
    <nav class="admin-local-nav">
        <a href="#orders">📦 Заказы клиентов</a>
        <a href="#products">🛒 Товары</a>
    </nav>

    <!-- ========== ЗАКАЗЫ ========== -->
    <section class="card" id="orders">
        <h2>📦 Текущие заказы</h2>
        <form method="GET" action="panel.php#orders" class="filter-bar" style="background: white; margin-bottom: 20px; padding: 15px;">
            <div class="filter-group" style="flex: 2;">
                <label>Выберите клиента</label>
                <select name="user_id" required>
                    <option value="">-- клиент --</option>
                    <?php while ($user = $usersForSelect->fetch_assoc()): ?>
                        <option value="<?php echo (int)$user['id']; ?>" <?php echo $selectedUserId === (int)$user['id'] ? 'selected' : ''; ?>>
                            <?php echo e($user['login'] . ' — ' . $user['email']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="filter-group">
                <button class="btn btn-primary" type="submit">Показать заказы</button>
            </div>
        </form>

        <?php if ($selectedUserId <= 0): ?>
            <p class="notice" style="background: #f1f5f9; padding: 15px; border-radius: 20px; text-align: center;">👈 Выберите клиента, чтобы увидеть его заказы.</p>
        <?php elseif (!$orders || $orders->num_rows === 0): ?>
            <p class="notice" style="background: #f1f5f9; padding: 15px; border-radius: 20px; text-align: center;">📭 У выбранного клиента пока нет заказов.</p>
        <?php else: ?>
            <?php while ($order = $orders->fetch_assoc()): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div>
                            <strong>Заказ №<?php echo (int)$order['id']; ?></strong>
                            <div style="color: #64748b; font-size: 14px;"><?php echo e($order['login']); ?> · <?php echo e($order['email']); ?> · <?php echo e($order['order_date']); ?></div>
                        </div>
                        <div class="total"><?php echo money($order['total_amount']); ?></div>
                    </div>
                    <p style="margin: 8px 0;">Получатель: <?php echo e($order['customer_name']); ?>, тел.: <?php echo e($order['phone']); ?>, адрес: <?php echo e($order['address']); ?></p>
                    
                    <form method="POST" class="order-status-form">
                        <input type="hidden" name="action" value="update_order_status">
                        <input type="hidden" name="order_id" value="<?php echo (int)$order['id']; ?>">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <select name="status" style="padding: 8px 16px; border-radius: 30px; border: 1px solid #d1d5db;">
                                <?php foreach ($statusList as $status): ?>
                                    <option value="<?php echo e($status); ?>" <?php echo $order['status'] === $status ? 'selected' : ''; ?>><?php echo e($status); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-primary btn-sm" type="submit">Обновить статус</button>
                        </div>
                    </form>

                    <?php
                    $orderId = (int)$order['id'];
                    $itemsStmt = $conn->prepare("SELECT p.name, oi.quantity, oi.price FROM order_items oi INNER JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ? ORDER BY p.name");
                    $itemsStmt->bind_param('i', $orderId);
                    $itemsStmt->execute();
                    $items = $itemsStmt->get_result();
                    ?>
                    <ul class="order-items">
                        <?php while ($item = $items->fetch_assoc()): ?>
                            <li><?php echo e($item['name']); ?> — <?php echo (int)$item['quantity']; ?> шт. × <?php echo money($item['price']); ?></li>
                        <?php endwhile; ?>
                    </ul>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </section>

    <!-- ========== ТОВАРЫ ========== -->
    <section class="card" id="products">
        <h2>🛒 Управление товарами</h2>
        
        <!-- Форма добавления -->
        <details style="margin-bottom: 30px; border: 1px solid #e2e8f0; border-radius: 30px; padding: 10px;">
            <summary style="cursor: pointer; font-weight: bold; padding: 12px 20px; border-radius: 30px; background: #f1f5f9; text-align: center; list-style: none; display: flex; justify-content: center; gap: 10px;">
                <span>➕ Добавить новый товар</span>
            </summary>
            <form method="POST" class="form-grid" style="margin-top: 20px; display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <input type="hidden" name="add_product" value="1">
                <div class="form-group"><label>Название</label><input type="text" name="name" required class="form-control" style="width:100%; padding:12px 16px; border-radius:30px; border:1px solid #d1d5db;"></div>
                <div class="form-group"><label>Бренд</label><input type="text" name="brand" required class="form-control" style="width:100%; padding:12px 16px; border-radius:30px; border:1px solid #d1d5db;"></div>
                <div class="form-group"><label>Тип товара</label><input type="text" name="product_type" required class="form-control" style="width:100%; padding:12px 16px; border-radius:30px; border:1px solid #d1d5db;"></div>
                <div class="form-group"><label>Цена (₽)</label><input type="number" step="0.01" name="price" required class="form-control" style="width:100%; padding:12px 16px; border-radius:30px; border:1px solid #d1d5db;"></div>
                <div class="form-group"><label>Год выпуска</label><input type="number" name="release_year" value="<?php echo date('Y'); ?>" required class="form-control" style="width:100%; padding:12px 16px; border-radius:30px; border:1px solid #d1d5db;"></div>
                <div class="form-group"><label>Поставщик</label><select name="supplier_id" required class="form-control" style="width:100%; padding:12px 16px; border-radius:30px; border:1px solid #d1d5db;"><?php $sup2 = $conn->query("SELECT id, name FROM suppliers"); while($s=$sup2->fetch_assoc()): ?><option value="<?php echo $s['id']; ?>"><?php echo e($s['name']); ?></option><?php endwhile; ?></select></div>
                <div class="form-group"><label>Категория</label><select name="category_id" required class="form-control" style="width:100%; padding:12px 16px; border-radius:30px; border:1px solid #d1d5db;"><?php $cat2 = $conn->query("SELECT id, name FROM categories"); while($c=$cat2->fetch_assoc()): ?><option value="<?php echo $c['id']; ?>"><?php echo e($c['name']); ?></option><?php endwhile; ?></select></div>
                <div class="form-group"><label>Фото (путь)</label><input type="text" name="photo" placeholder="images/products/photo.jpg" class="form-control" style="width:100%; padding:12px 16px; border-radius:30px; border:1px solid #d1d5db;"></div>
                <div class="form-group" style="grid-column: 1 / -1;"><label>Описание</label><textarea name="description" rows="3" class="form-control" style="width:100%; padding:12px 16px; border-radius:20px; border:1px solid #d1d5db; resize: vertical;"></textarea></div>
                <div class="form-group" style="grid-column: 1 / -1;">
                    <button class="btn btn-primary" type="submit" style="width: 100%;">➕ Добавить товар</button>
                </div>
            </form>
        </details>

        <!-- Фильтр товаров -->
        <div class="filter-bar">
            <form method="GET" action="panel.php#products" style="display: contents;">
                <div class="filter-group">
                    <label>Бренд (поставщик)</label>
                    <select name="filter_brand">
                        <option value="">Все бренды</option>
                        <?php $sup3 = $conn->query("SELECT id, name FROM suppliers"); while($s=$sup3->fetch_assoc()): ?>
                            <option value="<?php echo $s['id']; ?>" <?php echo ($filter_brand == $s['id']) ? 'selected' : ''; ?>><?php echo e($s['name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Тип товара</label>
                    <input type="text" name="filter_type" value="<?php echo e($filter_type); ?>" placeholder="например: Смартфон">
                </div>
                <div class="filter-group">
                    <label>Цена от (₽)</label>
                    <input type="number" step="1" name="filter_min_price" value="<?php echo $filter_min_price ?: ''; ?>" placeholder="0">
                </div>
                <div class="filter-group">
                    <label>Цена до (₽)</label>
                    <input type="number" step="1" name="filter_max_price" value="<?php echo $filter_max_price ?: ''; ?>" placeholder="∞">
                </div>
                <div class="filter-group" style="flex-direction: row; gap: 8px; align-items: flex-end;">
                    <button class="btn btn-primary" type="submit">🔍 Применить</button>
                    <a class="btn btn-secondary" href="panel.php#products">Сбросить</a>
                </div>
            </form>
        </div>

        <!-- Массовое изменение цены -->
        <form method="POST" class="mass-price-box" id="mass_price_form" onsubmit="return confirm('Изменить цену для выбранных товаров?')">
            <input type="hidden" name="mass_update_price" value="1">
            <div class="filter-group" style="flex: 1;">
                <label>Изменить цену на (%)</label>
                <input type="number" step="any" name="percent_change" required
                       placeholder="Например: +10 (увеличение) или -15 (уменьшение)"
                       value="<?php echo e($_POST['percent_change'] ?? ''); ?>">
                <div style="font-size: 12px; color: #64748b; margin-top: 4px;">
                    Положительное число — увеличение, отрицательное — уменьшение.
                </div>
            </div>
            <button class="btn btn-warning" type="submit">💰 Изменить цену выбранным</button>
        </form>

        <!-- Таблица товаров -->
        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th class="checkbox-col"><input type="checkbox" id="select_all" style="width:20px;"></th>
                        <th>ID</th>
                        <th>Название</th>
                        <th>Бренд</th>
                        <th>Тип</th>
                        <th>Цена</th>
                        <th>Год</th>
                        <th>Поставщик</th>
                        <th>Категория</th>
                        <th>Фото</th>
                        <th>Описание</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($products->num_rows === 0): ?>
                        <tr><td colspan="12" style="text-align:center; padding: 30px;">Товары не найдены.</td></tr>
                    <?php else: ?>
                        <?php while ($p = $products->fetch_assoc()):
                            $isEditing = ($edit_row_id == $p['id']);
                        ?>
                            <?php if ($isEditing): ?>
                                <!-- Форма inline-редактирования -->
                                <form method="POST" class="inline-edit-form">
                                    <input type="hidden" name="inline_edit" value="1">
                                    <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                                    <tr class="editing-row">
                                        <td class="checkbox-col"></td>
                                        <td><?php echo $p['id']; ?></td>
                                        <td><input type="text" name="name" value="<?php echo e($p['name']); ?>" required></td>
                                        <td><input type="text" name="brand" value="<?php echo e($p['brand']); ?>" required></td>
                                        <td><input type="text" name="product_type" value="<?php echo e($p['product_type']); ?>" required></td>
                                        <td><input type="number" step="0.01" name="price" value="<?php echo $p['price']; ?>" required></td>
                                        <td><input type="number" name="release_year" value="<?php echo $p['release_year']; ?>" required></td>
                                        <td><select name="supplier_id" required><?php $supAll = $conn->query("SELECT id,name FROM suppliers"); while($sup=$supAll->fetch_assoc()): ?><option value="<?php echo $sup['id']; ?>" <?php echo ($sup['id']==$p['supplier_id'])?'selected':''; ?>><?php echo e($sup['name']); ?></option><?php endwhile; ?></select></td>
                                        <td><select name="category_id" required><?php $catAll = $conn->query("SELECT id,name FROM categories"); while($cat=$catAll->fetch_assoc()): ?><option value="<?php echo $cat['id']; ?>" <?php echo ($cat['id']==$p['category_id'])?'selected':''; ?>><?php echo e($cat['name']); ?></option><?php endwhile; ?></select></td>
                                        <td><input type="text" name="photo" value="<?php echo e($p['photo']); ?>"></td>
                                        <td><textarea name="description" rows="2"><?php echo e($p['description']); ?></textarea></td>
                                        <td style="white-space: nowrap;">
                                            <button class="btn btn-primary btn-sm" type="submit">💾 Сохранить</button>
                                            <a class="btn btn-secondary btn-sm" href="panel.php?<?php echo http_build_query(array_merge($_GET, ['edit_row'=>null])); ?>#products">❌ Отмена</a>
                                        </td>
                                    </tr>
                                </form>
                            <?php else: ?>
                                <!-- Обычная строка -->
                                <tr>
                                    <td class="checkbox-col"><input type="checkbox" name="selected_products[]" value="<?php echo $p['id']; ?>" form="mass_price_form"></td>
                                    <td><?php echo $p['id']; ?></td>
                                    <td><strong><?php echo e($p['name']); ?></strong></td>
                                    <td><?php echo e($p['brand']); ?></td>
                                    <td><?php echo e($p['product_type']); ?></td>
                                    <td class="price"><?php echo money($p['price']); ?></td>
                                    <td><?php echo $p['release_year']; ?></td>
                                    <td><?php echo e($p['supplier_name']); ?></td>
                                    <td><?php echo e($p['category_name']); ?></td>
                                    <td><?php echo $p['photo'] ? e($p['photo']) : '—'; ?></td>
                                    <td style="max-width:200px; overflow:hidden; text-overflow:ellipsis;"><?php echo e(mb_substr($p['description'], 0, 50)); ?></td>
                                    <td style="white-space: nowrap;">
                                        <a class="btn btn-primary btn-sm" href="panel.php?<?php echo http_build_query(array_merge($_GET, ['edit_row'=>$p['id']])); ?>#products">✏️ Ред.</a>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Удалить товар?')">
                                            <input type="hidden" name="delete_product" value="1">
                                            <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                                            <button class="btn btn-danger btn-sm" type="submit">🗑 Удалить</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<script>
    // Выделение всех чекбоксов
    const selectAll = document.getElementById('select_all');
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('input[name="selected_products[]"]');
            checkboxes.forEach(cb => cb.checked = selectAll.checked);
        });
    }
</script>
</body>
</html>
