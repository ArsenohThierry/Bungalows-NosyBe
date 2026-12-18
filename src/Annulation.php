<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Annulation
{
    public static function joursAvant(string $jour, string $arrivee): int
    {
        return Dates::ecartJours($jour, $arrivee);
    }

    public static function pourcentage(string $jour, string $arrivee): int
    {
        $k = Tarif::saison($arrivee) === 150 ? 2 : 1;
        $jours = self::joursAvant($jour, $arrivee);
        if ($jours >= 14 * $k) { return 0; }
        if ($jours >= 7 * $k)  { return 30; }
        if ($jours >= 2 * $k)  { return 70; }
        return 100;
    }

    public static function penalite(int $net, int $pourcentage): int
    {
        return intdiv($net * $pourcentage + 50, 100); 
    }


}