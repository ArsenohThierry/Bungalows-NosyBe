<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Disponibilite;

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

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());

Flight::route('POST /devis', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();
    $bungalowStmt = $db->prepare('SELECT id FROM bungalow WHERE id = :id');
    $bungalowStmt->execute(['id' => $saisie['id_bungalow']]);
    $bungalow = $bungalowStmt->fetch();

    if ($bungalow === false) {
        page([
            'saisie' => $saisie,
            'jour' => $jour,
            'resultat' => ['erreurs' => ['Le bungalow sélectionné n’existe pas.'], 'reservable' => false],
        ]);
        return;
    }

    $disponibilite = new Disponibilite($db);
    $erreurs = [];
    if (!$disponibilite->estLibre($saisie['id_bungalow'], $saisie['arrivee'], $saisie['depart'])) {
        $erreurs[] = 'Le bungalow est indisponible pendant cette période.';
    }

    $resultat = $erreurs === []
        ? ['lignes' => [['Demande', 'demande acceptable']], 'reservable' => false]
        : ['erreurs' => $erreurs, 'reservable' => false];
    page(['saisie' => $saisie, 'jour' => $jour, 'resultat' => $resultat]);
});

Flight::start();
