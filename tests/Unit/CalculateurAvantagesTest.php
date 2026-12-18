<?php
declare(strict_types=1);

namespace Tests\Unit;

use Bungalows\Base;
use Bungalows\CalculateurAvantages;
use Bungalows\Dates;
use PDO;
use PHPUnit\Framework\TestCase;

final class CalculateurAvantagesTest extends TestCase
{
    private PDO $db;

    protected function setUp(): void
    {
        $this->db = Base::enMemoire();
        $this->db->exec("INSERT INTO bungalow (id, nom, capacite, prix_base) VALUES (1, 'Ylang', 2, 120000)");
    }

    public function testRemiseLongueDureeTaxeEtAcompte(): void
    {
        $devis = (new CalculateurAvantages($this->db))->calculer(
            ...$this->entree([180000, 180000, 180000, 180000, 216000, 216000, 180000], false, 2, 'inconnu@exemple.mg', '2026-12-18', '2027-02-08')
        );

        self::assertSame(1332000, $devis['sous_total']);
        self::assertSame('longue durée', $devis['type_remise']);
        self::assertSame(133200, $devis['remise']);
        self::assertSame(1198800, $devis['net']);
        self::assertSame(28000, $devis['taxe']);
        self::assertSame(360000, $devis['acompte']);
    }

    public function testRemiseLongueDureeDeQuinzePourcentAQuatorzeNuits(): void
    {
        $nuits = [];
        for ($i = 0; $i < 14; $i++) {
            $nuits[] = Dates::ajouter('2027-03-01', $i);
        }
        $prix = array_fill_keys($nuits, 250000);
        foreach (['2027-03-05', '2027-03-06', '2027-03-12', '2027-03-13'] as $nuitWeekend) {
            $prix[$nuitWeekend] = 300000;
        }

        $devis = (new CalculateurAvantages($this->db))->calculer(
            $nuits,
            $prix,
            false,
            2,
            'inconnu@exemple.mg',
            '2026-12-18',
            '2027-03-01'
        );

        self::assertSame(3700000, $devis['sous_total']);
        self::assertSame(555000, $devis['remise']);
        self::assertSame(3145000, $devis['net']);
        self::assertSame(944000, $devis['acompte']);
    }

    public function testFideliteInsensibleAuxMajusculesEtEspacesEtTaxeAdulte(): void
    {
        $this->ajouterSejours('faly@exemple.mg', 5);
        $this->ajouterSejour('faly@exemple.mg', '2027-01-10', '2027-01-12', 'CONFIRMEE');
        $this->ajouterSejour('faly@exemple.mg', '2025-02-10', '2025-02-12', 'ANNULEE');
        $devis = (new CalculateurAvantages($this->db))->calculer(
            ...$this->entree([180000, 180000, 180000, 180000, 216000], false, 3, '  FALY@EXEMPLE.MG  ', '2026-12-18', '2027-02-08')
        );

        self::assertSame(5, $devis['sejours_termines']);
        self::assertSame('fidélité', $devis['type_remise']);
        self::assertSame(74880, $devis['remise']);
        self::assertSame(861120, $devis['net']);
        self::assertSame(30000, $devis['taxe']);
        self::assertSame(259000, $devis['acompte']);
    }

    public function testRemiseFideliteDeCinqPourcentApresDeuxSejoursTermines(): void
    {
        $this->ajouterSejours('rakoto@exemple.mg', 2);
        $devis = (new CalculateurAvantages($this->db))->calculer(
            ['2027-02-08', '2027-02-09', '2027-02-10', '2027-02-11', '2027-02-12'],
            [
                '2027-02-08' => 180000,
                '2027-02-09' => 180000,
                '2027-02-10' => 180000,
                '2027-02-11' => 180000,
                '2027-02-12' => 216000,
            ],
            false,
            2,
            'rakoto@exemple.mg',
            '2026-12-18',
            '2027-02-08'
        );

        self::assertSame(2, $devis['sejours_termines']);
        self::assertSame('fidélité', $devis['type_remise']);
        self::assertSame(46800, $devis['remise']);
        self::assertSame(889200, $devis['net']);
        self::assertSame(267000, $devis['acompte']);
    }

    public function testFideliteNeSAppliquePasSiUneNuitEstEnHauteSaison(): void
    {
        $this->ajouterSejours('faly@exemple.mg', 5);
        $devis = (new CalculateurAvantages($this->db))->calculer(
            ...$this->entree([270000, 270000, 270000, 270000, 270000], true, 2, 'faly@exemple.mg', '2026-12-18', '2027-07-13')
        );

        self::assertSame('aucune', $devis['type_remise']);
        self::assertSame(0, $devis['remise']);
        self::assertSame(1350000, $devis['net']);
        self::assertSame(20000, $devis['taxe']);
    }

    public function testAcompteEntierSiArriveeDansMoinsDeSeptJoursEtTaxePlafonnee(): void
    {
        $devis = (new CalculateurAvantages($this->db))->calculer(
            ...$this->entree(array_fill(0, 10, 260000), false, 2, 'inconnu@exemple.mg', '2027-02-26', '2027-03-01')
        );

        self::assertSame(2340000, $devis['net']);
        self::assertSame(28000, $devis['taxe']);
        self::assertSame(2340000, $devis['acompte']);
    }

    public function testAcompteEstArrondiAuMillierSuperieurEtSeptJoursRestentATrentePourcent(): void
    {
        $devis = (new CalculateurAvantages($this->db))->calculer(
            ...$this->entree([100001], false, 1, 'inconnu@exemple.mg', '2026-12-31', '2027-01-07')
        );

        self::assertSame(100001, $devis['net']);
        self::assertSame(31000, $devis['acompte']);
    }

    /** @param list<int> $prix */
    private function entree(array $prix, bool $hauteSaison, int $adultes, string $email, string $jour, string $arrivee): array
    {
        $nuits = [];
        $prixParNuit = [];
        foreach ($prix as $i => $montant) {
            $date = Dates::ajouter($arrivee, $i);
            $nuits[] = $date;
            $prixParNuit[$date] = $montant;
        }

        return [$nuits, $prixParNuit, $hauteSaison, $adultes, $email, $jour, $arrivee];
    }

    private function ajouterSejours(string $email, int $nombre): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO reservation
                (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
                 statut, net, taxe, verse, cree_le)
             VALUES (1, 'Client', :email, :arrivee, :depart, 1, 0, 'CONFIRMEE', 1, 0, 0, '2025-01-01')"
        );
        for ($i = 0; $i < $nombre; $i++) {
            $jour = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
            $stmt->execute([
                'email' => $email,
                'arrivee' => '2025-01-' . $jour,
                'depart' => '2025-01-' . str_pad((string) ($i + 2), 2, '0', STR_PAD_LEFT),
            ]);
        }
    }

    private function ajouterSejour(string $email, string $arrivee, string $depart, string $statut): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO reservation
                (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
                 statut, net, taxe, verse, cree_le)
             VALUES (1, \'Client\', :email, :arrivee, :depart, 1, 0, :statut, 1, 0, 0, \'2025-01-01\')'
        );
        $stmt->execute([
            'email' => $email,
            'arrivee' => $arrivee,
            'depart' => $depart,
            'statut' => $statut,
        ]);
    }
}
