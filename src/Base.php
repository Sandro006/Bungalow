<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Connexion SQLite de l'application. */
final class Base
{
    /** Base de l'application, créée avec les données de démonstration au premier appel. */
    public static function ouvrir(): PDO
    {
        $config = require __DIR__ . '/Config/database.php';
        $nouvelle = !file_exists($config['chemin']);
        $db = self::connexion('sqlite:' . $config['chemin']);
        if ($nouvelle) {
            $db->exec(file_get_contents($config['schema']));
            $db->exec(file_get_contents($config['seed']));
        }
        return $db;
    }

    /** Base vide en mémoire, avec le schéma seulement : sert aux tests. */
    public static function enMemoire(): PDO
    {
        $config = require __DIR__ . '/Config/database.php';
        $db = self::connexion('sqlite::memory:');
        $db->exec(file_get_contents($config['schema']));
        return $db;
    }

    private static function connexion(string $dsn): PDO
    {
        $db = new PDO($dsn);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec('PRAGMA foreign_keys = ON');
        return $db;
    }
}
