<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Gestion des rôles</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
</head>
<body class="bg-light">
<?php $user = $admin; $activePath = '/admin/users'; include __DIR__ . '/../partials/navigation.php'; ?>
<main class="container mt-5">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Gestion des rôles</h1>
  </div>

  <div class="table-responsive">
    <table class="table table-striped align-middle bg-white">
      <thead>
        <tr>
          <th scope="col">Utilisateur</th>
          <th scope="col">E-mail</th>
          <th scope="col">Rôle</th>
          <th scope="col">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $account): ?>
          <tr>
            <td><?= e($account['prenom'] . ' ' . $account['nom']) ?></td>
            <td><?= e($account['email']) ?></td>
            <td>
              <?php if ((int)$account['id'] === (int)$admin['id']): ?>
                <?= e($account['role']) ?> (vous)
              <?php else: ?>
                <form id="role-form-<?= e($account['id']) ?>" method="post" action="/admin/users/role">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="user_id" value="<?= e($account['id']) ?>">
                  <select class="form-select" name="role" aria-label="Rôle de <?= e($account['email']) ?>">
                    <?php foreach (['utilisateur', 'gestionnaire', 'administrateur'] as $role): ?>
                      <option value="<?= e($role) ?>" <?= $account['role'] === $role ? 'selected' : '' ?>><?= e(ucfirst($role)) ?></option>
                    <?php endforeach; ?>
                  </select>
                </form>
              <?php endif; ?>
            </td>
            <td>
              <?php if ((int)$account['id'] !== (int)$admin['id']): ?>
                <button class="btn btn-primary" type="submit" form="role-form-<?= e($account['id']) ?>" title="Enregistrer le rôle" aria-label="Enregistrer le rôle de <?= e($account['email']) ?>">Enregistrer</button>
              <?php else: ?>
                Compte courant
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</main>
</body>
</html>