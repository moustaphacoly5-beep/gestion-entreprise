<?php
// Page : supprimer une matière première (module Stock)
// Étape 1 : une page de confirmation s'affiche (adresse ?id=3)
// Étape 2 : la suppression n'a lieu qu'après un clic sur le bouton (envoi POST)
require __DIR__ . '/../../Gestion_produit/config.php';

$page_active = 'stock';
$titre_page  = 'Supprimer une matière première';

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$requete = $pdo->prepare("SELECT * FROM matieres_premieres WHERE id = ?");
$requete->execute([$id]);
$matiere = $requete->fetch();

// Si l'identifiant n'existe pas, on retourne à la liste
if (!$matiere) {
    header('Location: liste.php');
    exit;
}

// Compte ce qui sera supprimé en même temps (recettes et historique)
$compte = $pdo->prepare("SELECT COUNT(*) FROM nomenclatures WHERE matiere_id = ?");
$compte->execute([$id]);
$nb_recettes = (int)$compte->fetchColumn();

$compte = $pdo->prepare("SELECT COUNT(*) FROM mouvements_stock WHERE matiere_id = ?");
$compte->execute([$id]);
$nb_mouvements = (int)$compte->fetchColumn();

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $suppression = $pdo->prepare("DELETE FROM matieres_premieres WHERE id = ?");
        $suppression->execute([$id]);
        header('Location: liste.php');
        exit;
    } catch (PDOException $e) {
        $erreur = "Impossible de supprimer : " . $e->getMessage();
    }
}

include __DIR__ . '/../../Inclusions/header.php';
?>

<header class="entete-page">
    <h1>Supprimer une matière première</h1>
    <p>Cette action est définitive.</p>
</header>

<section class="carte">
    <?php if ($erreur !== ''): ?>
        <div class="message-erreur" role="alert"><?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <p>
        Voulez-vous vraiment supprimer
        <strong><?= htmlspecialchars($matiere['nom']) ?></strong>
        (<?= htmlspecialchars($matiere['reference']) ?>) ?
    </p>

    <?php if ($matiere['quantite_stock'] > 0 || $nb_recettes > 0 || $nb_mouvements > 0): ?>
        <div class="message-attention" role="alert">
            <strong>Attention, seront aussi supprimés ou perdus :</strong>
            <ul>
                <?php if ($matiere['quantite_stock'] > 0): ?>
                    <li>
                        un stock de
                        <?= number_format($matiere['quantite_stock'], 2, ',', ' ') ?>
                        <?= htmlspecialchars($matiere['unite']) ?>
                    </li>
                <?php endif; ?>
                <?php if ($nb_recettes > 0): ?>
                    <li><?= $nb_recettes ?> ligne(s) de recette qui utilisent cette matière</li>
                <?php endif; ?>
                <?php if ($nb_mouvements > 0): ?>
                    <li><?= $nb_mouvements ?> mouvement(s) de stock dans l'historique</li>
                <?php endif; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" class="actions-formulaire">
        <input type="hidden" name="id" value="<?= (int)$matiere['id'] ?>">
        <button type="submit" class="bouton bouton-danger">Oui, supprimer</button>
        <a class="bouton-secondaire" href="liste.php">Annuler</a>
    </form>
</section>

<?php include __DIR__ . '/../../Inclusions/footer.php'; ?>