<?php

namespace App\Models;

use App\Database;

class Menu
{
    public static function tous()
    {
        return Database::connexion()->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll();
    }
    public static function existe($code)
    {
        $stmt = Database::connexion()->prepare('SELECT COUNT(*) FROM menus WHERE code = :code');
        $stmt->execute([':code' => $code]);
        return (int) $stmt->fetchColumn() > 0;
    }
}