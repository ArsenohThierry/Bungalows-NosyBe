<?php
declare(strict_types=1);

namespace Bungalows;

final class Tarif
{

    public static function saison(string $nuit): int
    {
        $md = substr($nuit, 5); 
        if (($md >= '07-15' && $md <= '09-15') || $md >= '12-15' || $md <= '01-05') {
            return 150;
        }
        if (($md >= '05-01' && $md <= '07-14') || ($md >= '09-16' && $md <= '11-30')) {
            return 120;
        }
        return 100;
    }

    public static function estWeekEnd(string $nuit): bool
    {
        return in_array((int) Dates::lire($nuit)->format('N'), [5, 6], true);
    }

    public static function prixNuit(int $prixBase, string $nuit): int
    {
        $weekEnd = self::estWeekEnd($nuit) ? 120 : 100;
        return intdiv($prixBase * self::saison($nuit) * $weekEnd + 5000, 10000);
    }

}