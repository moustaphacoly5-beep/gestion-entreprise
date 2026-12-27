<?php
$base = '/GESTION_D%27ENTREPRISE/';
$page_active = $page_active ?? '';
$titre_page = $titre_page ?? 'tableau de bord';
function lien_actif($nom, $page_active) {
    return $nom === $page_active ? 'class="actif" aria-current="page"': '';
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion D'entreprise</title>
    <link rel="stylesheet" href="<?=$base?>Styles_css/style.css">
</head>
<body>
    <nav class="sidebar">
         <h3>Gestion D'entreprise</h3>
        <ul>
        <li><a href="<?= $base?>index.php"<?= lien_actif('accueil', $page_active) ?>>Tableau de bord</a></li>
        <li><a href="<?= $base ?>Modules/stock/liste.php"<?=lien_actif('Stock', $page_active) ?>>Stock</a></li>
        <li><a href="<?= $base ?>Modules/produits/liste.php"<?=lien_actif('Produits', $page_active) ?>>Produits</a></li>
        <li><a href="#"<?=lien_actif('Commandes', $page_active) ?>>Commandes & Factures</a></li>
        <li><a href="#"<?=lien_actif('Employés', $page_active) ?>>Employés & Planning</a></li>
        </ul>
    </nav>

    <main class="contenu">

