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

    public static function verifierR3R4(string $dateJour, string $dateDebut, string $dateFin, int $couverts): ?string
    {
        $jour  = DateTime::createFromFormat('!Y-m-d', $dateJour);
        $debut = DateTime::createFromFormat('!Y-m-d', $dateDebut);
        $fin   = DateTime::createFromFormat('!Y-m-d', $dateFin);

        $valide = $jour !== false && $jour->format('Y-m-d') === $dateJour
            && $debut !== false && $debut->format('Y-m-d') === $dateDebut
            && $fin !== false && $fin->format('Y-m-d') === $dateFin;

        if (!$valide || $fin < $debut) {
            return 'Date invalide';
        }

        $ecart = (int) $jour->diff($debut)->format('%r%a');
        if ($ecart < 2) {
            return 'Refusé — R3';
        }

        $pdo = Database::connexion();
        $stmt = $pdo->prepare(
            "SELECT date_debut, date_fin, couverts FROM reservations
             WHERE statut = 'confirmee' AND date_debut <= :fin AND date_fin >= :debut"
        );
        $stmt->execute([':debut' => $dateDebut, ':fin' => $dateFin]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $nbJours = (int) $debut->diff($fin)->days;

        for ($i = 0; $i <= $nbJours; $i++) {
            $d = new DateTime($dateDebut);
            $d->modify('+' . $i . ' day');
            $s = $d->format('Y-m-d');

            $total = $couverts;
            foreach ($rows as $row) {
                if ($row['date_debut'] <= $s && $row['date_fin'] >= $s) {
                    $total += (int) $row['couverts'];
                }
            }

            if ($total > 120) {
                return 'Refusé — R4';
            }
        }

        return null;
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
