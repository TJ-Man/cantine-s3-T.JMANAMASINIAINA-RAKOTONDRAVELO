<?php

namespace App\Models;

use App\Database;

class Menu
{
    public static function tous()
    {
        return Database::connexion()->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll();
    }
}