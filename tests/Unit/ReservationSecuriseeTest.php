<?php
declare(strict_types=1);

namespace Tests\Unit;

use Bungalows\Base;
use Bungalows\ReservationSecurisee;
use PDO;
use PHPUnit\Framework\TestCase;

final class ReservationSecuriseeTest extends TestCase
{
    private PDO $db;

    protected function setUp(): void
    {
        $this->db = Base::enMemoire();
        $this->db->exec("INSERT INTO bungalow (id, nom, capacite, prix_base) VALUES (2, 'Vanille', 4, 180000)");
    }

    public function testRecalculeEtEnregistreDevisEtAcompteDansLaReservation(): void
    {
        $resultat = (new ReservationSecurisee($this->db))->reserver($this->demande(), '2026-12-18');

        self::assertSame([], $resultat['erreurs']);
        self::assertSame(1, $resultat['id']);
        self::assertFalse($this->db->inTransaction());

        $reservation = $this->db->query('SELECT * FROM reservation WHERE id = 1')->fetch();
        self::assertSame(1198800, (int) $reservation['net']);
        self::assertSame(28000, (int) $reservation['taxe']);
        self::assertSame(360000, (int) $reservation['verse']);
        self::assertSame('CONFIRMEE', $reservation['statut']);
    }

    public function testSecondeDemandeEstRefuseeEtLaTransactionEstFermee(): void
    {
        $service = new ReservationSecurisee($this->db);
        $premiere = $service->reserver($this->demande(), '2026-12-18');
        $seconde = $service->reserver($this->demande(), '2026-12-18');

        self::assertSame([], $premiere['erreurs']);
        self::assertContains('Le bungalow est indisponible pendant cette période.', $seconde['erreurs']);
        self::assertFalse($this->db->inTransaction());
        self::assertSame(1, (int) $this->db->query('SELECT COUNT(*) FROM reservation')->fetchColumn());
    }

    public function testDemandeInvalideNeLaisseAucuneReservationNiTransactionOuverte(): void
    {
        $demande = $this->demande();
        $demande['adultes'] = 0;

        $resultat = (new ReservationSecurisee($this->db))->reserver($demande, '2026-12-18');

        self::assertNotSame([], $resultat['erreurs']);
        self::assertFalse($this->db->inTransaction());
        self::assertSame(0, (int) $this->db->query('SELECT COUNT(*) FROM reservation')->fetchColumn());
    }

    /** @return array{id_bungalow: int, nom_client: string, email: string, arrivee: string, depart: string, adultes: int, enfants: int} */
    private function demande(): array
    {
        return [
            'id_bungalow' => 2,
            'nom_client' => 'Client Test',
            'email' => 'inconnu@exemple.mg',
            'arrivee' => '2027-02-08',
            'depart' => '2027-02-15',
            'adultes' => 2,
            'enfants' => 0,
        ];
    }
}
