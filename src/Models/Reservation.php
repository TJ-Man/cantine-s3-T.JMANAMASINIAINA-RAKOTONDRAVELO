<?php

namespace App\Models;

use App\Database;
use PDO;
use DateTime;

class Reservation
{
    public static function toutes()
    {
        return Database::connexion()->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll();
    }


    public static function creer($client, $menu, $couverts, $debut, $fin, $montant, $dateReservation)
    {
        $pdo = Database::connexion();

        $stmt = $pdo->prepare(
            "INSERT INTO reservations
                (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
             VALUES (:client, :menu, :couverts, :debut, :fin, :montant, 'confirmee', :date_reservation)"
        );
        $stmt->execute([
            ':client' => $client,
            ':menu' => $menu,
            ':couverts' => $couverts,
            ':debut' => $debut,
            ':fin' => $fin,
            ':montant' => $montant,
            ':date_reservation' => $dateReservation,
        ]);

        return (int) $pdo->lastInsertId();
    }
}
