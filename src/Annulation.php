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

        public static function calculer(array $reservation, string $jour): array
    {
        $pct = self::pourcentage($jour, $reservation['arrivee']);
        $penalite = self::penalite((int) $reservation['net'], $pct);
        $verse = (int) $reservation['verse'];
        return [
            'pourcentage' => $pct,
            'penalite' => $penalite,
            'remboursement' => max(0, $verse - $penalite),
            'reste_du' => max(0, $penalite - $verse),
        ];
    }

    public static function annuler(PDO $db, int $id, string $jour): array
    {
        $st = $db->prepare('SELECT * FROM reservation WHERE id = :id');
        $st->execute(['id' => $id]);
        $r = $st->fetch();

        if ($r === false) {
            return ['erreurs' => ['Réservation inconnue.']];
        }
        if ($r['statut'] === 'ANNULEE') {
            return ['erreurs' => ['Cette réservation est déjà annulée.']];
        }
        if (Dates::lire($jour) === null) {
            return ['erreurs' => ["La date d'annulation n'est pas valide (AAAA-MM-JJ)."]];
        }
        if ($jour >= $r['depart']) {
            return ['erreurs' => ['Annulation impossible : le séjour est terminé.']];
        }

        $calcul = self::calculer($r, $jour);
        $maj = $db->prepare(
            "UPDATE reservation SET statut = 'ANNULEE', penalite = :p, remboursement = :rb, annulee_le = :j
             WHERE id = :id AND statut = 'CONFIRMEE'"
        );
        $maj->execute(['p' => $calcul['penalite'], 'rb' => $calcul['remboursement'], 'j' => $jour, 'id' => $id]);
        if ($maj->rowCount() !== 1) {
            return ['erreurs' => ['Cette réservation est déjà annulée.']];
        }
        return ['erreurs' => []] + $calcul;
    }
}