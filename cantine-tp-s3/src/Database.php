<?php

declare(strict_types=1);

namespace App;

use PDO;
use RuntimeException;

/**
 * Connexion à la base SQLite (fournie dans le projet de départ).
 */
final class Database
{
    public static function racine(): string
    {
        return dirname(__DIR__);
    }

    public static function cheminParDefaut(): string
    {
        return self::racine() . '/data/cantine.db';
    }

    /**
     * Ouvre la base existante.
     */
    public static function connexion(?string $chemin = null): PDO
    {
        $chemin ??= self::cheminParDefaut();

        if ($chemin !== ':memory:' && !is_file($chemin)) {
            throw new RuntimeException(
                "Base introuvable : $chemin. Lancer d'abord : php bin/init-db.php"
            );
        }

        return self::ouvrir($chemin);
    }

    /**
     * Crée une base neuve à partir de schema.sql puis seed.sql.
     * Une base déjà présente au même chemin est remplacée.
     */
    public static function creer(?string $chemin = null): PDO
    {
        $chemin ??= self::cheminParDefaut();

        if ($chemin !== ':memory:') {
            $dossier = dirname($chemin);
            if (!is_dir($dossier)) {
                mkdir($dossier, 0775, true);
            }
            if (is_file($chemin)) {
                unlink($chemin);
            }
        }

        $pdo = self::ouvrir($chemin);
        $pdo->exec((string) file_get_contents(self::racine() . '/schema.sql'));
        $pdo->exec((string) file_get_contents(self::racine() . '/seed.sql'));

        return $pdo;
    }

    private static function ouvrir(string $chemin): PDO
    {
        $pdo = new PDO('sqlite:' . $chemin);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON');

        return $pdo;
    }
}
