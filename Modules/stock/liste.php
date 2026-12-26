<?php
require __DIR__ . '/../../Gestion_produit/config.php';

$page_active = 'stock';
$titre_page = 'stock';

// Récupèrations des matières premières avec le nom de leur fournisseur
$requete = $pdo->query(
"SELECT m.id, m.reference, m.nom, m.unite, m.quantite_stock,
m.seuil_alerte, m.prix_unitaire, f.nom AS fournisseur
FROM matieres_premieres m
LEFT JOIN fournisseurs f ON f.id = m.fournisseur_id
ORDER BY m.nom");
$matieres = $requete->fetchAll();

// Compte les matières qui sont au seuil ou en dessous
$nb_bas = 0;
foreach ($matieres as $m) {
    if ($m['quantite_stock'] <= $m['seuil_alerte']) {
        $nb_bas++;
    }   
}

include __DIR__ . '/../../Inclusions/header.php';
?>
<header class="entete-page">
 <div>
        <h1>Stock</h1>
        <p>
            <?= count($matieres) ?> matière(s) première(s)
            <?php if ($nb_bas > 0): ?>
                dont <strong><?= $nb_bas ?></strong> sous le seuil d'alerte.
            <?php else: ?>
                , aucune sous le seuil d'alerte.
            <?php endif; ?>
        </p>
    </div>
    <a class="bouton" href="ajouter.php">Ajouter une matière première</a>
</header>

<section class="carte">
    <?php if (empty($matieres)): ?>
        <p>Aucune matière première pour l'instant. Ajoutez la première pour commencer.</p>
    <?php else: ?>
        <div class="tableau-conteneur">
            <table>
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Nom</th>
                        <th>Fournisseur</th>
                        <th class="nombre">Quantité</th>
                        <th class="nombre">Seuil</th>
                        <th class="nombre">Prix unitaire</th>
                        <th>État</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($matieres as $m): ?>
                    <?php $bas = $m['quantite_stock'] <= $m['seuil_alerte']; ?>
                    <tr>
                        <td><?= htmlspecialchars($m['reference']) ?></td>
                        <td><?= htmlspecialchars($m['nom']) ?></td>
                        <td><?= htmlspecialchars($m['fournisseur'] ?? '-') ?></td>
                        <td class="nombre"><?= number_format($m['quantite_stock'], 2, ',', ' ') ?> <?= htmlspecialchars($m['unite']) ?></td>
                        <td class="nombre"><?= number_format($m['seuil_alerte'], 2, ',', ' ') ?></td>
                        <td class="nombre"><?= number_format($m['prix_unitaire'], 2, ',', ' ') ?></td>
                        <td>
                            <?php if ($bas): ?>
                                <span class="badge bas">Stock bas</span>
                            <?php else: ?>
                                <span class="badge ok">Suffisant</span>
                            <?php endif; ?>
                        </td>
                        <td>
                        <a class="lien-action" href="modifier.php?id=<?= (int)$m['id'] ?>">Modifier</a>
                        <a class="lien-action lien-danger" href="supprimer.php?id=<?= (int)$m['id'] ?>">Supprimer</a>
                        <a class="lien-action" style="margin-left:14px" href="mouvements.php?matiere_id=<?= (int)$m['id'] ?>">Mouvements</a>
                    </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/../../Inclusions/footer.php'; ?>