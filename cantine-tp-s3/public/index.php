<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

Flight::set('flight.views.path', __DIR__ . '/../views');

function calculerMontant(
    int $couverts,
    DateTimeImmutable $debut,
    DateTimeImmutable $fin,
    int $prixCouvert,
    DateTimeImmutable $dateJour
): int {
    $nombreJours = (int) $debut->diff($fin)->format('%a') + 1;
    $nombreRepas = $couverts * $nombreJours;
    $prixBase = $nombreRepas * $prixCouvert;

    $ecart = (int) $dateJour->diff($debut)->format('%r%a');
    $montant = $prixBase;

    // R5 : majoration de 10 % si le début est dans 2 à 4 jours.
    if ($ecart >= 2 && $ecart <= 4) {
        $montant += intdiv($prixBase * 10, 100);
    }

    // R6 : remise de 10 % à partir de 100 repas.
    if ($nombreRepas >= 100) {
        $montant -= intdiv($montant * 10, 100);
    }

    // R7 : arrondi à la centaine supérieure.
    $reste = $montant % 100;
    if ($reste !== 0) {
        $montant += 100 - $reste;
    }

    return $montant;
}

Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,
        'type' => 'succes',
        'saisie' => [],
        'dateJour' => '2026-03-02',
    ]);
});

Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();

    $texte = static fn ($valeur): string =>
        is_scalar($valeur) ? (string) $valeur : '';

    $client = trim($texte($donnees['client'] ?? ''));
    $menu = $texte($donnees['menu'] ?? '');
    $couvertsTexte = $texte($donnees['couverts'] ?? '');
    $dateDebutTexte = $texte($donnees['date_debut'] ?? '');
    $dateFinTexte = $texte($donnees['date_fin'] ?? '');
    $dateJour = $texte($donnees['date_jour'] ?? '');

    // Valeurs à conserver dans le formulaire si la réservation est refusée.
    $saisie = [
        'client' => $client,
        'menu' => $menu,
        'couverts' => $couvertsTexte,
        'date_debut' => $dateDebutTexte,
        'date_fin' => $dateFinTexte,
        'date_jour' => $dateJour
    ];

    $pdo = Database::connexion();
    $message = null;
    $type = 'succes';

    // Vérifie le format et l'existence réelle d'une date AAAA-MM-JJ.
    $lireDate = static function (string $texte): ?DateTimeImmutable {
        if (!preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $texte)) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $texte);
        $erreurs = DateTimeImmutable::getLastErrors();

        if (
            $date === false
            || ($erreurs !== false
                && ($erreurs['warning_count'] > 0 || $erreurs['error_count'] > 0))
            || $date->format('Y-m-d') !== $texte
        ) {
            return null;
        }

        return $date;
    };

    // R1 : nom, couverts et menu.
    $menuExiste = $pdo->prepare('SELECT 1 FROM menus WHERE code = :code');
    $menuExiste->execute([':code' => $menu]);

    if (mb_strlen($client, 'UTF-8') < 1 || mb_strlen($client, 'UTF-8') > 40) {
        $message = 'R1 : le nom doit contenir de 1 à 40 caractères.';
    } elseif (
        !preg_match('/\A[0-9]+\z/', $couvertsTexte)
        || (int) $couvertsTexte < 1
        || (int) $couvertsTexte > 50
    ) {
        $message = 'R1 : les couverts doivent être un entier de 1 à 50.';
    } elseif ($menuExiste->fetchColumn() === false) {
        $message = 'R1 : le menu choisi n’existe pas.';
    }

    // R2 : dates valides, ordre correct et période de cinq jours maximum.
    $debut = null;
    $fin = null;

    if ($message === null) {
        $debut = $lireDate($dateDebutTexte);
        $fin = $lireDate($dateFinTexte);

        if ($debut === null || $fin === null) {
            $message = 'R2 : les dates doivent être valides et au format AAAA-MM-JJ.';
        } elseif ($fin < $debut) {
            $message = 'R2 : la date de fin ne peut pas précéder la date de début.';
        } else {
            $duree = (int) $debut->diff($fin)->format('%a') + 1;

            if ($duree > 5) {
                $message = 'R2 : une réservation ne peut pas dépasser 5 jours.';
            }
        }
    }

    // R3 : le premier jour doit être au moins deux jours après la date du jour fournie.
    if ($message === null) {
        $dateJourObjet = $lireDate($dateJour);

        if ($dateJourObjet === null) {
            $message = 'R3 : la date du jour doit être valide et au format AAAA-MM-JJ.';
        } elseif ($debut < $dateJourObjet->modify('+2 days')) {
            $message = 'R3 : la réservation doit commencer au moins deux jours après la date du jour.';
        }
    }

    // R4 : vérifier chaque jour, en ne comptant que les réservations confirmées.
    if ($message === null) {
        $placesOccupees = $pdo->prepare(
            "SELECT COALESCE(SUM(couverts), 0)
             FROM reservations
             WHERE statut = 'confirmee'
               AND date_debut <= :jour
               AND date_fin >= :jour"
        );

        for ($jour = $debut; $jour <= $fin; $jour = $jour->modify('+1 day')) {
            $placesOccupees->execute([':jour' => $jour->format('Y-m-d')]);
            $totalExistant = (int) $placesOccupees->fetchColumn();

            if ($totalExistant + (int) $couvertsTexte > 120) {
                $message = 'R4 : il ne reste pas assez de places pour toute cette période.';
                break;
            }
        }
    }

    // Enregistrer seulement après la réussite de tous les contrôles.
    if ($message === null) {
        $prixMenu = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
        $prixMenu->execute([':code' => $menu]);
        $prixCouvert = (int) $prixMenu->fetchColumn();

        $montant = calculerMontant(
            (int) $couvertsTexte,
            $debut,
            $fin,
            $prixCouvert,
            $dateJourObjet
        );

        $insertion = $pdo->prepare(
            "INSERT INTO reservations
                (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
             VALUES
                (:client, :menu, :couverts, :date_debut, :date_fin, :montant, 'confirmee', :date_reservation)"
        );

        $insertion->execute([
            ':client' => $client,
            ':menu' => $menu,
            ':couverts' => (int) $couvertsTexte,
            ':date_debut' => $dateDebutTexte,
            ':date_fin' => $dateFinTexte,
            ':montant' => $montant,
            ':date_reservation' => $dateJour,
        ]);

        $montantAffiche = number_format($montant, 0, ',', ' ');
        $message = "Réservation enregistrée avec succès. Montant : $montantAffiche Ar.";
    } else {
        $type = 'erreur';
    }

    Flight::render('accueil', [
        'reservations' => $pdo
            ->query('SELECT * FROM reservations ORDER BY date_debut, id')
            ->fetchAll(),
        'menus' => $pdo
            ->query('SELECT code, libelle, prix FROM menus ORDER BY prix')
            ->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => $saisie,
        'dateJour' => $dateJour,
    ]);
});

Flight::start();
