<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

// Recrée la base data/cantine.db à partir de schema.sql et seed.sql.
// À relancer chaque fois qu'on veut repartir des données de démonstration.
$pdo = Database::creer();

$nb = (int) $pdo->query('SELECT COUNT(*) FROM reservations')->fetchColumn();
echo "Base créée : " . Database::cheminParDefaut() . "\n";
echo "Réservations de démonstration : $nb\n";
