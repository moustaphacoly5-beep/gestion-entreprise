<?php
// Ajouter des produits dans le gestion d'entreprise
// Ajouter un produit unique module produit

include __DIR__.  '/../../Gestion_produit/config.php';

$page_active = 'produits';
$titre_page = 'ajouter un produit';

// Transforme "1 250,5" en 1250.5 ; renvoie null si ce n'est pas un nombre positif
function lire_nombre ($texte) {
    $texte = str_replace ([' ', ','], ['','.'], $texte);
    return (is_numeric($texte) && $texte >= 0) ? (float)$texte : null;

}

$erreure = [];
$valeurs = [
      'reference'      => '',
      'nom'            => '',
      'unite'          => 'piéce',
      'prix_vente'     => '0',
      'quantite_stock' => '0',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($valeurs as $cle => $defaut) {
        $valeurs[$cle] = trim($_POST[$cle] ?? '');
    }
if ($valeurs['reference'] === '' || mb_strlen($valeurs['reference']) > 50) {
    $erreurs[] = "la reference est obligatoire (50 caracteres maximum)";
}

if ($valeurs['nom'] === '' || mb_strlen($valeurs['nom']) > 150) {
    $erreurs[] = "Le nom est obligatoire (150 caractères maximum).";
}

if ($valeurs['unite'] === '' || mb_strlen($valeurs['unite']) > 20) {
        $erreurs[] = "L'unité est obligatoire (20 caractères maximum).";
    }

    $prix     =lire_nombre($valeurs['prix_vente']);
    $quantite =lire_nombre($valeurs['quantite_stock']);

if ($prix === null) {$erreurs[] = "Le prix de vente doit être un nombre positif.";}
if ($quantite === null) {$erreurs[] = "La quantité doit être un nombre positif.";}

if (empty($erreurs)){
    try {
        $pdo->beginTransaction();

        $insertion = $pdo->prepare(
            "INSERT INTO produits (reference, nom, unite, quantite_stock, prix_vente)
            VALUES (?, ?, ?, ?, ?)"
        );
        $insertion->execute([
            $valeurs['reference'], $valeurs['nom'], $valeurs['unite'], $quantite, $prix,   
        ]);
        $id_produit = $pdo->lastInsertId();
    
        // trace du stock de départ dans l'historique
    if ($quantite > 0) {
        $mouvement = $pdo->prepare(
        "INSERT INTO mouvements_stock (produit_id, type_mouvement, quantite, motif)
         VALUES (?, 'entree', ?, 'Stock initial')"    
        );
        $mouvement->execute([$id_produit, $quantite]);
    }

    $pdo->commit();
    header('Location: liste.php');
    exit;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e->getCode() === '23000') {
            $erreurs[] = "Cette référence existe déjà. Choisissez-en une autre.";
        } else {
            $erreurs[] = "Impossible d'enregistrer : " . $e->getMessage();

        }
    }
}
}

// inclusion entéte de la page
include __DIR__ . '/../../Inclusions/header.php';

?>

<header class="entete-page">
    <h1>Ajouter un produit</h1>
    <p>Un produit fini est ce que vous fabriquez et vendez. La recette se définit ensuite.</p>
</header>

<section class="carte">
<?php if (!empty($erreurs)): ?>
    <div class="message-erreur" role="alerte">
     <strong>Le formulaire contient des erreurs :</strong>
     <ul>
        <?php foreach ($erreurs as $erreur): ?>
            <li><?=htmlspecialchars($erreur) ?></li>
            <?php endforeach; ?>
     </ul>
    </div>
    <?php endif; ?>

    <!-- Le formulaire pour ajouter les produits -->
     <form method="post" class="formulaire">
        <div class="champ">
            <label for="reference">Référence</label>
            <input type="text" id="reference" name="reference" maxlength="50" required
            value="<?= htmlspecialchars($valeurs['reference']) ?>">
        </div>

        <div class="champ">
            <label for="nom">Nom</label>
            <input type="text" id="nom" name="nom" maxlength="150" required
                   value="<?= htmlspecialchars($valeurs['nom']) ?>">
        </div>

        <div class="champ">
            <label for="unite">Unité (palette, sachet, pot, carton...)</label>
            <input type="text" id="unite" name="unite" maxlength="20" required
                   value="<?= htmlspecialchars($valeurs['unite']) ?>">
        </div>

        <div class="champ">
            <label for="prix_vente">Prix de vente (par unité)</label>
            <input type="text" inputmode="decimal" id="prix_vente" name="prix_vente"
                   value="<?= htmlspecialchars($valeurs['prix_vente']) ?>">
        </div>

        <div class="champ">
            <label for="quantite_stock">Quantité déjà en stock</label>
            <input type="text" inputmode="decimal" id="quantite_stock" name="quantite_stock"
                   value="<?= htmlspecialchars($valeurs['quantite_stock']) ?>">
        </div>

        <div class="actions-formulaire">
            <button type="submit" class="bouton">Enregistrer</button>
            <a class="bouton-secondaire" href="liste.php">Annuler</a>
        </div>
    </form>
</section>

<?php include __DIR__ . '/../../Inclusions/footer.php'; ?>

     </form>
</section>
