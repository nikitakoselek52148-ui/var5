<?php
// Контакты читаются из таблицы contacts.
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/config.php';

$stmt = $pdo->query('SELECT id, name, email, address, working_hours FROM contacts ORDER BY id ASC');
$contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/includes/header.php';
?>

<h1>Контакты</h1>

<?php if (empty($contacts)): ?>
    <p>Контакты пока не добавлены.</p>
<?php else: ?>
    <div class="grid">
        <?php foreach ($contacts as $contact): ?>
            <section class="card">
                <h2><?= auth_e($contact['name']) ?></h2>
                <p>Email: <a href="mailto:<?= auth_e($contact['email']) ?>"><?= auth_e($contact['email']) ?></a></p>
                <p>Адрес: <?= auth_e($contact['address']) ?></p>
                <p>Часы работы: <?= auth_e($contact['working_hours']) ?></p>
            </section>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<p class="notice">Контакты вымышлены и используются только в учебном проекте.</p>

<?php require __DIR__ . '/includes/footer.php'; ?>
