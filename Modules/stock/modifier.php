<?php
// Page : modifier une matière première (module Stock)
require __DIR__ . '/../../Gestion_produit/config.php';

$page_active = 'stock';
$titre_page  = 'Modifier une matière première';

// Transforme "1 250,5" en 1250.5 ; renvoie null si ce n'est pas un nombre positif
function lire_nombre($texte) {
    $texte = str_replace([' ', ','], ['', '.'], $texte);
    return (is_numeric($texte) && $texte >= 0) ? (float)$texte : null;
}

// Récupère la matière à modifier grâce à l'identifiant dans l'adresse (?id=3)
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$requete = $pdo->prepare("SELECT * FROM matieres_premieres WHERE id = ?");
$requete->execute([$id]);
$matiere = $requete->fetch();

// Si l'identifiant n'existe pas, on retourne à la liste
if (!$matiere) {
    header('Location: liste.php');
    exit;
}

// Liste des fournisseurs pour le menu déroulant
$fournisseurs = $pdo->query("SELECT id, nom FROM fournisseurs ORDER BY nom")->fetchAll();
$ids_fournisseurs = array_column($fournisseurs, 'id');

$erreurs = [];

// Valeurs affichées dans le formulaire (celles de la base au départ)
$valeurs = [
    'reference'      => $matiere['reference'],
    'nom'            => $matiere['nom'],
    'unite'          => $matiere['unite'],
    'seuil_alerte'   => (string)$matiere['seuil_alerte'],
    'prix_unitaire'  => (string)$matiere['prix_unitaire'],
    'fournisseur_id' => $matiere['fournisseur_id'] === null ? '' : (string)$matiere['fournisseur_id'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($valeurs as $cle => $defaut) {
        $valeurs[$cle] = trim($_POST[$cle] ?? '');
    }

    if ($valeurs['reference'] === '' || mb_strlen($valeurs['reference']) > 50) {
        $erreurs[] = "La référence est obligatoire (50 caractères maximum).";
    }
    if ($valeurs['nom'] === '' || mb_strlen($valeurs['nom']) > 150) {
        $erreurs[] = "Le nom est obligatoire (150 caractères maximum).";
    }
    if ($valeurs['unite'] === '' || mb_strlen($valeurs['unite']) > 20) {
        $erreurs[] = "L'unité est obligatoire (20 caractères maximum).";
    }

    $seuil = lire_nombre($valeurs['seuil_alerte']);
    $prix  = lire_nombre($valeurs['prix_unitaire']);

    if ($seuil === null) { $erreurs[] = "Le seuil d'alerte doit être un nombre positif."; }
    if ($prix === null)  { $erreurs[] = "Le prix unitaire doit être un nombre positif."; }

    $fournisseur_id = null;
    if ($valeurs['fournisseur_id'] !== '') {
        if (in_array((int)$valeurs['fournisseur_id'], $ids_fournisseurs, true)) {
            $fournisseur_id = (int)$valeurs['fournisseur_id'];
        } else {
            $erreurs[] = "Le fournisseur choisi n'existe pas.";
        }
    }

    // Si tout est correct, on met à jour
    if (empty($erreurs)) {
        try {
            $maj = $pdo->prepare(
                "UPDATE matieres_premieres
                 SET reference = ?, nom = ?, unite = ?, seuil_alerte = ?,
                     prix_unitaire = ?, fournisseur_id = ?
                 WHERE id = ?"
            );
            $maj->execute([
                $valeurs['reference'], $valeurs['nom'], $valeurs['unite'],
                $seuil, $prix, $fournisseur_id, $id,
            ]);
            header('Location: liste.php');
            exit;
        } catch (PDOException $e) {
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
    <h1>Modifier une matière première</h1>
    <p><?= htmlspecialchars($matiere['nom']) ?> (<?= htmlspecialchars($matiere['reference']) ?>)</p>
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
        <input type="hidden" name="id" value="<?= (int)$matiere['id'] ?>">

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
            <label>Quantité en stock</label>
            <div class="valeur-lecture">
                <?= number_format($matiere['quantite_stock'], 2, ',', ' ') ?>
                <?= htmlspecialchars($matiere['unite']) ?>
            </div>
            <span class="aide">La quantité change avec les entrées et sorties de stock.</span>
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
            <button type="submit" class="bouton">Enregistrer les modifications</button>
            <a class="bouton-secondaire" href="liste.php">Annuler</a>
        </div>
    </form>
</section>

<?php include __DIR__ . '/../../Inclusions/footer.php'; ?>
