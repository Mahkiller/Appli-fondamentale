<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand fw-semibold" href="/">Gargote</a>
    <div class="navbar-collapse">
      <ul class="navbar-nav me-auto flex-row flex-wrap gap-2">
        <?php if (!empty($user)): ?>
          <?php foreach (['/' => 'Accueil', '/clients' => 'Clients', '/produits' => 'Produits', '/commandes' => 'Commandes'] as $path => $label): ?>
            <li class="nav-item">
              <a class="nav-link <?= ($activePath ?? '') === $path ? 'active' : '' ?>" <?= ($activePath ?? '') === $path ? 'aria-current="page"' : '' ?> href="<?= e($path) ?>"><?= e($label) ?></a>
            </li>
          <?php endforeach; ?>
          <?php if ($user['role'] === 'administrateur'): ?>
            <li class="nav-item">
              <a class="nav-link <?= ($activePath ?? '') === '/admin/users' ? 'active' : '' ?>" <?= ($activePath ?? '') === '/admin/users' ? 'aria-current="page"' : '' ?> href="/admin/users">Gestion des rôles</a>
            </li>
          <?php endif; ?>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="/login">Connexion</a></li>
          <li class="nav-item"><a class="nav-link" href="/register">Inscription</a></li>
        <?php endif; ?>
      </ul>
      <?php if (!empty($user)): ?>
        <span class="navbar-text me-lg-3"><?= e($user['prenom']) ?></span>
        <form method="post" action="/logout" class="d-flex">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <button class="btn btn-outline-light btn-sm" type="submit">Se déconnecter</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</nav>
