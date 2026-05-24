<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Контакты — TechStore';
$activePage = 'contacts';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    if ($name === '') $errors[] = 'Введите имя.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Введите корректный e-mail.';
    if ($subject === '') $errors[] = 'Введите тему.';
    if ($message === '') $errors[] = 'Введите сообщение.';
    if (!$errors) {
        $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, subject, message, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param('ssss', $name, $email, $subject, $message);
        $stmt->execute();
        @mail('info@techstore.local', $subject, $message, 'From: ' . $email);
        flash_set('Сообщение отправлено. Мы свяжемся с вами.');
        header('Location: contacts.php');
        exit;
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<style>
/* Стили для красивой формы контактов */
.contact-card h2 {
    font-size: 28px;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 20px;
}

.contact-form {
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

/* Элегантные закругленные поля ввода */
.form-control {
    width: 100%;
    padding: 12px 20px;
    border: 1px solid #d1d5db;
    border-radius: 30px; /* Скругление как на скриншоте */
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

/* Для текстового поля "Сообщение" чуть другое скругление */
textarea.form-control {
    border-radius: 20px;
    min-height: 120px;
    resize: vertical;
}

/* Красивая оранжевая кнопка */
.btn-submit {
    align-self: flex-start; /* Кнопка слева как на скриншоте */
    padding: 12px 40px;
    border-radius: 30px;
    font-weight: 700;
    font-size: 16px;
    background: #F59E0B; /* Оранжевый цвет */
    color: #1e293b; /* Темный текст для контраста */
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 10px rgba(245, 158, 11, 0.25);
}

.btn-submit:hover {
    background: #d97706;
    transform: translateY(-2px);
}

/* Блок с контактами в красивом стиле */
.contacts-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 30px;
}

.contact-item {
    background: white;
    padding: 20px;
    border-radius: 16px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    text-align: center;
}

.contact-item h3 {
    font-size: 16px;
    margin-bottom: 5px;
    color: #334155;
}

.contact-item p {
    color: #1e293b;
    font-weight: 500;
}

@media (max-width: 768px) {
    .contacts-grid {
        grid-template-columns: 1fr;
    }
    .btn-submit {
        width: 100%;
        align-self: stretch;
    }
}
</style>

<section class="card">
    <h2 class="page-title">Контакты</h2>
    <p>Есть вопросы по заказу, доставке или гарантии? Напишите нам — мы ответим в течение 24 часов.</p>
</section>

<?php if ($errors): ?>
    <div class="flash error"><?php foreach($errors as $e) echo "<div>".e($e)."</div>"; ?></div>
<?php endif; ?>

<!-- Красивая сетка контактов -->
<section class="contacts-grid">
    <div class="contact-item">
        <h3>📞 Телефон</h3>
        <p>+7 (495) 000-00-00</p>
    </div>
    <div class="contact-item">
        <h3>✉️ E-mail</h3>
        <p>info@techstore.local</p>
    </div>
    <div class="contact-item">
        <h3>📍 Адрес</h3>
        <p>Москва, Технопарк, ул. Электронная, д. 1</p>
    </div>
</section>

<!-- Обновленная форма -->
<section class="card contact-card">
    <h2>Связаться с нами</h2>
    <form method="POST" class="contact-form">
        <div class="form-group">
            <label for="name">Имя</label>
            <input type="text" id="name" name="name" class="form-control" required placeholder="Введите ваше имя" value="<?php echo e($_POST['name'] ?? ''); ?>">
        </div>
        
        <div class="form-group">
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" class="form-control" required placeholder="example@mail.com" value="<?php echo e($_POST['email'] ?? ''); ?>">
        </div>
        
        <div class="form-group">
            <label for="subject">Тема</label>
            <input type="text" id="subject" name="subject" class="form-control" required placeholder="Кратко о чем вопрос" value="<?php echo e($_POST['subject'] ?? ''); ?>">
        </div>
        
        <div class="form-group">
            <label for="message">Сообщение</label>
            <textarea id="message" name="message" class="form-control" required placeholder="Опишите вашу проблему или вопрос"><?php echo e($_POST['message'] ?? ''); ?></textarea>
        </div>
        
        <button class="btn-submit" type="submit">Отправить</button>
    </form>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
