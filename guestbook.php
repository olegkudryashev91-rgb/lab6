<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Отзывы покупателей — TechStore';
$activePage = 'guestbook';
$currentUser = current_user($conn);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $author = trim($_POST['author_name'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $userId = $currentUser ? (int)$currentUser['id'] : null;
    if ($author === '') $errors[] = 'Введите имя.';
    if ($message === '') $errors[] = 'Введите сообщение.';
    if (!$errors) {
        $stmt = $conn->prepare("INSERT INTO guestbook (user_id, author_name, message, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param('iss', $userId, $author, $message);
        $stmt->execute();
        flash_set('Отзыв добавлен.');
        header('Location: guestbook.php');
        exit;
    }
}

$records = $conn->query("
    SELECT g.author_name, g.message, g.created_at, u.login
    FROM guestbook g
    LEFT JOIN users u ON u.id = g.user_id
    ORDER BY g.created_at DESC
");

require_once __DIR__ . '/../includes/header.php';
?>

<style>
/* Стили для красивой формы отзывов */
.guestbook-form-container {
    background: #fff;
    padding: 30px;
    border-radius: 16px;
    box-shadow: 0 2px 15px rgba(0,0,0,0.05);
    margin-bottom: 30px;
}

.guestbook-form-container h2 {
    font-size: 26px;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 20px;
}

.guestbook-form {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.form-group label {
    font-weight: 600;
    color: #334155;
    font-size: 16px;
}

/* Элегантные поля ввода */
.form-control {
    width: 100%;
    padding: 12px 20px;
    border: 1px solid #d1d5db;
    border-radius: 30px;
    font-size: 15px;
    background-color: #ffffff;
    transition: border-color 0.3s, box-shadow 0.3s;
    box-sizing: border-box;
    outline: none;
}

.form-control:focus {
    border-color: #F59E0B;
    box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.15);
}

/* Текстовое поле */
textarea.form-control {
    border-radius: 20px;
    min-height: 120px;
    resize: vertical;
}

/* Оранжевая кнопка */
.btn-submit {
    align-self: flex-start;
    padding: 12px 40px;
    border-radius: 30px;
    font-weight: 700;
    font-size: 16px;
    background: #F59E0B;
    color: #1e293b;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 10px rgba(245, 158, 11, 0.25);
}

.btn-submit:hover {
    background: #d97706;
    transform: translateY(-2px);
}

/* Блок с отзывами */
.reviews-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.review-item {
    background: #fff;
    padding: 20px;
    border-radius: 16px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    border-left: 4px solid #F59E0B;
}

.review-author {
    font-weight: 700;
    color: #1e293b;
    font-size: 16px;
}

.review-date {
    color: #94a3b8;
    font-size: 13px;
    margin-left: 8px;
}

.review-text {
    margin-top: 8px;
    color: #334155;
    line-height: 1.5;
}

@media (max-width: 768px) {
    .btn-submit {
        width: 100%;
        align-self: stretch;
    }
}
</style>

<section class="card">
    <h2 class="page-title">Отзывы покупателей</h2><br>
    <p>Оставьте свой отзыв о магазине, качестве товаров или сервисе. Нам важно ваше мнение!</p>
</section>

<?php if ($errors): ?>
    <div class="flash error"><?php foreach($errors as $e) echo "<div>".e($e)."</div>"; ?></div>
<?php endif; ?>

<!-- Обновленная форма -->
<section class="guestbook-form-container">
    <h2>Оставить отзыв</h2>
    <form method="POST" class="guestbook-form">
        <div class="form-group">
            <label for="author_name">Имя</label>
            <input type="text" id="author_name" name="author_name" class="form-control" required placeholder="Введите ваше имя" value="<?php echo e($_POST['author_name'] ?? ($currentUser['login'] ?? '')); ?>">
        </div>
        
        <div class="form-group">
            <label for="message">Сообщение</label>
            <textarea id="message" name="message" class="form-control" required placeholder="Расскажите о вашем опыте"><?php echo e($_POST['message'] ?? ''); ?></textarea>
        </div>
        
        <button class="btn-submit" type="submit">Опубликовать</button>
    </form>
</section>

<!-- Список отзывов -->
<section class="card">
    <h2>Что говорят наши клиенты</h2>
    <?php if ($records->num_rows === 0): ?>
        <p>Пока нет отзывов. Будьте первым!</p>
    <?php else: ?>
        <div class="reviews-list">
            <?php while ($record = $records->fetch_assoc()): ?>
                <div class="review-item">
                    <div>
                        <span class="review-author"><?php echo e($record['author_name']); ?></span>
                        <span class="review-date">· <?php echo e($record['created_at']); ?></span>
                    </div>
                    <div class="review-text"><?php echo nl2br(e($record['message'])); ?></div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
