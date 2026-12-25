<?php
// Page : mouvements de stock (entrées, sorties, ajustements) et historique
require __DIR__ . '/../../Gestion_produit/config.php';

$page_active = 'stock';
$titre_page  = 'Mouvements de stock';

// Transforme "1 250,5" en 1250.5 ; renvoie null si ce n'est pas un nombre positif
function lire_nombre($texte) {
    $texte = str_replace([' ', ','], ['', '.'], $texte);
    return (is_numeric($texte) && $texte >= 0) ? round((float)$texte, 2) : null;
}

$types = [
    'entree'     => 'Entrée (réception, achat)',
    'sortie'     => 'Sortie (consommation, perte)',
    'ajustement' => 'Ajustement (inventaire : la quantité saisie devient le nouveau stock)',
];

$matieres = $pdo->query(
    "SELECT id, reference, nom, unite, quantite_stock
     FROM matieres_premieres ORDER BY nom"
)->fetchAll();
$matieres_par_id = array_column($matieres, null, 'id');

// Si l'adresse contient ?matiere_id=3, la matière est présélectionnée
$filtre = (int)($_GET['matiere_id'] ?? 0);
$succes = isset($_GET['ok']);

$erreurs = [];
$valeurs = [
    'matiere_id'     => $filtre > 0 ? (string)$filtre : '',
    'type_mouvement' => 'entree',
    'quantite'       => '',
    'motif'          => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($valeurs as $cle => $defaut) {
        $valeurs[$cle] = trim($_POST[$cle] ?? '');
    }

    $matiere_id = (int)$valeurs['matiere_id'];
    $type       = $valeurs['type_mouvement'];
    $quantite   = lire_nombre($valeurs['quantite']);

    if (!isset($matieres_par_id[$matiere_id])) {
        $erreurs[] = "Choisissez une matière première.";
    }
    if (!isset($types[$type])) {
        $erreurs[] = "Choisissez un type de mouvement valide.";
    }
    if ($quantite === null) {
        $erreurs[] = "La quantité doit être un nombre positif.";
    } elseif ($quantite == 0 && $type !== 'ajustement') {
        $erreurs[] = "La quantité doit être supérieure à 0.";
    }
    if (mb_strlen($valeurs['motif']) > 255) {
        $erreurs[] = "Le motif est trop long (255 caractères maximum).";
    }

    if (empty($erreurs)) {
        try {
            $pdo->beginTransaction();

            // Verrouille la ligne pour éviter deux modifications en même temps
            $lecture = $pdo->prepare("SELECT quantite_stock FROM matieres_premieres WHERE id = ? FOR UPDATE");
            $lecture->execute([$matiere_id]);
            $stock = round((float)$lecture->fetchColumn(), 2);

            $motif = $valeurs['motif'];

            if ($type === 'entree') {
                $nouveau = $stock + $quantite;
                $enregistre = $quantite;
            } elseif ($type === 'sortie') {
                if ($quantite > $stock) {
                    throw new RuntimeException(
                        "Stock insuffisant : il reste " . number_format($stock, 2, ',', ' ') . "."
                    );
                }
                $nouveau = $stock - $quantite;
                $enregistre = $quantite;
            } else {
                // Ajustement : on enregistre la différence (peut être négative)
                $nouveau = $quantite;
                $enregistre = $quantite - $stock;
                if ($motif === '') {
                    $motif = "Inventaire : de " . number_format($stock, 2, ',', ' ')
                           . " à " . number_format($quantite, 2, ',', ' ');
                }
            }

            $maj = $pdo->prepare("UPDATE matieres_premieres SET quantite_stock = ? WHERE id = ?");
            $maj->execute([$nouveau, $matiere_id]);

            $insertion = $pdo->prepare(
                "INSERT INTO mouvements_stock (matiere_id, type_mouvement, quantite, motif)
                 VALUES (?, ?, ?, ?)"
            );
            $insertion->execute([$matiere_id, $type, $enregistre, $motif === '' ? null : $motif]);

            $pdo->commit();
            header('Location: mouvements.php?matiere_id=' . $matiere_id . '&ok=1');
            exit;
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $erreurs[] = $e->getMessage();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $erreurs[] = "Impossible d'enregistrer : " . $e->getMessage();
        }
    }
}

// Historique (les 50 derniers mouvements), filtré si une matière est choisie
$sql = "SELECT mv.date_mouvement, mv.type_mouvement, mv.quantite, mv.motif,
               m.nom, m.reference, m.unite
        FROM mouvements_stock mv
        JOIN matieres_premieres m ON m.id = mv.matiere_id";
$parametres = [];
if ($filtre > 0) {
    $sql .= " WHERE mv.matiere_id = ?";
    $parametres[] = $filtre;
}
$sql .= " ORDER BY mv.date_mouvement DESC, mv.id DESC LIMIT 50";

$historique = $pdo->prepare($sql);
$historique->execute($parametres);
$mouvements = $historique->fetchAll();

$noms_types = ['entree' => 'Entrée', 'sortie' => 'Sortie', 'ajustement' => 'Ajustement'];

include __DIR__ . '/../../Inclusions/header.php';
?>

<header class="entete-page entete-avec-action">
    <div>
        <h1>Mouvements de stock</h1>
        <p>Enregistrez les entrées, les sorties et les inventaires.</p>
    </div>
    <a class="bouton" href="liste.php">Retour au stock</a>
</header>

<section class="carte">
    <h2>Nouveau mouvement</h2>

    <?php if ($succes): ?>
        <div class="message-succes" role="status">Le mouvement a été enregistré.</div>
    <?php endif; ?>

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

    <?php if (empty($matieres)): ?>
        <p>Aucune matière première. <a class="lien-action" href="ajouter.php">Ajoutez-en une</a> pour commencer.</p>
    <?php else: ?>
        <form method="post" class="formulaire">
            <div class="champ champ-large">
                <label for="matiere_id">Matière première</label>
                <select id="matiere_id" name="matiere_id" required>
                    <option value="">Choisir...</option>
                    <?php foreach ($matieres as $m): ?>
                        <option value="<?= (int)$m['id'] ?>"
                            <?= (string)$m['id'] === $valeurs['matiere_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($m['nom']) ?> (<?= htmlspecialchars($m['reference']) ?>)
                            - stock : <?= number_format($m['quantite_stock'], 2, ',', ' ') ?>
                            <?= htmlspecialchars($m['unite']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="champ">
                <label for="type_mouvement">Type de mouvement</label>
                <select id="type_mouvement" name="type_mouvement">
                    <?php foreach ($types as $cle => $libelle): ?>
                        <option value="<?= $cle ?>" <?= $valeurs['type_mouvement'] === $cle ? 'selected' : '' ?>>
                            <?= htmlspecialchars($libelle) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="champ">
                <label for="quantite">Quantité</label>
                <input type="text" inputmode="decimal" id="quantite" name="quantite" required
                       value="<?= htmlspecialchars($valeurs['quantite']) ?>">
            </div>

            <div class="champ champ-large">
                <label for="motif">Motif (facultatif)</label>
                <input type="text" id="motif" name="motif" maxlength="255"
                       placeholder="Ex. : livraison du fournisseur, lot abîmé..."
                       value="<?= htmlspecialchars($valeurs['motif']) ?>">
            </div>

            <div class="actions-formulaire">
                <button type="submit" class="bouton">Enregistrer le mouvement</button>
            </div>
        </form>
    <?php endif; ?>
</section>

<section class="carte">
    <h2>
        Historique
        <?php if ($filtre > 0 && isset($matieres_par_id[$filtre])): ?>
            de <?= htmlspecialchars($matieres_par_id[$filtre]['nom']) ?>
            <a class="lien-action" href="mouvements.php">Voir tout</a>
        <?php endif; ?>
    </h2>

    <?php if (empty($mouvements)): ?>
        <p>Aucun mouvement pour l'instant.</p>
    <?php else: ?>
        <div class="tableau-conteneur">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Matière</th>
                        <th>Type</th>
                        <th class="nombre">Quantité</th>
                        <th>Motif</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($mouvements as $mv): ?>
                    <?php
                    $q = (float)$mv['quantite'];
                    if ($mv['type_mouvement'] === 'entree') {
                        $signe = '+';
                    } elseif ($mv['type_mouvement'] === 'sortie') {
                        $signe = '-';
                    } else {
                        $signe = $q >= 0 ? '+' : '-';
                    }
                    ?>
                    <tr>
                        <td><?= date('d/m/Y H:i', strtotime($mv['date_mouvement'])) ?></td>
                        <td><?= htmlspecialchars($mv['nom']) ?> (<?= htmlspecialchars($mv['reference']) ?>)</td>
                        <td>
                            <span class="badge <?= htmlspecialchars($mv['type_mouvement']) ?>">
                                <?= $noms_types[$mv['type_mouvement']] ?? htmlspecialchars($mv['type_mouvement']) ?>
                            </span>
                        </td>
                        <td class="nombre">
                            <?= $signe ?><?= number_format(abs($q), 2, ',', ' ') ?>
                            <?= htmlspecialchars($mv['unite']) ?>
                        </td>
                        <td><?= htmlspecialchars($mv['motif'] ?? '-') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/../../Inclusions/footer.php'; ?>
