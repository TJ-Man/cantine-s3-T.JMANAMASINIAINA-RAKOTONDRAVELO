<?php

namespace App\Controllers;

use App\Models\Menu;
use App\Models\Reservation;
use Flight;

class ReservationController
{
    public function reserver()
    {
        $client = trim($this->lire('client'));
        $menu = $this->lire('menu');
        $couverts = $this->lire('couverts');
        $debut = $this->lire('date_debut');
        $fin = $this->lire('date_fin');
        $dateJour = $this->lire('date_jour');
        //montant
        $montant = 0;
        $id = Reservation::creer($client, $menu, (int) $couverts, $debut, $fin, $montant, $dateJour);
        $this->afficher('Réservation n° ' . $id . ' enregistrée. Montant : 0 Ar.', 'succes', [], $dateJour);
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