<?php
declare(strict_types=1);
$pageTitle = 'Avis produits';
$activePage = 'reviews';
require __DIR__ . '/includes/header.php';

$message = '';
$isError = false;

$productsResult = $connection->query('SELECT id, name FROM products ORDER BY name ASC');
$products = $productsResult ? $productsResult->fetch_all(MYSQLI_ASSOC) : [];
$productIndex = [];
foreach ($products as $prod) {
    $productIndex[(int) $prod['id']] = $prod['name'];
}

$filterProductId = null;
if (isset($_GET['product']) && $_GET['product'] !== '') {
    $filterProductId = (int) $_GET['product'];
    if (!isset($productIndex[$filterProductId])) {
        $filterProductId = null;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $intent = $_POST['intent'] ?? '';

    try {
        if ($intent === 'delete') {
            $reviewId = (int) ($_POST['review_id'] ?? 0);

            if ($reviewId <= 0) {
                throw new RuntimeException('Avis introuvable.');
            }

            $stmt = $connection->prepare('DELETE FROM product_reviews WHERE id = ?');

            if (!$stmt) {
                throw new RuntimeException('Impossible de supprimer cet avis.');
            }

            $stmt->bind_param('i', $reviewId);
            $stmt->execute();
            $message = 'Avis supprimé.';
            log_admin_action(sprintf('Suppression avis #%d', $reviewId));
        }
    } catch (Throwable $exception) {
        $isError = true;
        $message = $exception->getMessage() ?: 'Impossible de traiter la requête.';
    }
}

$reviews = [];

$reviewsSql = '
    SELECT r.id, r.product_id, r.author_name, r.avis, r.stars, r.created_at, p.name AS product_name
    FROM product_reviews r
    INNER JOIN products p ON p.id = r.product_id
';

if ($filterProductId) {
    $reviewsSql .= ' WHERE r.product_id = ?';
}

$reviewsSql .= ' ORDER BY r.created_at DESC';

if ($filterProductId) {
    $stmt = $connection->prepare($reviewsSql);
    if ($stmt) {
        $stmt->bind_param('i', $filterProductId);
        $stmt->execute();
        $reviews = $stmt->get_result()?->fetch_all(MYSQLI_ASSOC) ?? [];
    }
} else {
    $result = $connection->query($reviewsSql);
    $reviews = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

$totalReviews = count($reviews);
$averageStars = $totalReviews > 0 ? array_sum(array_column($reviews, 'stars')) / $totalReviews : null;
?>
<style>
    .table-card{
        padding: 20px;
    }
</style>
<section class="dashboard">
    <h1>Gestion des avis</h1>
    <p style="color: var(--muted);">Les avis sont rédigés côté client. Vous pouvez uniquement les consulter ou supprimer ceux qui sont inappropriés.</p>

    <?php if ($message): ?>
        <div class="alert <?= $isError ? 'alert-error' : 'alert-success'; ?>">
            <?= sanitize($message); ?>
        </div>
    <?php endif; ?>

    <div class="table-card" style="margin-bottom: 2rem;">
        <form method="get" class="form-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); align-items: end;">
            <label>
                <span>Filtrer par produit</span>
                <select name="product">
                    <option value="">Tous les produits</option>
                    <?php foreach ($products as $product): ?>
                        <option value="<?= (int) $product['id']; ?>" <?= $filterProductId === (int) $product['id'] ? 'selected' : ''; ?>>
                            <?= sanitize($product['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div style="display:flex; gap:0.75rem;">
                <button class="btn btn-primary" type="submit" style="margin-top: 1.6rem;">Filtrer</button>
                <?php if ($filterProductId): ?>
                    <a class="btn" href="reviews.php" style="margin-top: 1.6rem;">Réinitialiser</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="table-card">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
            <div>
                <strong><?= $totalReviews; ?></strong> avis listés
                <?php if ($averageStars !== null): ?>
                    · Moyenne <?= number_format($averageStars, 1); ?>/5
                <?php endif; ?>
            </div>
        </div>
        <table>
            <thead>
            <tr>
                <th>Produit</th>
                <th>Auteur</th>
                <th>Note</th>
                <th>Commentaire</th>
                <th>Publié le</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($reviews)): ?>
                <tr>
                    <td colspan="6" class="empty-state">Aucun avis trouvé.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($reviews as $review): ?>
                    <tr>
                        <td>
                            <strong><?= sanitize($review['product_name']); ?></strong>
                        </td>
                        <td><?= sanitize($review['author_name'] ?? 'Anonyme'); ?></td>
                        <td><?= (int) $review['stars']; ?>/5</td>
                        <td style="max-width: 360px; white-space: pre-line;">
                            <?= nl2br(sanitize($review['avis'])); ?>
                        </td>
                        <td><?= sanitize(date('d/m/Y H:i', strtotime($review['created_at']))); ?></td>
                        <td style="text-align: right;">
                            <form method="post" style="display:inline;" onsubmit="return confirm('Supprimer cet avis ?');">
                                <input type="hidden" name="intent" value="delete">
                                <input type="hidden" name="review_id" value="<?= (int) $review['id']; ?>">
                                <button class="btn" type="submit" style="background: rgba(248,113,113,0.15); color: #f87171;">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

