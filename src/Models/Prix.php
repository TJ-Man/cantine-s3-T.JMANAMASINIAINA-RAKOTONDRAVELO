<?php

namespace App\Models;

use App\Database;
use DateTime;

class Prix
{
    public static function calculer($menu, $couverts, $debut, $fin, $dateJour)
    {
        $nbJours = (new DateTime($debut))->diff(new DateTime($fin))->days + 1;
        $repas = $couverts * $nbJours;
        $ecart = (int) (new DateTime($dateJour))->diff(new DateTime($debut))->format('%r%a');

        $montant = $repas * self::prixCouvert($menu);     // R5 : prix de base

        if ($ecart >= 2 && $ecart <= 4) {                  // R5 : majoration express de 10 %
            $montant = $montant + intdiv($montant * 10, 100);
        }
        if ($repas >= 100) {                               // R6 : remise grand groupe de 10 %
            $montant = $montant - intdiv($montant * 10, 100);
        }

        return intdiv($montant + 99, 100) * 100;           // R7 : centaine supérieure
    }

    private static function prixCouvert($menu)
    {
        $stmt = Database::connexion()->prepare('SELECT prix FROM menus WHERE code = :code');
        $stmt->execute([':code' => $menu]);
        return (int) $stmt->fetchColumn();
    }
}
