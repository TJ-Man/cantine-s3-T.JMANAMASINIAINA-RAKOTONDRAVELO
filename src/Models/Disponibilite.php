<?php

namespace App\Models;

use App\Database;
use DateTime;

class Disponibilite
{
    public static function r3($debut, $dateJour)
    {
        $ecart = (int) (new DateTime($dateJour))->diff(new DateTime($debut))->format('%r%a');

        if ($ecart < 2) {
            return 'R3 : le premier jour doit tomber au moins 2 jours après la date du jour.';
        }
        return null;
    }

    public static function r4($couverts, $debut, $fin)
    {
        $jour = new DateTime($debut);
        $dernier = new DateTime($fin);

        while ($jour <= $dernier) {
            $texte = $jour->format('Y-m-d');

            if (self::couvertsReserves($texte) + $couverts > 120) {
                return 'R4 : plus assez de places le ' . $texte . ' (maximum 120 couverts par jour).';
            }

            $jour->modify('+1 day');
        }
        return null;
    }

    private static function couvertsReserves($jour)
    {
        $stmt = Database::connexion()->prepare(
            "SELECT COALESCE(SUM(couverts), 0) FROM reservations
              WHERE statut = 'confirmee' AND date_debut <= :jour1 AND date_fin >= :jour2"
        );
        $stmt->execute([':jour1' => $jour, ':jour2' => $jour]);
        return (int) $stmt->fetchColumn();
    }
}