<?php
require __DIR__ . '/../../Gestion_produit/config.php';

$page_active = 'produits';
$titre_page  = 'Produits';

// La list pour chaque produit, nombre de matiéres dans la recette
// et coût de revient
$requete = $pdo->query(
    "SELECT p.id, p.reference, p.nom, p.unite, p.quantite_stock, p.prix_vente,
    COUNT(n.id) AS nb_matieres,
    COALESCE(SUM(n.quantite_necessaire * m.prix_unitaire), 0) AS cout_revient
    FROM produits p
    LEFT JOIN nomenclatures n ON n.produit_id = p.id
    LEFT JOIN matieres_premieres m ON m.id = n.matiere_id
    GROUP BY p.id, p.reference, p.nom, p.unite, p.quantite_stock, p.prix_vente
    ORDER BY p.nom"
);
$produits = $requete->fetchAll();

include __DIR__ . '/../../Inclusions/header.php';
?>
<header class="entete-page">
    <div>
        <h1>Produits</h1>
        <p><?= count($produits) ?> produit(s) fini(s). Le coût de revient vient de la recette (matières premières).</p>
    </div>
    <a class="bouton" href="ajouter.php">Ajouter un produit</a>
</header>

<section class="carte">
    <?php if (empty($produits)): ?>
        <p>Aucun produit pour l'instant. Ajoutez le premier pour commencer.</p>
    <?php else: ?>
        <div class="tableau-conteneur">
            <table>
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Nom</th>
                        <th class="nombre">Stock</th>
                        <th class="nombre">Prix de vente</th>
                        <th class="nombre">Coût de revient</th>
                        <th>Recette</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($produits as $p): ?>
                    <tr>
                        <td><?= htmlspecialchars($p['reference']) ?></td>
                        <td><?= htmlspecialchars($p['nom']) ?></td>
                        <td class="nombre"><?= number_format($p['quantite_stock'], 2, ',', ' ') ?> <?= htmlspecialchars($p['unite']) ?></td>
                        <td class="nombre"><?= number_format($p['prix_vente'], 2, ',', ' ') ?></td>
                        <td class="nombre">
                            <?= $p['nb_matieres'] > 0 ? number_format($p['cout_revient'], 2, ',', ' ') : '-' ?>
                        </td>
                        <td>
                            <?php if ($p['nb_matieres'] > 0): ?>
                                <span class="badge ok"><?= (int)$p['nb_matieres'] ?> matière(s)</span>
                            <?php else: ?>
                                <span class="badge bas">Sans recette</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a class="lien-action" href="modifier.php?id=<?= (int)$p['id'] ?>">Modifier</a>
                            <a class="lien-action" style="margin-left:14px" href="recette.php?id=<?= (int)$p['id'] ?>">Recette</a>
                            <a class="lien-action lien-danger" href="supprimer.php?id=<?= (int)$p['id'] ?>">Supprimer</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/../../Inclusions/footer.php'; ?>