<?php
// Page : recette d'un produit (quelles matières premières, en quelle quantité)
require __DIR__ . '/../../Gestion_produit/config.php';

$page_active = 'produits';
$titre_page  = 'Recette';

// Transforme "0,25" en 0.25 ; renvoie null si ce n'est pas un nombre positif
function lire_nombre($texte) {
    $texte = str_replace([' ', ','], ['', '.'], $texte);
    return (is_numeric($texte) && $texte >= 0) ? round((float)$texte, 4) : null;
}

// Affiche 0,4000 sous la forme 0,4 et 2,0000 sous la forme 2
function nombre_court($valeur) {
    return rtrim(rtrim(number_format($valeur, 4, ',', ' '), '0'), ',');
}

// Récupère le produit grâce à l'identifiant dans l'adresse (?id=3)
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$requete = $pdo->prepare("SELECT * FROM produits WHERE id = ?");
$requete->execute([$id]);
$produit = $requete->fetch();

if (!$produit) {
    header('Location: liste.php');
    exit;
}

$messages = [
    'ajoute'  => "La matière a été ajoutée à la recette.",
    'modifie' => "La quantité a été mise à jour.",
    'retire'  => "La matière a été retirée de la recette.",
];
$succes  = $messages[$_GET['msg'] ?? ''] ?? '';
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'ajouter') {
        $matiere_id = (int)($_POST['matiere_id'] ?? 0);
        $quantite   = lire_nombre(trim($_POST['quantite'] ?? ''));

        $verif = $pdo->prepare("SELECT id FROM matieres_premieres WHERE id = ?");
        $verif->execute([$matiere_id]);
        if (!$verif->fetch()) {
            $erreurs[] = "Choisissez une matière première.";
        }
        if ($quantite === null || $quantite <= 0) {
            $erreurs[] = "La quantité doit être un nombre supérieur à 0.";
        }

        if (empty($erreurs)) {
            try {
                // Si la matière est déjà dans la recette, on remplace sa quantité
                $existe = $pdo->prepare(
                    "SELECT id FROM nomenclatures WHERE produit_id = ? AND matiere_id = ?"
                );
                $existe->execute([$id, $matiere_id]);
                $ligne = $existe->fetch();

                if ($ligne) {
                    $maj = $pdo->prepare("UPDATE nomenclatures SET quantite_necessaire = ? WHERE id = ?");
                    $maj->execute([$quantite, $ligne['id']]);
                    $resultat = 'modifie';
                } else {
                    $ajout = $pdo->prepare(
                        "INSERT INTO nomenclatures (produit_id, matiere_id, quantite_necessaire)
                         VALUES (?, ?, ?)"
                    );
                    $ajout->execute([$id, $matiere_id, $quantite]);
                    $resultat = 'ajoute';
                }
                header('Location: recette.php?id=' . $id . '&msg=' . $resultat);
                exit;
            } catch (PDOException $e) {
                $erreurs[] = "Impossible d'enregistrer : " . $e->getMessage();
            }
        }
    } elseif ($action === 'retirer') {
        $ligne_id = (int)($_POST['ligne_id'] ?? 0);
        $suppression = $pdo->prepare("DELETE FROM nomenclatures WHERE id = ? AND produit_id = ?");
        $suppression->execute([$ligne_id, $id]);
        header('Location: recette.php?id=' . $id . '&msg=retire');
        exit;
    }
}

// Lignes de la recette avec le prix de chaque matière
$lignes_requete = $pdo->prepare(
    "SELECT n.id, n.quantite_necessaire, m.nom, m.reference, m.unite, m.prix_unitaire
     FROM nomenclatures n
     JOIN matieres_premieres m ON m.id = n.matiere_id
     WHERE n.produit_id = ?
     ORDER BY m.nom"
);
$lignes_requete->execute([$id]);
$lignes = $lignes_requete->fetchAll();

// Coût de revient d'une unité de produit
$cout = 0;
foreach ($lignes as $l) {
    $cout += $l['quantite_necessaire'] * $l['prix_unitaire'];
}
$marge = $produit['prix_vente'] - $cout;

$matieres = $pdo->query("SELECT id, reference, nom, unite FROM matieres_premieres ORDER BY nom")->fetchAll();

include __DIR__ . '/../../Inclusions/header.php';
?>

<header class="entete-page entete-avec-action">
    <div>
        <h1>Recette : <?= htmlspecialchars($produit['nom']) ?></h1>
        <p>
            Matières nécessaires pour fabriquer <strong>1 <?= htmlspecialchars($produit['unite']) ?></strong>
            (<?= htmlspecialchars($produit['reference']) ?>).
        </p>
    </div>
    <a class="bouton" href="liste.php">Retour aux produits</a>
</header>

<section class="indicateurs trois" aria-label="Coûts">
    <div class="indicateur">
        <div class="libelle">Coût de revient (1 <?= htmlspecialchars($produit['unite']) ?>)</div>
        <div class="valeur"><?= empty($lignes) ? '-' : number_format($cout, 2, ',', ' ') ?></div>
    </div>
    <div class="indicateur">
        <div class="libelle">Prix de vente</div>
        <div class="valeur"><?= number_format($produit['prix_vente'], 2, ',', ' ') ?></div>
    </div>
    <div class="indicateur <?= (!empty($lignes) && $marge < 0) ? 'alerte' : '' ?>">
        <div class="libelle">Marge par unité</div>
        <div class="valeur"><?= empty($lignes) ? '-' : number_format($marge, 2, ',', ' ') ?></div>
    </div>
</section>

<section class="carte">
    <h2>Matières de la recette</h2>

    <?php if ($succes !== ''): ?>
        <div class="message-succes" role="status"><?= htmlspecialchars($succes) ?></div>
    <?php endif; ?>

    <?php if (empty($lignes)): ?>
        <p>La recette est vide. Ajoutez la première matière avec le formulaire ci-dessous.</p>
    <?php else: ?>
        <div class="tableau-conteneur">
            <table>
                <thead>
                    <tr>
                        <th>Matière</th>
                        <th class="nombre">Quantité pour 1 <?= htmlspecialchars($produit['unite']) ?></th>
                        <th class="nombre">Prix unitaire</th>
                        <th class="nombre">Coût</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($lignes as $l): ?>
                    <tr>
                        <td><?= htmlspecialchars($l['nom']) ?> (<?= htmlspecialchars($l['reference']) ?>)</td>
                        <td class="nombre"><?= nombre_court($l['quantite_necessaire']) ?> <?= htmlspecialchars($l['unite']) ?></td>
                        <td class="nombre"><?= number_format($l['prix_unitaire'], 2, ',', ' ') ?></td>
                        <td class="nombre"><?= number_format($l['quantite_necessaire'] * $l['prix_unitaire'], 2, ',', ' ') ?></td>
                        <td>
                            <form method="post">
                                <input type="hidden" name="id" value="<?= (int)$id ?>">
                                <input type="hidden" name="action" value="retirer">
                                <input type="hidden" name="ligne_id" value="<?= (int)$l['id'] ?>">
                                <button type="submit" class="bouton-lien lien-action lien-danger">Retirer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="carte">
    <h2>Ajouter une matière à la recette</h2>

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
        <p>
            Aucune matière première n'existe encore.
            <a class="lien-action" href="../stock/ajouter.php">Ajoutez-en une dans le stock</a> d'abord.
        </p>
    <?php else: ?>
        <form method="post" class="formulaire">
            <input type="hidden" name="id" value="<?= (int)$id ?>">
            <input type="hidden" name="action" value="ajouter">

            <div class="champ">
                <label for="matiere_id">Matière première</label>
                <select id="matiere_id" name="matiere_id" required>
                    <option value="">Choisir...</option>
                    <?php foreach ($matieres as $m): ?>
                        <option value="<?= (int)$m['id'] ?>">
                            <?= htmlspecialchars($m['nom']) ?> (<?= htmlspecialchars($m['reference']) ?>, en <?= htmlspecialchars($m['unite']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="champ">
                <label for="quantite">Quantité pour 1 <?= htmlspecialchars($produit['unite']) ?></label>
                <input type="text" inputmode="decimal" id="quantite" name="quantite" required
                       placeholder="Ex. : 0,4">
                <span class="aide">Si la matière est déjà dans la recette, sa quantité est remplacée.</span>
            </div>

            <div class="actions-formulaire">
                <button type="submit" class="bouton">Ajouter à la recette</button>
            </div>
        </form>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/../../Inclusions/footer.php'; ?>
