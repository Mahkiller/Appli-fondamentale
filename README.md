# Gargote (FlightPHP + SQLite)

Prérequis : PHP 7.4+ avec pdo_sqlite et mbstring, Composer.

    composer install
    php database/init.php
    php -S localhost:8000 -t public

`php database/init.php` recrée la base et efface les données déjà présentes. Le schéma est défini dans `database/schema.sql` et les données de démonstration (plats et descriptions inclus) dans `database/seed.sql`.

Pour mettre à jour une base existante sans effacer ses données, exécutez `php database/migrate.php`. Les gestionnaires et administrateurs peuvent supprimer un client, un produit ou une commande après confirmation. La suppression est logique : l’élément est masqué, ses données liées restent en place et une copie JSON est enregistrée dans `deleted_records`, visible depuis le menu **Archives**.

Les utilisateurs connectés peuvent consulter le catalogue et le détail des produits. Les gestionnaires et administrateurs peuvent aussi créer et modifier les produits (nom, description, catégorie, prix et stock).

Ouvrir http://localhost:8000/login

Comptes de démo (mot de passe : gargote123) : admin@gargote.mg, gestion@gargote.mg, caisse@gargote.mg

## Navigation et routes

Une route associe une adresse (URL) et une méthode HTTP à une action de l’application. Par exemple, `GET /clients` affiche la liste des clients. Les liens du menu ouvrent chaque écran à sa propre adresse : `/clients`, `/produits` et `/commandes`.

Si une adresse ne correspond à aucune route, l’application renvoie le statut HTTP `404` et affiche une page « Page introuvable » avec un lien de retour à l’accueil.

Les listes proposent une recherche, un filtre adapté aux données, un tri par colonne et une pagination.
Les commandes sont enregistrées avec leur statut et leur date de création. La liste des commandes peut être filtrée par statut et par période; les données de démonstration de `database/seed.sql` couvrent plusieurs statuts et dates.

L’accueil (`/`) et le catalogue des produits (`/produits`) sont consultables en visiteur, sans connexion. Les pages des clients et des commandes restent réservées aux utilisateurs connectés.

Les utilisateurs connectés peuvent créer une commande depuis **Commandes** en choisissant un client et plusieurs produits avec leurs quantités. Ils peuvent modifier uniquement leurs propres commandes tant qu’elles sont en brouillon ; un administrateur peut modifier tous les brouillons. Une commande est d’abord enregistrée sans réservation de stock. Seul un administrateur peut la valider (le stock est alors vérifié et décrémenté). Les gestionnaires et administrateurs peuvent ensuite la marquer comme livrée ou l’annuler. L’annulation d’une commande validée restitue le stock. Les commandes livrées ou annulées sont définitives.

Après mise à jour, exécutez `php database/migrate.php` pour adapter une base existante. Les anciens statuts `en_cours` et `payee` deviennent `validated`, et `annulee` devient `cancelled`.

Pour ajouter des unités au stock d’un produit sans remplacer la quantité actuelle, exécutez `php database/add-stock.php <id-produit> <quantité>`, par exemple `php database/add-stock.php 1 10`.
