<?php
declare(strict_types=1);
$pageTitle = 'Journal d\'activité';
$activePage = 'logs';
require __DIR__ . '/includes/header.php';

$res = $connection->query(
    'SELECT al.action, al.created_at, a.email '
    . 'FROM admin_logs al '
    . 'LEFT JOIN admins a ON a.id = al.admin_id '
    . 'ORDER BY al.created_at DESC '
    . 'LIMIT 200'
);

$logs = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
?>

<section class="dashboard">
    <h1>Journal d'activité</h1>
    <p style="color: var(--muted);">Suivez en temps réel toutes les opérations réalisées dans le back-office.</p>

    <div class="table-card">
        <table>
            <thead>
                <tr>
                    <th>Action</th>
                    <th>Administrateur</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="3" class="empty-state">Aucune action enregistrée pour le moment.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?= sanitize($log['action']); ?></td>
                            <td><?= sanitize($log['email'] ?? 'Compte supprimé'); ?></td>
                            <td><?= sanitize(date('d/m/Y H:i', strtotime($log['created_at']))); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>


