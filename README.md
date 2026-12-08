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

L’accueil (`/`) et le catalogue des produits (`/produits`) sont consultables en visiteur, sans connexion. Les pages des clients et des commandes restent réservées aux utilisateurs connectés.

Les utilisateurs connectés peuvent créer une commande depuis **Commandes** en choisissant un client et plusieurs produits avec leurs quantités. Le stock est vérifié puis décrémenté, et le prix unitaire est enregistré au moment de la commande.
