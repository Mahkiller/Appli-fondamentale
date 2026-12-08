<?php
class UserRepository {
  private $pdo;
  public function __construct(PDO $pdo) { $this->pdo = $pdo; }

  public function emailExists($email, $excludeUserId = null) {
    if ($excludeUserId === null) {
      $st = $this->pdo->prepare("SELECT 1 FROM users WHERE email=? LIMIT 1");
      $st->execute([(string)$email]);
    } else {
      $st = $this->pdo->prepare("SELECT 1 FROM users WHERE email=? AND id<>? LIMIT 1");
      $st->execute([(string)$email, (int)$excludeUserId]);
    }
    return (bool)$st->fetchColumn();
  }

  public function create($nom, $prenom, $email, $hash, $telephone) {
    $st = $this->pdo->prepare("
      INSERT INTO users(nom, prenom, email, password_hash, telephone)
      VALUES(?,?,?,?,?)
    ");
    $st->execute([(string)$nom, (string)$prenom, (string)$email, (string)$hash, (string)$telephone]);
    return $this->pdo->lastInsertId();
  }

  public function findByEmail($email) {
    $st = $this->pdo->prepare("SELECT id, password_hash FROM users WHERE email=?");
    $st->execute([$email]);
    return $st->fetch() ?: null;
  }

  public function findPasswordHash($id) {
    $st = $this->pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
    $st->execute([(int)$id]);
    $hash = $st->fetchColumn();
    return $hash === false ? null : $hash;
  }

  public function updatePasswordHash($id, $passwordHash) {
    $st = $this->pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
    return $st->execute([(string)$passwordHash, (int)$id]);
  }

  public function findById($id) {
    $st = $this->pdo->prepare("SELECT id, nom, prenom, email, role FROM users WHERE id=?");
    $st->execute([$id]);
    return $st->fetch() ?: null;
  }

  public function findAllWithRole() {
    return $this->pdo->query("SELECT id, nom, prenom, email, role FROM users ORDER BY nom, prenom")->fetchAll();
  }

  public function updateRole($id, $role) {
    $st = $this->pdo->prepare("UPDATE users SET role=? WHERE id=?");
    return $st->execute([(string)$role, (int)$id]);
  }

  public function updateProfile($id, array $profile) {
    $st = $this->pdo->prepare(
      'UPDATE users SET nom = :nom, prenom = :prenom, email = :email WHERE id = :id'
    );
    return $st->execute([
      ':nom' => $profile['nom'],
      ':prenom' => $profile['prenom'],
      ':email' => $profile['email'],
      ':id' => (int)$id,
    ]);
  }

  public function countAttempts($email, $since) {
    $st = $this->pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE email=? AND attempted_at>?");
    $st->execute([$email, $since]);
    return (int)$st->fetchColumn();
  }

  public function addAttempt($email) {
    $this->pdo->prepare("INSERT INTO login_attempts VALUES(?,?)")->execute([$email, time()]);
  }

  public function clearAttempts($email) {
    $this->pdo->prepare("DELETE FROM login_attempts WHERE email=?")->execute([$email]);
  }
}
