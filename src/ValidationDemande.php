<?php
declare(strict_types=1);

namespace Bungalows;

/** Contrôles du niveau 1 qui précèdent la recherche de disponibilité. */
final class ValidationDemande
{
    /** @return string[] Les dates invalides sont renvoyées seules. */
    public static function erreurs(array $demande, string $jour, int $capacite): array
    {
        $arrivee = Dates::lire($demande['arrivee']);
        $depart = Dates::lire($demande['depart']);
        if ($arrivee === null || $depart === null) {
            return ['Les dates saisies sont invalides.'];
        }
        if (Dates::lire($jour) === null) {
            return ['La date du jour (simulation) est invalide.'];
        }

        $erreurs = [];
        if ($demande['arrivee'] < $jour) {
            $erreurs[] = "L'arrivée ne peut pas être dans le passé.";
        }
        if ($demande['depart'] <= $demande['arrivee']) {
            $erreurs[] = "Le départ doit être strictement après l'arrivée.";
        } else {
            $nuits = Dates::ecartJours($demande['arrivee'], $demande['depart']);
            if ($nuits > 30) {
                $erreurs[] = 'Un séjour ne peut pas dépasser 30 nuits.';
            }
        }

        if ($demande['adultes'] < 1) {
            $erreurs[] = 'Il faut au moins un adulte.';
        }
        if ($demande['enfants'] < 0) {
            $erreurs[] = 'Le nombre d’enfants ne peut pas être négatif.';
        }
        $places = $demande['adultes'] + intdiv($demande['enfants'] + 1, 2);
        if ($places > $capacite) {
            $erreurs[] = "Capacité dépassée : {$demande['adultes']} adultes et {$demande['enfants']} enfants occupent {$places} places pour {$capacite}.";
        }

        return $erreurs;
    }
}
