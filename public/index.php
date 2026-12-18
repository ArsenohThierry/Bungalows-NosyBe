<?php
declare(strict_types=1);

use Bungalows\Base;
use Bungalows\CalculateurAvantages;
use Bungalows\Dates;
use Bungalows\Validation;
use Bungalows\Disponibilite;
use Bungalows\Tarif;
use Bungalows\ReservationSecurisee;
use Bungalows\Annulation;

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';


Flight::set('flight.log_errors', true);
Flight::set('flight.handle_errors', true);
Flight::set('flight.debug', true);

Flight::set('flight.views.path', __DIR__ . '/../app/views');

function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par defaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /devis          calcule et affiche le devis, ou les refus
//   POST /reserver       enregistre la reservation
//   POST /annuler/@id    annule une reservation

Flight::route('POST /devis', function (): void {
    $db = Base::ouvrir();
    $saisie = demande();
    $jour = jourDuFormulaire();

    $st = $db->prepare('SELECT * FROM bungalow WHERE id = :id');
    $st->execute(['id' => $saisie['id_bungalow']]);
    $bungalow = $st->fetch() ?: null;

    // Niveau 1 : validation (R1, R3, R4)
    $erreurs = Validation::verifier($saisie, $bungalow, $jour);
    $lignes = [];
    $detail = [];

    // Si la demande est valide : séjour minimal (R7) et disponibilité (R2), les deux refus peuvent s'afficher ensemble
    if ($erreurs === []) {
        $nuits = Dates::nuits($saisie['arrivee'], $saisie['depart']);
        $minimum = Tarif::sejourMinimal($nuits);
        if (count($nuits) < $minimum) {
            $erreurs[] = "Séjour minimal non atteint : $minimum nuits minimum pour ces dates.";
        }
        if (!(new Disponibilite($db))->estLibre($saisie['id_bungalow'], $saisie['arrivee'], $saisie['depart'])) {
            $erreurs[] = 'Le bungalow est indisponible pendant cette période.';
        }

        // Devis (partie A : nuits et sous-total ; B ajoute remise, net, taxe, total, acompte)
        if ($erreurs === []) {
            $prix = Tarif::prixNuits((int) $bungalow['prix_base'], $nuits);
            $lignes[] = ['Nombre de nuits', (string) count($nuits)];
            $lignes[] = ['Sous-total', array_sum($prix)];
            foreach ($prix as $nuit => $p) {
                $detail[] = [$nuit, $p];
            }

            $avantages = (new CalculateurAvantages($db))->calculer(
                $nuits,
                $prix,
                Tarif::aUneNuitHauteSaison($nuits),
                $saisie['adultes'],
                $saisie['email'],
                $jour,
                $saisie['arrivee']
            );
            $lignes = array_merge($lignes, $avantages['lignes']);
        }
    }

    $resultat = $erreurs === []
        ? ['lignes' => $lignes, 'detail' => $detail, 'reservable' => true]
        : ['erreurs' => $erreurs, 'reservable' => false];
    page(['saisie' => $saisie, 'jour' => $jour, 'resultat' => $resultat]);
});

Flight::route('POST /reserver', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();

    try {
        $reservation = (new ReservationSecurisee(Base::ouvrir()))->reserver($saisie, $jour);
    } catch (Throwable $exception) {
        page([
            'saisie' => $saisie,
            'jour' => $jour,
            'resultat' => ['erreurs' => ['Une erreur empêche l’enregistrement de la réservation.'], 'reservable' => false],
        ]);
        return;
    }

    if ($reservation['erreurs'] !== []) {
        page([
            'saisie' => $saisie,
            'jour' => $jour,
            'resultat' => ['erreurs' => $reservation['erreurs'], 'reservable' => false],
        ]);
        return;
    }

    if ($reservation['devis'] === null || $reservation['id'] === null) {
        page([
            'saisie' => $saisie,
            'jour' => $jour,
            'resultat' => ['erreurs' => ['La réservation n’a pas pu être confirmée.'], 'reservable' => false],
        ]);
        return;
    }

    $devis = $reservation['devis'];
    $lignes = [
        ['Nombre de nuits', (string) $devis['nombre_nuits']],
        ['Sous-total', $devis['sous_total']],
    ];
    $lignes = array_merge($lignes, $devis['lignes']);
    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'message' => [
            'type' => 'ok',
            'texte' => 'Réservation n°' . $reservation['id'] . ' confirmée. L’acompte a été enregistré comme versé.',
        ],
        'resultat' => ['lignes' => $lignes, 'detail' => $reservation['detail'], 'reservable' => false],
    ]);
});


Flight::route('POST /annuler/@id', function (string $id): void {
    $db = Base::ouvrir();
    $jour = jourDuFormulaire();
    $res = Annulation::annuler($db, (int) $id, $jour);

    if ($res['erreurs'] !== []) {
        page(['message' => ['type' => 'erreur', 'texte' => implode(' ', $res['erreurs'])]]);
        return;
    }
    page([
        'message' => ['type' => 'ok', 'texte' => "Réservation n°$id annulée."],
        'resultat' => ['lignes' => [
            ['Pénalité (' . $res['pourcentage'] . ' % du net)', $res['penalite']],
            ['Remboursement', $res['remboursement']],
            ['Reste dû', $res['reste_du']],
        ], 'reservable' => false],
    ]);
});
// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /reserver       enregistre la réservation
//   POST /annuler/@id    annule une réservation
// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /reserver       enregistre la réservation
//   POST /annuler/@id    annule une réservation

Flight::start();
