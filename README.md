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
L’accueil des gestionnaires et administrateurs affiche les commandes, les commandes en attente et le chiffre d’affaires des ventes payées pour la période choisie. Le graphique présente les ventes par heure pour une journée, par jour pour une courte période et par mois pour les périodes plus longues.

L’accueil (`/`) et le catalogue des produits (`/produits`) sont consultables en visiteur, sans connexion. Les pages des clients et des commandes restent réservées aux utilisateurs connectés.
Chaque utilisateur connecté peut modifier son propre nom, prénom et e-mail depuis `/profil`. Le rôle n’est ni affiché comme champ modifiable ni accepté par cette requête.
Le mot de passe peut également être changé depuis cette page après vérification de l’ancien mot de passe.
La demande sur `/mot-de-passe-oublie` affiche le même message et un lien de test simulé quel que soit l’état du compte. La limite est de 5 demandes par adresse e-mail sur 15 minutes, y compris pour les adresses inconnues. Le jeton est enregistré sous forme de hash et valable une heure uniquement si le compte existe et que la demande respecte la limite ; un lien simulé pour un compte inconnu ou bloqué est donc invalide. Aucun e-mail n’est envoyé. La page `/reinitialiser-mot-de-passe` permet de choisir un nouveau mot de passe avec un jeton valide, qui est invalidé après utilisation. Exécutez `php database/migrate.php` pour ajouter les tables nécessaires à une base existante.
