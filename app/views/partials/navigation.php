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
          <li class="nav-item">
            <a class="nav-link <?= ($activePath ?? '') === '/profil' ? 'active' : '' ?>" <?= ($activePath ?? '') === '/profil' ? 'aria-current="page"' : '' ?> href="/profil">Mon profil</a>
          </li>
          <?php if (in_array($user['role'], ['gestionnaire', 'administrateur'], true)): ?>
            <li class="nav-item">
              <a class="nav-link <?= in_array(($activePath ?? ''), ['/corbeille', '/admin/archive'], true) ? 'active' : '' ?>" <?= in_array(($activePath ?? ''), ['/corbeille', '/admin/archive'], true) ? 'aria-current="page"' : '' ?> href="/corbeille">Corbeille</a>
            </li>
          <?php endif; ?>
          <?php if ($user['role'] === 'administrateur'): ?>
            <li class="nav-item">
              <a class="nav-link <?= ($activePath ?? '') === '/admin/journal' ? 'active' : '' ?>" <?= ($activePath ?? '') === '/admin/journal' ? 'aria-current="page"' : '' ?> href="/admin/journal">Journal</a>
            </li>
            <li class="nav-item">
              <a class="nav-link <?= ($activePath ?? '') === '/admin/users' ? 'active' : '' ?>" <?= ($activePath ?? '') === '/admin/users' ? 'aria-current="page"' : '' ?> href="/admin/users">Gestion des rôles</a>
            </li>
          <?php endif; ?>
        <?php else: ?>
          <?php foreach (['/' => 'Accueil', '/produits' => 'Catalogue'] as $path => $label): ?>
            <li class="nav-item">
              <a class="nav-link <?= ($activePath ?? '') === $path ? 'active' : '' ?>" <?= ($activePath ?? '') === $path ? 'aria-current="page"' : '' ?> href="<?= e($path) ?>"><?= e($label) ?></a>
            </li>
          <?php endforeach; ?>
        <?php endif; ?>
      </ul>
      <?php if (!empty($user)): ?>
        <span class="navbar-text me-lg-3"><?= e($user['prenom']) ?></span>
        <form method="post" action="/logout" class="d-flex">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <button class="btn btn-outline-light btn-sm" type="submit">Se déconnecter</button>
        </form>
      <?php else: ?>
        <div class="d-flex gap-2">
          <a class="btn btn-outline-light btn-sm" href="/login">Connexion</a>
          <a class="btn btn-light btn-sm" href="/register">Inscription</a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</nav>
