# Cantine Tsara Sakafo : projet de départ (TP S3)

Site de réservation de repas pour la cantine Tsara Sakafo, à Antananarivo.
Une seule page : un formulaire et la liste des réservations.

**L'énoncé du TP est dans [`ENONCE.md`](ENONCE.md).** Commencez par le lire en entier.

## Démarrer

```bash
composer install        # installe Flight
php bin/init-db.php     # crée la base data/cantine.db avec les données de démonstration
composer start          # lance le site sur http://localhost:8000
```

Pour repartir des données d'origine, relancez `php bin/init-db.php`.

## Structure

```
public/index.php     routes Flight (seule la page d'accueil existe)
views/accueil.php    la page unique (formulaire + liste)
src/Database.php     connexion à la base SQLite
schema.sql           tables menus et reservations
seed.sql             données de démonstration
bin/init-db.php      recrée la base
modeles/             modèles de journaux à copier dans journal/
journal/             vos journaux (un par personne)
ENONCE.md            le sujet
AIDE-GIT.md          créer le dépôt, pousser, cloner
NOTES.md             aide-mémoire et réponses du binôme
```

## Prérequis

PHP 8.1 ou plus (avec les extensions `pdo_sqlite` et `mbstring`), Composer, Git.
