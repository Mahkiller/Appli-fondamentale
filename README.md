# Gargote (FlightPHP + SQLite)

Prérequis : PHP 7.4+ avec pdo_sqlite et mbstring, Composer.

    composer install
    php database/init.php
    php -S localhost:8000 -t public

Ouvrir http://localhost:8000/login

Comptes de démo (mot de passe : gargote123) : admin@gargote.mg, gestion@gargote.mg, caisse@gargote.mg

## Navigation et routes

Une route associe une adresse (URL) et une méthode HTTP à une action de l’application. Par exemple, `GET /clients` affiche la liste des clients. Les liens du menu ouvrent chaque écran à sa propre adresse : `/clients`, `/produits` et `/commandes`.

Si une adresse ne correspond à aucune route, l’application renvoie le statut HTTP `404` et affiche une page « Page introuvable » avec un lien de retour à l’accueil.

Les listes proposent une recherche, un filtre adapté aux données, un tri par colonne et une pagination.

L’accueil (`/`) et le catalogue des produits (`/produits`) sont consultables en visiteur, sans connexion. Les pages des clients et des commandes restent réservées aux utilisateurs connectés.
