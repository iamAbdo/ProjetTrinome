<?php
declare(strict_types=1);
session_start();

$productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$productId) {
    header('Location: products.php');
    exit;
}


require __DIR__ . '/includes/header.php';

/* --------- Fetch product --------- */
$productStmt = $connection->prepare("
    SELECT p.*, c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE p.id = ?
    LIMIT 1
");
if (!$productStmt) {
    throw new RuntimeException('Erreur lors de la préparation de la requête produit.');
}

$productStmt->bind_param('i', $productId);
$productStmt->execute();
$product = $productStmt->get_result()->fetch_assoc();
$productStmt->close();

if (!$product) {
    http_response_code(404);
}

/* --------- Handle POST (new review) --------- */
$errors = [];
$flashSuccess = isset($_GET['review']) && $_GET['review'] === 'success';

if ($product && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $avis = trim((string)($_POST['avis'] ?? ''));
    $stars = (int)($_POST['stars'] ?? 0);
    $author = trim((string)($_POST['name'] ?? ''));

    if ($avis === '') {
        $errors[] = 'Veuillez rédiger votre avis.';
    }

    if ($stars < 1 || $stars > 5) {
        $errors[] = 'Veuillez sélectionner une note entre 1 et 5.';
    }

    if (empty($errors)) {
        $insertStmt = $connection->prepare("
            INSERT INTO product_reviews (product_id, author_name, avis, stars)
            VALUES (?, ?, ?, ?)
        ");

        if (!$insertStmt) {
            $errors[] = 'Impossible d’enregistrer votre avis. Merci de réessayer.';
        } else {
            $author = $author !== '' ? $author : 'Anonyme';
            $insertStmt->bind_param('issi', $productId, $author, $avis, $stars);
            if ($insertStmt->execute()) {
                $insertStmt->close();
                // Redirect to avoid repost and show success
                header('Location: produit-detail.php?id=' . $productId . '&review=success');
                exit;
            }

            $errors[] = 'Une erreur est survenue lors de l’enregistrement.';
            $insertStmt->close();
        }
    }
}

/* --------- Fetch reviews --------- */
$reviewsStmt = $connection->prepare("
    SELECT author_name, avis, stars, created_at
    FROM product_reviews
    WHERE product_id = ?
    ORDER BY created_at DESC
");
if (!$reviewsStmt) {
    throw new RuntimeException('Impossible de récupérer les avis.');
}
$reviewsStmt->bind_param('i', $productId);
$reviewsStmt->execute();
$reviews = $reviewsStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$reviewsStmt->close();

$avgRating = null;
if (!empty($reviews)) {
    $avgRating = array_sum(array_column($reviews, 'stars')) / count($reviews);
}
?>
<!-- Minimal styles for nicer visual -->
<style>
:root{
  --muted:#6b7280;
  --accent:#2563eb;
  --success:#16a34a;
  --danger:#dc2626;
  --card-bg:#ffffff;
  --radius:12px;
  --gap:1rem;
  font-family: Inter, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial;
}
.container { max-width: 1100px; margin: 2rem auto; padding: 0 1rem; }
.card { background:var(--card-bg); border-radius:var(--radius); box-shadow:0 6px 18px rgba(15,23,42,0.06); padding:1.25rem; }
.product-grid { display:flex; gap:var(--gap); flex-wrap:wrap; align-items:flex-start; }
.product-media { flex:1 1 360px; min-width:260px; }
.product-media img { width:100%; height:auto; border-radius:10px; object-fit:cover; display:block; }
.product-body { flex:1 1 420px; min-width:280px; display:flex; flex-direction:column; gap:0.5rem; }
.kicker { text-transform:uppercase; letter-spacing:0.16em; color:var(--muted); font-size:0.85rem; }
.price { font-size:1.75rem; font-weight:700; margin-top:0.5rem; }
.btn { background:var(--accent); color:#fff; border:none; padding:0.6rem 0.9rem; border-radius:10px; cursor:pointer; display:inline-block; text-decoration:none; font-weight:600; }
.btn:disabled { opacity:0.6; cursor:not-allowed; }
.form-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(220px,1fr)); gap:0.75rem; align-items:start; }
.form-grid label { display:block; font-size:0.95rem; }
.form-grid input, .form-grid select, .form-grid textarea { width:100%; padding:0.5rem; border:1px solid #e6e9ef; border-radius:8px; font-size:0.95rem; }
.alert { padding:0.6rem 0.8rem; border-radius:8px; margin-bottom:0.75rem; }
.alert-success { background: #ecfdf5; color: var(--success); border:1px solid rgba(16,185,129,0.12); }
.alert-error { background: #fff5f5; color: var(--danger); border:1px solid rgba(220,38,38,0.08); }
.reviews { display:grid; gap:0.75rem; }
.review-item { padding:0.75rem; border-radius:8px; background:#fbfbfd; }
.muted { color:var(--muted); }
.empty-state { padding:2rem; border-radius:8px; background:#f8fafc; text-align:center; color:var(--muted); }
.stars { color:#f6b93b; font-weight:700; }
@media (max-width:720px){ .product-grid{flex-direction:column;} }
</style>

<main class="container">
<?php if (!$product): ?>
    <section class="card">
        <h2>Produit introuvable</h2>
        <p class="muted">Le produit demandé n’existe plus ou a été déplacé.</p>
        <a class="btn" href="products.php" style="display:inline-block;margin-top:0.5rem;">Retour au catalogue</a>
    </section>
<?php else: ?>
    <section class="card product-grid" aria-label="Détail produit">
        <div class="product-media">
            <?php if (!empty($product['image'])): ?>
                <img src="<?= htmlspecialchars($product['image']); ?>" alt="<?= htmlspecialchars($product['name']); ?>">
            <?php else: ?>
                <div class="empty-state">Aucune image disponible</div>
            <?php endif; ?>
        </div>

        <div class="product-body">
            <p class="kicker"><?= htmlspecialchars($product['category_name'] ?? 'Collection'); ?></p>
            <h1><?= htmlspecialchars($product['name']); ?></h1>

            <?php if ($avgRating !== null): ?>
                <p class="muted"><?= number_format($avgRating, 1); ?>/5 · <?= count($reviews); ?> avis</p>
            <?php endif; ?>

            <p class="muted" style="white-space:pre-line;"><?= htmlspecialchars($product['description'] ?? 'Aucune description fournie.'); ?></p>

            <div style="display:flex; gap:1rem; align-items:center; margin-top:auto;">
                <div class="price"><?= number_format((float)$product['price'], 0, ',', ' '); ?> DA</div>

                <button
                    class="btn"
                    type="button"
                    data-add-cart
                    data-id="<?= (int)$product['id']; ?>"
                    data-name="<?= htmlspecialchars($product['name']); ?>"
                    data-price="<?= (float)$product['price']; ?>"
                    data-image="<?= htmlspecialchars($product['image'] ?? ''); ?>"
                >
                    Ajouter au panier
                </button>
            </div>
        </div>
    </section>

    <section class="card" style="margin-top:1rem;">
        <h2>Laisser un avis</h2>

        <?php if ($flashSuccess): ?>
            <div class="alert alert-success" role="status" aria-live="polite">Merci pour votre avis !</div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" role="alert" aria-live="assertive">
                <ul style="margin:0; padding-left:1.1rem;">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" class="form-grid" novalidate>
            <label>
                <span>Nom (optionnel)</span>
                <input type="text" name="name" placeholder="Votre prénom" value="<?= htmlspecialchars($_POST['name'] ?? ''); ?>">
            </label>

            <label>
                <span>Note</span>
                <select name="stars" required>
                    <option value="">Choisir une note</option>
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <?php $selected = (isset($_POST['stars']) && (int)$_POST['stars'] === $i) ? 'selected' : ''; ?>
                        <option value="<?= $i; ?>" <?= $selected; ?>><?= $i; ?> étoile<?= $i > 1 ? 's' : ''; ?></option>
                    <?php endfor; ?>
                </select>
            </label>

            <label style="grid-column:1 / -1;">
                <span>Votre avis</span>
                <textarea name="avis" rows="4" required placeholder="Racontez votre expérience"><?= htmlspecialchars($_POST['avis'] ?? ''); ?></textarea>
            </label>

            <div style="grid-column:1 / -1;">
                <button class="btn" type="submit">Publier</button>
            </div>
        </form>
    </section>

    <section class="card" style="margin-top:1rem;">
        <h2>Avis récents</h2>

        <?php if (empty($reviews)): ?>
            <p class="muted">Soyez le premier à laisser un avis.</p>
        <?php else: ?>
            <div class="reviews">
                <?php foreach ($reviews as $review): ?>
                    <article class="review-item" aria-label="Avis de <?= htmlspecialchars($review['author_name'] ?? 'Anonyme'); ?>">
                        <div style="display:flex; align-items:center; gap:0.5rem; justify-content:space-between;">
                            <strong><?= htmlspecialchars($review['author_name'] ?? 'Anonyme'); ?></strong>
                            <small class="muted"><?= date('d/m/Y', strtotime($review['created_at'])); ?></small>
                        </div>

                        <div class="stars" aria-hidden="true" style="margin:0.25rem 0;">
                            <?php
                                $s = (int)$review['stars'];
                                echo str_repeat('★', $s) . str_repeat('☆', 5 - $s);
                            ?>
                        </div>

                        <p style="margin:0; white-space:pre-line;"><?= nl2br(htmlspecialchars($review['avis'])); ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
