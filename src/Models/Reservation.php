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
    public static function trouver($id)
    {
        $stmt = Database::connexion()->prepare('SELECT * FROM reservations WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $ligne = $stmt->fetch();
        return $ligne === false ? null : $ligne;
    }

    public static function annuler($id, $dateAnnulation, $remboursement)
    {
        $stmt = Database::connexion()->prepare(
            "UPDATE reservations
                SET statut = 'annulee', date_annulation = :date_annulation, remboursement = :remboursement
              WHERE id = :id AND statut = 'confirmee'"
        );
        $stmt->execute([
            ':date_annulation' => $dateAnnulation,
            ':remboursement' => $remboursement,
            ':id' => $id,
        ]);
    }

}
