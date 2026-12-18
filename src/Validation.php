<?php
declare(strict_types=1);

namespace Bungalows;

final class Validation
{

    public static function verifier(array $d, ?array $bungalow, string $jour): array
    {
        if ($bungalow === null) {
            return ["Ce bungalow n'existe pas."];
        }

        $erreurs = [];
        if (Dates::lire($d['arrivee']) === null) {
            $erreurs[] = "La date d'arrivee n'est pas valide (AAAA-MM-JJ).";
        }
        if (Dates::lire($d['depart']) === null) {
            $erreurs[] = "La date de depart n'est pas valide (AAAA-MM-JJ).";
        }
        if ($erreurs) {
            return $erreurs;
        }

        if ($d['arrivee'] < $jour) {
            $erreurs[] = "L'arrivee ne peut pas être dans le passe.";
        }
        if ($d['depart'] <= $d['arrivee']) {
            $erreurs[] = "Le depart doit être strictement après l'arrivee.";
        }

        $nuits = Dates::ecartJours($d['arrivee'], $d['depart']);
        if ($nuits > 30) {
            $erreurs[] = "Un sejour dure 30 nuits au plus ($nuits demandees).";
        }
        if ($d['adultes'] < 1) {
            $erreurs[] = "Il faut au moins un adulte.";
        }
        $places = $d['adultes'] + intdiv($d['enfants'] + 1, 2);
        if ($places > $bungalow['capacite']) {
            $erreurs[] = "Capacite depassee : $places places necessaires pour {$bungalow['capacite']}.";
        }

        return $erreurs;
    }
}