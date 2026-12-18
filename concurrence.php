<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Disponibilite;
use Bungalows\ReservationSecurisee;

$fichier = tempnam(sys_get_temp_dir(), 'bungalows-concurrence-');
if ($fichier === false) {
    throw new RuntimeException('Impossible de créer la base temporaire.');
}

$ouvrir = static function () use ($fichier): PDO {
    $db = new PDO('sqlite:' . $fichier);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec('PRAGMA busy_timeout = 0');

    return $db;
};

$inserer = static function (PDO $db, int $idBungalow, string $arrivee, string $depart): void {
    $stmt = $db->prepare(
        "INSERT INTO reservation
            (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
             statut, net, taxe, verse, cree_le)
         VALUES (:id_bungalow, 'Client A', 'a@exemple.mg', :arrivee, :depart,
                 2, 0, 'CONFIRMEE', 100000, 0, 30000, '2026-12-18')"
    );
    $stmt->execute([
        'id_bungalow' => $idBungalow,
        'arrivee' => $arrivee,
        'depart' => $depart,
    ]);
};

$dbInitialisation = $ouvrir();
$dbInitialisation->exec((string) file_get_contents(__DIR__ . '/schema.sql'));
$dbInitialisation->exec((string) file_get_contents(__DIR__ . '/seed.sql'));
unset($dbInitialisation);

$db1 = $ouvrir();
$db2 = $ouvrir();

try {
    // Sans transaction, les deux clients vérifient avant qu'aucun n'insère.
    $libre1 = (new Disponibilite($db1))->estLibre(1, '2027-04-10', '2027-04-12');
    $libre2 = (new Disponibilite($db2))->estLibre(1, '2027-04-10', '2027-04-12');
    if (!$libre1 || !$libre2) {
        throw new RuntimeException('La période de démonstration sans verrou doit être libre au départ.');
    }
    $inserer($db1, 1, '2027-04-10', '2027-04-12');
    $inserer($db2, 1, '2027-04-10', '2027-04-12');
    $conflitsSansVerrou = (new Disponibilite($db1))->compterConflits(1, '2027-04-10', '2027-04-12');
    echo "Sans verrou : les deux vérifications passent, puis $conflitsSansVerrou réservations occupent la même période.\n";

    // Simule une première réservation qui tient encore le verrou d'écriture.
    $db1->exec('BEGIN IMMEDIATE');
    $inserer($db1, 2, '2027-04-20', '2027-04-22');
    $demande = [
        'id_bungalow' => 2,
        'nom_client' => 'Client B',
        'email' => 'b@exemple.mg',
        'arrivee' => '2027-04-20',
        'depart' => '2027-04-22',
        'adultes' => 2,
        'enfants' => 0,
    ];
    $serviceSecurise = new ReservationSecurisee($db2);
    $pendantVerrou = $serviceSecurise->reserver($demande, '2026-12-18');
    if ($pendantVerrou['erreurs'] === []) {
        throw new RuntimeException('La réservation concurrente aurait dû attendre ou être refusée.');
    }
    $db1->exec('COMMIT');

    $apresCommit = $serviceSecurise->reserver($demande, '2026-12-18');
    if (!in_array('Le bungalow est indisponible pendant cette période.', $apresCommit['erreurs'], true)) {
        throw new RuntimeException('Après le commit, la seconde demande doit être refusée comme occupée.');
    }
    echo "Avec BEGIN IMMEDIATE : la seconde tentative est refusée pendant le verrou, puis détectée occupée après le commit.\n";
} finally {
    if ($db1->inTransaction()) {
        $db1->exec('ROLLBACK');
    }
    unset($db1, $db2);
    if (is_file($fichier)) {
        unlink($fichier);
    }
}
