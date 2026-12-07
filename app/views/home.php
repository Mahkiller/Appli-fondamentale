<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Gargote</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
</head>
<body class="bg-light">
<?php $activePath = '/'; include __DIR__ . '/partials/navigation.php'; ?>
<main class="container py-5">
  <h1 class="h3">Bonjour <?= e($user['prenom']) ?></h1>
  <p>Rôle : <?= e($user['role']) ?></p>
  <p>Utilisez le menu pour consulter les clients, les produits et les commandes.</p>
</main>
</body>
</html>
