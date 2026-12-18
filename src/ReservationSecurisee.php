<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use PDOException;
use LogicException;
use Throwable;

final class ReservationSecurisee
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }


    public function reserver(array $saisie, string $jour): array
    {
        try {
            $this->db->exec('BEGIN IMMEDIATE');
        } catch (PDOException $exception) {
            if ($this->estVerrouOccupe($exception)) {
                return [
                    'erreurs' => ['Une autre réservation est en cours. Réessayez dans un instant.'],
                    'id' => null,
                    'devis' => null,
                    'detail' => [],
                ];
            }
            throw $exception;
        }

        $transactionOuverte = true;
        try {
            $bungalowStmt = $this->db->prepare('SELECT * FROM bungalow WHERE id = :id');
            $bungalowStmt->execute(['id' => $saisie['id_bungalow']]);
            $bungalow = $bungalowStmt->fetch() ?: null;

            $erreurs = Validation::verifier($saisie, $bungalow, $jour);
            $nuits = [];
            if ($erreurs === []) {
                $nuits = Dates::nuits($saisie['arrivee'], $saisie['depart']);
                $minimum = Tarif::sejourMinimal($nuits);
                if (count($nuits) < $minimum) {
                    $erreurs[] = "Séjour minimal non atteint : $minimum nuits minimum pour ces dates.";
                }
                if (!(new Disponibilite($this->db))->estLibre(
                    $saisie['id_bungalow'],
                    $saisie['arrivee'],
                    $saisie['depart']
                )) {
                    $erreurs[] = 'Le bungalow est indisponible pendant cette période.';
                }
            }

            if ($erreurs !== []) {
                $this->db->exec('ROLLBACK');
                $transactionOuverte = false;
                return ['erreurs' => $erreurs, 'id' => null, 'devis' => null, 'detail' => []];
            }

            // Validation::verifier() garantit que le bungalow existe quand les erreurs sont vides.
            if ($bungalow === null) {
                throw new LogicException('Le bungalow validé est introuvable.');
            }
            $prix = Tarif::prixNuits((int) $bungalow['prix_base'], $nuits);
            $devis = (new CalculateurAvantages($this->db))->calculer(
                $nuits,
                $prix,
                Tarif::aUneNuitHauteSaison($nuits),
                $saisie['adultes'],
                $saisie['email'],
                $jour,
                $saisie['arrivee']
            );

            $insert = $this->db->prepare(
                "INSERT INTO reservation
                    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
                     statut, net, taxe, verse, cree_le)
                 VALUES
                    (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants,
                     'CONFIRMEE', :net, :taxe, :verse, :cree_le)"
            );
            $insert->execute([
                'id_bungalow' => $saisie['id_bungalow'],
                'nom_client' => $saisie['nom_client'],
                'email' => $saisie['email'],
                'arrivee' => $saisie['arrivee'],
                'depart' => $saisie['depart'],
                'adultes' => $saisie['adultes'],
                'enfants' => $saisie['enfants'],
                'net' => $devis['net'],
                'taxe' => $devis['taxe'],
                'verse' => $devis['acompte'],
                'cree_le' => $jour,
            ]);

            $id = (int) $this->db->lastInsertId();
            $detail = [];
            foreach ($prix as $nuit => $montant) {
                $detail[] = [$nuit, $montant];
            }

            $this->db->exec('COMMIT');
            $transactionOuverte = false;

            return ['erreurs' => [], 'id' => $id, 'devis' => $devis, 'detail' => $detail];
        } catch (Throwable $exception) {
            if ($transactionOuverte) {
                try {
                    $this->db->exec('ROLLBACK');
                } catch (Throwable $rollbackException) {
                    // Conserver l'exception d'origine si le rollback échoue également.
                }
            }
            throw $exception;
        }
    }

    private function estVerrouOccupe(PDOException $exception): bool
    {
        $code = isset($exception->errorInfo[1]) ? (int) $exception->errorInfo[1] : 0;
        $message = strtolower($exception->getMessage());

        return in_array($code, [5, 6], true)
            || strpos($message, 'database is locked') !== false
            || strpos($message, 'database is busy') !== false;
    }
}
