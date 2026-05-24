<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Демонстрация обработки ошибок — TechStore';
$activePage = '';
$demo = $_GET['demo'] ?? '';
$dbMessage = '';

if ($demo === 'warning') {
    trigger_error('Тестовая нефатальная ошибка для ЛР5', E_USER_WARNING);
}
if ($demo === 'db_ok') {
    try {
        $unsafeLogin = "admin' OR '1'='1";
        $stmt = safe_prepare($conn, 'SELECT id, login FROM users WHERE login = ?');
        $stmt->bind_param('s', $unsafeLogin);
        $stmt->execute();
        $result = $stmt->get_result();
        $dbMessage = 'Защищенный запрос выполнен. Записей найдено: ' . $result->num_rows . '. SQL-инъекция не сработала, потому что значение передано параметром.';
    } catch (mysqli_sql_exception $exception) {
        $dbMessage = 'Ошибка защищенного запроса: ' . $exception->getMessage();
    }
}
if ($demo === 'db_error') {
    try {
        $conn->query('INSERT INTO not_existing_table(name) VALUES ("test")');
    } catch (mysqli_sql_exception $exception) {
        lab5_log_error('Демонстрационная ошибка БД', $exception->getMessage(), __FILE__, __LINE__);
        $dbMessage = 'Перехвачена ошибка БД: ' . $exception->getMessage();
    }
}
if ($demo === 'fatal') {
    undefined_lab5_function();
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="form-card">
    <h2>Тестирование обработчика ошибок</h2>
    <p>Эта страница демонстрирует работу пользовательского обработчика ошибок, логирование и защиту от SQL-инъекций.</p>
    <?php lab5_flash_runtime_errors(); ?>
    <?php if ($dbMessage): ?><div class="flash"><?php echo e($dbMessage); ?></div><?php endif; ?>
    <div class="actions">
        <a class="btn" href="error_demo.php?demo=warning">Нефатальная ошибка</a>
        <a class="btn btn-success" href="error_demo.php?demo=db_ok">Защита от SQL-инъекции</a>
        <a class="btn btn-secondary" href="error_demo.php?demo=db_error">Ошибка запроса к БД</a>
        <a class="btn btn-danger" href="error_demo.php?demo=fatal">Фатальная ошибка</a>
    </div>
</section>

<section class="notice">
    <h3>Примеры для отчета</h3>
    <p><strong>Нефатальная ошибка</strong> перехватывается set_error_handler и выводится в блоке flash.</p>
    <p><strong>Ошибка БД</strong> перехватывается через try/catch для mysqli_sql_exception и записывается в журнал.</p>
    <p><strong>SQL-инъекция</strong> проверяется строкой <code>admin' OR '1'='1</code>, которая передаётся в подготовленный запрос как параметр.</p>
    <p><strong>Фатальная ошибка</strong> обрабатывается через register_shutdown_function.</p>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
