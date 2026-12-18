<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;
use PDO;

final class CalculateurAvantages
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Applique R8 à R12 aux valeurs calculées par la classe Tarif de A.
     *
     * @param list<string> $nuits Dates incluses de nuitée, comme renvoyées par Dates::nuits()
     * @param array<string, int> $prixParNuit Prix indexés par date, comme renvoyés par Tarif::prixNuits()
     * @return array{
     *   nombre_nuits: int,
     *   sous_total: int,
     *   type_remise: string,
     *   pourcentage_remise: int,
     *   remise: int,
     *   net: int,
     *   taxe: int,
     *   total: int,
     *   acompte: int,
     *   sejours_termines: int,
     *   lignes: list<array{0: string, 1: int|string}>
     * }
     */
    public function calculer(
        array $nuits,
        array $prixParNuit,
        bool $hauteSaison,
        int $adultes,
        string $email,
        string $jour,
        string $arrivee
    ): array
    {
        if (Dates::lire($jour) === null || Dates::lire($arrivee) === null) {
            throw new InvalidArgumentException('La date du jour et la date d’arrivée doivent être valides.');
        }
        if (count($nuits) !== count($prixParNuit)) {
            throw new InvalidArgumentException('Chaque nuit doit avoir un prix calculé par Tarif.');
        }
        foreach ($nuits as $nuit) {
            if (!array_key_exists($nuit, $prixParNuit)) {
                throw new InvalidArgumentException('Le tableau des prix doit contenir chaque date de nuitée.');
            }
        }

        $nombreNuits = count($nuits);
        $sousTotal = array_sum($prixParNuit);

        $longueDuree = $nombreNuits >= 14 ? 15 : ($nombreNuits >= 7 ? 10 : 0);
        $sejoursTermines = $this->compterSejoursTermines($email, $jour);
        $fidelite = 0;
        if (!$hauteSaison) {
            $fidelite = $sejoursTermines >= 5 ? 8 : ($sejoursTermines >= 2 ? 5 : 0);
        }

        // en cas d’egalite, la remise de duree reste retenue (r10).
        $typeRemise = 'aucune';
        $pourcentageRemise = $longueDuree;
        if ($fidelite > $longueDuree) {
            $typeRemise = 'fidélité';
            $pourcentageRemise = $fidelite;
        } elseif ($longueDuree > 0) {
            $typeRemise = 'longue durée';
        }

        $remise = intdiv($sousTotal * $pourcentageRemise + 50, 100);
        $net = $sousTotal - $remise;
        $taxe = 2000 * $adultes * min($nombreNuits, 7);
        $total = $net + $taxe;

        $joursAvantArrivee = Dates::ecartJours($jour, $arrivee);
        if ($joursAvantArrivee < 7) {
            $acompte = $net;
        } else {
            // ceil(30 % du net / 1 000) * 1 000, sans dépasser le net.
            $acompte = min($net, intdiv($net * 30 + 99999, 100000) * 1000);
        }

        $libelleRemise = $typeRemise === 'aucune'
            ? 'Aucune'
            : ucfirst($typeRemise) . ' (' . $pourcentageRemise . ' %)';

        return [
            'nombre_nuits' => $nombreNuits,
            'sous_total' => $sousTotal,
            'type_remise' => $typeRemise,
            'pourcentage_remise' => $pourcentageRemise,
            'remise' => $remise,
            'net' => $net,
            'taxe' => $taxe,
            'total' => $total,
            'acompte' => $acompte,
            'sejours_termines' => $sejoursTermines,
            'lignes' => [
                ['Remise ' . $libelleRemise, $remise],
                ['Net après remise', $net],
                ['Taxe de séjour (sur place)', $taxe],
                ['Total', $total],
                ['Acompte à verser', $acompte],
            ],
        ];
    }

    private function compterSejoursTermines(string $email, string $jour): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM reservation
             WHERE statut = 'CONFIRMEE'
               AND depart <= :jour
               AND LOWER(TRIM(email)) = :email"
        );
        $stmt->execute([
            'jour' => $jour,
            'email' => strtolower(trim($email)),
        ]);

        return (int) $stmt->fetchColumn();
    }
}
