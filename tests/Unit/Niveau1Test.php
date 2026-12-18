<?php
declare(strict_types=1);

namespace Tests\Unit;

use Bungalows\Base;
use Bungalows\Disponibilite;
use PHPUnit\Framework\TestCase;

final class Niveau1Test extends TestCase
{
    public function testDisponibiliteTraiteLesBornesEtIgnoreUneReservation(): void
    {
        $db = Base::enMemoire();
        $db->exec("INSERT INTO bungalow (id, nom, capacite, prix_base) VALUES (1, 'Ylang', 2, 120000)");
        $db->exec("INSERT INTO reservation (id, id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le) VALUES (1, 1, 'Client', 'client@exemple.mg', '2027-01-10', '2027-01-14', 2, 0, 'CONFIRMEE', 1, 0, 0, '2026-12-18')");
        $db->exec("INSERT INTO reservation (id, id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le) VALUES (2, 1, 'Client', 'client@exemple.mg', '2027-01-14', '2027-01-16', 2, 0, 'ANNULEE', 1, 0, 0, '2026-12-18')");
        $db->exec("INSERT INTO fermeture (id_bungalow, debut, fin, motif) VALUES (1, '2027-02-01', '2027-02-05', 'Travaux')");
        $disponibilite = new Disponibilite($db);

        self::assertTrue($disponibilite->estLibre(1, '2027-01-14', '2027-01-16'));
        self::assertFalse($disponibilite->estLibre(1, '2027-01-13', '2027-01-15'));
        self::assertTrue($disponibilite->estLibre(1, '2027-01-13', '2027-01-15', 1));
        self::assertFalse($disponibilite->estLibre(1, '2027-02-04', '2027-02-06'));
    }

}
