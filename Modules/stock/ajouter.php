<?php
require __DIR__ . '/../../Gestion_produit/config.php';

$page_active = 'stock';
$titre_page = 'Aouter une matière première';

function lire_nombre($texte) {
    $texte = str_replace([' ',','], ['','.'], $texte);
    return (is_numeric($texte) && $texte >= 0) ? (float)$texte : null;
}

// Liste des fournisseurs pour le menu déroulant
$fournisseurs = $pdo->query("SELECT id, nom FROM fournisseurs ORDER BY nom")->fetchAll();
$ids_fournisseurs = array_column($fournisseurs, 'id');

$erreurs = [];
$valeurs = [
    'reference'      => '',
    'nom'            =>'',
    'unite'          =>'kg',
    'quantite_stock' =>'0',
    'seuil_alerte'   =>'0',
    'prix_unitaire'  =>'0',
    'fournisseur_id' =>'',
];

if ($_SERVER ['REQUEST_METHOD'] === 'POST') {
    foreach ($valeurs as $cle => $defaut) {
        $valeurs[$cle] = trim($_POST[$cle] ?? '');
    }

    if ($valeurs['reference'] === '' || mb_strlen($valeurs['reference']) > 50) {
     $valeures[] = "La référence est obligatoire (50 caractéres maximum).";  
    }
    
    if ($valeurs['nom'] === '' || mb_strlen($valeurs['nom']) > 150) {
        $erreurs[] = "Le nom est obligatoire (150 caractères maximum).";
    }

    if ($valeurs['unite'] === '' || mb_strlen($valeurs['unite']) > 20) {
        $erreurs[] = "L'unité est obligatoire (20 caractères maximum).";
    }

$quantite = lire_nombre($valeurs['quantite_stock']);
$seuil    = lire_nombre($valeurs['seuil_alerte']) ;
$prix     =lire_nombre($valeurs['prix_unitaire']) ; 

if ($quantite === null) { $erreurs[] = "La quantité doit être un nombre positif.";}
if ($seuil === null)    { $erreurs[] = "Le seuil d'alerte doit être un nombre positif."; }
if ($prix === null)     { $erreurs[] = "Le prix unitaire doit être un nombre positif."; }


$fournisseur_id = null;
    if ($valeurs['fournisseur_id'] !== '') {
        if (in_array((int)$valeurs['fournisseur_id'], $ids_fournisseurs, true)) {
            $fournisseur_id = (int)$valeurs['fournisseur_id'];
        } else {
            $erreurs[] = "Le fournisseur choisi n'existe pas.";
        }
    }

// Si tout est correct, on enregistre
if (empty($erreurs)) {
    try {
        $pdo->beginTransaction();

        $insertion = $pdo->prepare(
            "INSERT INTO matieres_premieres 
            (reference, nom, unite, quantite_stock, seuil_alerte, prix_unitaire, fournisseur_id)
            VALUES (?, ?, ?, ?, ?, ?, ?)" );  
        $insertion->execute([
            $valeurs['reference'], $valeurs['nom'], $valeurs['unite'],
            $quantite, $seuil, $prix, $fournisseur_id,
            ]);
        $id_matiere = $pdo->lastInsertId();

// Garde une trace du stock de départ dans l'historique des mouvements
if ($quantite > 0) {
                $mouvement = $pdo->prepare(
                    "INSERT INTO mouvements_stock (matiere_id, type_mouvement, quantite, motif)
                     VALUES (?, 'entree', ?, 'Stock initial')"
                );
                $mouvement->execute([$id_matiere, $quantite]);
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

include __DIR__ . '/../../Inclusions/header.php';
?>
<header class="entete-page">
    <h1>Ajouter une matière première</h1>
    <p>Renseignez la matière, son stock de départ et son seuil d'alerte.</p>
</header>

<section class="carte">
    <?php if (!empty($erreurs)): ?>
        <div class="message-erreur" role="alert">
            <strong>Le formulaire contient des erreurs :</strong>
            <ul>
                <?php foreach ($erreurs as $erreur): ?>
                    <li><?= htmlspecialchars($erreur) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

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
            <label for="unite">Unité (kg, L, pièce...)</label>
            <input type="text" id="unite" name="unite" maxlength="20" required
                   value="<?= htmlspecialchars($valeurs['unite']) ?>">
        </div>

        <div class="champ">
            <label for="fournisseur_id">Fournisseur</label>
            <select id="fournisseur_id" name="fournisseur_id">
                <option value="">Aucun</option>
                <?php foreach ($fournisseurs as $f): ?>
                    <option value="<?= (int)$f['id'] ?>"
                        <?= (string)$f['id'] === $valeurs['fournisseur_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($f['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="champ">
            <label for="quantite_stock">Quantité en stock</label>
            <input type="text" inputmode="decimal" id="quantite_stock" name="quantite_stock"
                   value="<?= htmlspecialchars($valeurs['quantite_stock']) ?>">
        </div>

        <div class="champ">
            <label for="seuil_alerte">Seuil d'alerte</label>
            <input type="text" inputmode="decimal" id="seuil_alerte" name="seuil_alerte"
                   value="<?= htmlspecialchars($valeurs['seuil_alerte']) ?>">
        </div>

        <div class="champ">
            <label for="prix_unitaire">Prix unitaire</label>
            <input type="text" inputmode="decimal" id="prix_unitaire" name="prix_unitaire"
                   value="<?= htmlspecialchars($valeurs['prix_unitaire']) ?>">
        </div>

        <div class="actions-formulaire">
            <button type="submit" class="bouton">Enregistrer</button>
            <a class="bouton-secondaire" href="liste.php">Annuler</a>
        </div>
    </form>
</section>

<?php include __DIR__ . '/../../Inclusions/footer.php'; ?>