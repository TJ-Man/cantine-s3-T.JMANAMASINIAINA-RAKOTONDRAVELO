<?php

namespace App\Controllers;

use App\Models\Menu;
use App\Models\Reservation;
use App\Models\Disponibilite;
use App\Models\Prix;
use Flight;
use DateTime;


class ReservationController
{
    private function r1($client, $couverts, $menu)
    {
        $longueur = mb_strlen($client);
        if ($longueur < 1 || $longueur > 40) {
            return 'R1 : le nom du client doit compter de 1 à 40 caractères.';
        }
        if (!preg_match('/^[0-9]{1,3}\z/', $couverts) || (int) $couverts < 1 || (int) $couverts > 50) {
            return 'R1 : le nombre de couverts doit être un entier de 1 à 50.';
        }
        if (!Menu::existe($menu)) {
            return 'R1 : ce menu n\'existe pas.';
        }

        return null;
    }
    private function r2($debut, $fin)
    {
        $d = $this->lireDate($debut);
        $f = $this->lireDate($fin);
        if ($d === null || $f === null) {
            return 'R2 : les dates doivent être au format AAAA-MM-JJ et exister.';
        }
        if ($f < $d) {
            return 'R2 : la date de fin ne peut pas être avant la date de début.';
        }
        if ($d->diff($f)->days + 1 > 5) {
            return 'R2 : la durée est de 5 jours au maximum.';
        }

        return null;
    }
    private function lireDate($texte)
    {
        $d = DateTime::createFromFormat('!Y-m-d', $texte);
        if ($d === false || $d->format('Y-m-d') !== $texte) {
            return null;
        }
        return $d;
    }
    public function reserver()
    {
        $client = trim($this->lire('client'));
        $menu = $this->lire('menu');
        $couverts = $this->lire('couverts');
        $debut = $this->lire('date_debut');
        $fin = $this->lire('date_fin');
        $dateJour = $this->lire('date_jour');

        $saisie = [
            'client' => $this->lire('client'),
            'menu' => $menu,
            'couverts' => $couverts,
            'date_debut' => $debut,
            'date_fin' => $fin,
        ];

        if ($this->lireDate($dateJour) === null) {
            $this->afficher('Date du jour invalide (format AAAA-MM-JJ).', 'erreur', $saisie, '2026-03-02');
            return;
        }

        $erreur = $this->r1($client, $couverts, $menu);
        if ($erreur === null) {
            $erreur = $this->r2($debut, $fin);
        }
        if ($erreur === null) {
            $erreur = Disponibilite::r3($debut, $dateJour);
        }
        if ($erreur === null) {
            $erreur = Disponibilite::r4((int) $couverts, $debut, $fin);
        }

        if ($erreur !== null) {
            $this->afficher($erreur, 'erreur', $saisie, $dateJour);
            return;
        }


        //montant
        $montant = Prix::calculer($menu, (int) $couverts, $debut, $fin, $dateJour);
        $id = Reservation::creer($client, $menu, (int) $couverts, $debut, $fin, $montant, $dateJour);
        $this->afficher(
            'Réservation n° ' . $id . ' enregistrée. Montant : ' . number_format($montant, 0, '', ' ') . ' Ar.',
            'succes',
            [],
            $dateJour
        );
    }
        // POST /annuler/@id 
    public function annuler($id)
    {
        $dateJour = $this->lire('date_jour');
        $reservation = ctype_digit($id) ? Reservation::trouver((int) $id) : null;
        if ($reservation === null) {
            $this->afficher('R8 : numéro de réservation inconnu.', 'erreur', [], $dateJour);
            return;
        }
        if ($this->lireDate($dateJour) === null) {
            $this->afficher('R8 : date du jour invalide (format AAAA-MM-JJ).', 'erreur', [], $dateJour);
            return;
        }
        if ($reservation['statut'] === 'annulee') {
            $this->afficher('R8 : cette réservation est déjà annulée.', 'erreur', [], $dateJour);
            return;
        }
        $ecart = (int) (new DateTime($dateJour))->diff(new DateTime($reservation['date_debut']))->format('%r%a');
        if ($ecart < 0) {
            $this->afficher('R8 : la réservation a déjà commencé, annulation impossible.', 'erreur', [], $dateJour);
            return;
        }
        if ($ecart >= 7) {
            $pourcentage = 100;
        } elseif ($ecart >= 3) {
            $pourcentage = 50;
        } else {
            $pourcentage = 0;
        }
        $remboursement = intdiv((int) $reservation['montant'] * $pourcentage, 100);
        Reservation::annuler((int) $id, $dateJour, $remboursement);

        $this->afficher(
            'Réservation n° ' . $id . ' annulée. Remboursement : '
                . number_format($remboursement, 0, '', ' ') . ' Ar (' . $pourcentage . ' %).',
            'succes', [], $dateJour
        );
    }
    private function lire($cle)
    {
        $donnees = Flight::request()->data->getData();
        return is_string($donnees[$cle] ?? null) ? $donnees[$cle] : '';
    }
    private function afficher($message, $type, $saisie, $dateJour)
    {
        Flight::render('accueil', [
            'reservations' => Reservation::toutes(),
            'menus' => Menu::tous(),
            'message' => $message,
            'type' => $type,
            'saisie' => $saisie,
            'dateJour' => $dateJour !== '' ? $dateJour : '2026-03-02',
        ]);
    }
}
