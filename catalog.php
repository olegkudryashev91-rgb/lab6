<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Каталог — TechStore';
$activePage = 'catalog';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $productId = (int)$_POST['product_id'];
    $quantity = max(1, (int)$_POST['quantity']);
    $sessionToken = session_id();
    $userId = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

    if ($userId) {
        $check = $conn->prepare("SELECT id, quantity FROM cart_items WHERE user_id = ? AND product_id = ?");
        $check->bind_param('ii', $userId, $productId);
    } else {
        $check = $conn->prepare("SELECT id, quantity FROM cart_items WHERE session_token = ? AND user_id IS NULL AND product_id = ?");
        $check->bind_param('si', $sessionToken, $productId);
    }
    $check->execute();
    $existing = $check->get_result()->fetch_assoc();

    if ($existing) {
        $newQty = (int)$existing['quantity'] + $quantity;
        $stmt = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE id = ?");
        $stmt->bind_param('ii', $newQty, $existing['id']);
        $stmt->execute();
    } else {
        if ($userId) {
            $stmt = $conn->prepare("INSERT INTO cart_items (user_id, session_token, product_id, quantity, added_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->bind_param('isii', $userId, $sessionToken, $productId, $quantity);
        } else {
            $stmt = $conn->prepare("INSERT INTO cart_items (user_id, session_token, product_id, quantity, added_at) VALUES (NULL, ?, ?, ?, NOW())");
            $stmt->bind_param('sii', $sessionToken, $productId, $quantity);
        }
        $stmt->execute();
    }
    flash_set('Товар добавлен в корзину.');
    header('Location: catalog.php');
    exit;
}

$categories = $conn->query("SELECT id, name FROM categories ORDER BY name");
$suppliers = $conn->query("SELECT id, name FROM suppliers ORDER BY name");

$search = trim($_GET['search'] ?? '');
$categoryId = (int)($_GET['category_id'] ?? 0);
$supplierId = (int)($_GET['supplier_id'] ?? 0);
$brand = trim($_GET['brand'] ?? '');
$minPrice = trim($_GET['min_price'] ?? '');
$maxPrice = trim($_GET['max_price'] ?? '');
$sort = ($_GET['sort'] ?? 'price_asc');

$sql = "
    SELECT p.*, c.name AS category_name, s.name AS supplier_name, s.country
    FROM products p
    INNER JOIN categories c ON c.id = p.category_id
    INNER JOIN suppliers s ON s.id = p.supplier_id
    WHERE 1=1
";
$params = [];
$types = '';

if ($search !== '') {
    $sql .= " AND (p.name LIKE ? OR p.product_type LIKE ? OR p.description LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like; $params[] = $like; $params[] = $like;
    $types .= 'sss';
}
if ($categoryId > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $categoryId;
    $types .= 'i';
}
if ($supplierId > 0) {
    $sql .= " AND p.supplier_id = ?";
    $params[] = $supplierId;
    $types .= 'i';
}
if ($brand !== '') {
    $sql .= " AND p.brand = ?";
    $params[] = $brand;
    $types .= 's';
}
if ($minPrice !== '') {
    $sql .= " AND p.price >= ?";
    $params[] = (float)$minPrice;
    $types .= 'd';
}
if ($maxPrice !== '') {
    $sql .= " AND p.price <= ?";
    $params[] = (float)$maxPrice;
    $types .= 'd';
}

$orderSql = ' ORDER BY p.price ASC';
if ($sort === 'price_desc') $orderSql = ' ORDER BY p.price DESC';
elseif ($sort === 'name_asc') $orderSql = ' ORDER BY p.name ASC';
$sql .= $orderSql;

$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$products = $stmt->get_result();

require_once __DIR__ . '/../includes/header.php';
?>

<style>
/* Стили для красивой формы и карточек */
.filter-box {
    background: #fff;
    padding: 25px;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.05);
    margin-bottom: 30px;
}

.filter-grid {
    display: grid;
    grid-template-columns: 1fr 1fr; /* Две колонки по умолчанию */
    gap: 20px;
}

.filter-grid .full-width {
    grid-column: 1 / -1; /* Занимает всю ширину */
}

.form-control {
    width: 100%;
    padding: 12px 16px;
    border: 1px solid #e2e8f0;
    border-radius: 30px; /* Закругленные углы как на фото */
    background-color: #f8fafc;
    font-size: 14px;
    transition: all 0.3s ease;
    outline: none;
    box-sizing: border-box;
}

.form-control:focus {
    border-color: #f0a500;
    background-color: #fff;
    box-shadow: 0 0 0 3px rgba(240, 165, 0, 0.15);
}

label {
    display: block;
    font-weight: 600;
    margin-bottom: 6px;
    color: #334155;
    font-size: 13px;
}

.price-group {
    display: flex;
    align-items: flex-end;
    gap: 10px;
}

.price-group .form-control {
    flex: 1;
    min-width: 0;
}

.price-separator {
    font-weight: bold;
    color: #94a3b8;
    margin-bottom: 10px;
}

.filter-actions {
    grid-column: 1 / -1;
    display: flex;
    gap: 12px;
    margin-top: 10px;
}

.btn-filter {
    padding: 12px 30px;
    border-radius: 30px;
    font-weight: 600;
    border: none;
    cursor: pointer;
    transition: 0.3s;
    font-size: 14px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.btn-primary {
    background: #F59E0B; /* Оранжевый "золотой" */
    color: white;
    box-shadow: 0 4px 10px rgba(245, 158, 11, 0.3);
}

.btn-primary:hover {
    background: #D97706;
    transform: translateY(-2px);
}

.btn-secondary {
    background: #94a3b8;
    color: white;
}

.btn-secondary:hover {
    background: #64748b;
}

/* Адаптация под мобильные */
@media (max-width: 768px) {
    .filter-grid { grid-template-columns: 1fr; }
}
</style>

<section class="card">
    <h2 class="page-title">Каталог электроники</h2><br>
    <p>Используйте фильтры, чтобы подобрать идеальный гаджет.</p>
</section>

<!-- КРАСИВЫЙ БЛОК ФИЛЬТРАЦИИ -->
<section class="filter-box">
    <form method="GET">
        <div class="filter-grid">
            
            <div class="full-width">
                <label>Поиск</label>
                <input type="text" name="search" class="form-control" value="<?php echo e($search); ?>" placeholder="Название товара">
            </div>

            <div>
                <label>Категория</label>
                <select name="category_id" class="form-control">
                    <option value="0">Все категории</option>
                    <?php while($cat=$categories->fetch_assoc()): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo $categoryId==$cat['id']?'selected':''; ?>><?php echo e($cat['name']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div>
                <label>Поставщик</label>
                <select name="supplier_id" class="form-control">
                    <option value="0">Все бренды</option>
                    <?php while($sup=$suppliers->fetch_assoc()): ?>
                        <option value="<?php echo $sup['id']; ?>" <?php echo $supplierId==$sup['id']?'selected':''; ?>><?php echo e($sup['name']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>

            <!-- Группировка цены -->
            <div class="price-group">
                <div style="flex:1;">
                    <label>Цена от</label>
                    <input type="number" name="min_price" class="form-control" value="<?php echo e($minPrice); ?>" placeholder="0">
                </div>
                <div style="flex:1;">
                    <label>Цена до</label>
                    <input type="number" name="max_price" class="form-control" value="<?php echo e($maxPrice); ?>" placeholder="∞">
                </div>
            </div>

            <!-- Сортировка -->
            <div>
                <label>Сортировка</label>
                <select name="sort" class="form-control">
                    <option value="price_asc" <?php echo $sort=='price_asc'?'selected':''; ?>>Сначала дешёвые</option>
                    <option value="price_desc" <?php echo $sort=='price_desc'?'selected':''; ?>>Сначала дорогие</option>
                    <option value="name_asc" <?php echo $sort=='name_asc'?'selected':''; ?>>По названию (А-Я)</option>
                </select>
            </div>

            <!-- КНОПКИ -->
            <div class="filter-actions">
                <button class="btn-filter btn-primary" type="submit">Показать</button>
                <a href="catalog.php" class="btn-filter btn-secondary">Сбросить</a>
            </div>

        </div>
    </form>
</section>

<!-- Стилизованная сетка товаров -->
<style>
.product-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 25px;
    margin-top: 20px;
}
.product-card {
    background: #fff;
    padding: 20px;
    border-radius: 16px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    transition: transform 0.2s, box-shadow 0.2s;
    display: flex;
    flex-direction: column;
}
.product-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.08);
}
.product-card img {
    border-radius: 8px;
    margin-bottom: 10px;
    width: 100%;
    height: auto;
    object-fit: contain;
}
.product-card .badge {
    color: #64748b;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 4px;
}
.product-card h3 {
    font-size: 18px;
    margin: 5px 0;
    font-weight: 600;
}
.product-card p {
    color: #64748b;
    font-size: 13px;
    flex-grow: 1;
}
.product-card .price {
    font-size: 22px;
    font-weight: bold;
    color: #1e293b;
    margin: 10px 0;
}
.product-card .actions {
    display: flex;
    gap: 10px;
    align-items: center;
    margin-top: auto;
}
.product-card .actions input[type="number"] {
    width: 60px;
    padding: 6px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
}
.product-card .btn-small {
    background: #1e293b;
    color: white;
    padding: 8px 15px;
    border: none;
    border-radius: 30px;
    cursor: pointer;
    font-size: 12px;
    transition: background 0.2s;
}
.product-card .btn-small:hover {
    background: #0f172a;
}
</style>

<div class="product-grid">
    <?php if ($products->num_rows > 0): ?>
        <?php while ($p = $products->fetch_assoc()): ?>
            <article class="product-card">
                <?php echo product_img($p['photo'], $p['name']); ?>
                <span class="badge"><?php echo e($p['category_name']); ?> · <?php echo e($p['brand']); ?></span>
                <h3><?php echo e($p['name']); ?></h3>
                <p><?php echo e($p['description']); ?></p>
                <div class="price"><?php echo money($p['price']); ?></div>
                <form method="POST" class="actions">
                    <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                    <input type="number" name="quantity" value="1" min="1">
                    <button class="btn-small" type="submit" name="add_to_cart">В корзину</button>
                </form>
            </article>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="card" style="width:100%; text-align:center; padding: 40px;">
            <p>По выбранным параметрам товары не найдены.</p>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
