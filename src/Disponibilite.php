<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Disponibilite
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // compte les periodes qui se chevauchent 
    public function compterConflits(int $idBungalow, string $arrivee, string $depart, ?int $ignorerReservation = null): int
    {
        $sql = <<<'SQL'
            SELECT COUNT(*)
            FROM (
                SELECT id
                FROM reservation
                WHERE id_bungalow = :id_reservation
                  AND statut = 'CONFIRMEE'
                  AND arrivee < :depart_reservation
                  AND depart > :arrivee_reservation
                  AND (:ignorer IS NULL OR id <> :ignorer)
                UNION ALL
                SELECT id
                FROM fermeture
                WHERE id_bungalow = :id_fermeture
                  AND debut < :depart_fermeture
                  AND fin > :arrivee_fermeture
            ) AS conflits
            SQL;
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'id_reservation' => $idBungalow,
            'depart_reservation' => $depart,
            'arrivee_reservation' => $arrivee,
            'ignorer' => $ignorerReservation,
            'id_fermeture' => $idBungalow,
            'depart_fermeture' => $depart,
            'arrivee_fermeture' => $arrivee,
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function estLibre(int $idBungalow, string $arrivee, string $depart, ?int $ignorerReservation = null): bool
    {
        return $this->compterConflits($idBungalow, $arrivee, $depart, $ignorerReservation) === 0;
    }
}
