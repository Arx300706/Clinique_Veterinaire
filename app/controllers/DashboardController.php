<?php
declare(strict_types=1);

namespace app\controllers;

use app\models\DashboardModel;
use app\models\OrderModel;
use app\models\ProductModel;
use app\utils\Liste;
use flight\Engine;
use DateInterval;
use DatePeriod;
use DateTimeImmutable;

/** Tableau de bord réservé au gestionnaire et à l'administrateur (voir routes.php). */
class DashboardController
{
    private const PERIODE_MAX_JOURS = 366;

    public function __construct(private Engine $app) {}

    /** GET /dashboard */
    public function index(): void
    {
        $query = $this->app->request()->query;
        $aujourdhui = (new DateTimeImmutable('today'))->format('Y-m-d');
        $debutMois = (new DateTimeImmutable('first day of this month'))->format('Y-m-d');

        $duSaisi = Liste::texte($query, 'du');
        $auSaisi = Liste::texte($query, 'au');
        $duValide = Liste::date($duSaisi);
        $auValide = Liste::date($auSaisi);
        $erreur = null;

        $datesInvalides = ($duSaisi !== '' && $duValide === '') || ($auSaisi !== '' && $auValide === '');
        if ($datesInvalides) {
            $erreur = 'Les dates doivent être valides et au format AAAA-MM-JJ. La période par défaut est affichée.';
        }

        $du = !$datesInvalides && $duValide !== '' ? $duValide : $debutMois;
        $au = !$datesInvalides && $auValide !== '' ? $auValide : $aujourdhui;
        $debut = new DateTimeImmutable($du);
        $fin = new DateTimeImmutable($au);
        $nbJours = (int) $debut->diff($fin)->format('%a') + 1;

        if ($debut > $fin || $nbJours > self::PERIODE_MAX_JOURS) {
            $du = $debutMois;
            $au = $aujourdhui;
            $erreur = 'Choisissez une période valide de 366 jours maximum. La période du mois en cours est affichée.';
        }

        $model = new DashboardModel($this->app->db());
        $summary = $model->getSummary($du, $au, $aujourdhui);
        $revenus = $model->getDailyRevenue($du, $au);

        $premierJour = new DateTimeImmutable($du);
        $dernierJour = (new DateTimeImmutable($au))->add(new DateInterval('P1D'));
        $jours = new DatePeriod($premierJour, new DateInterval('P1D'), $dernierJour);
        $series = [];
        foreach ($jours as $jour) {
            $date = $jour->format('Y-m-d');
            $series[] = [
                'date' => $date,
                'revenu' => $revenus[$date] ?? 0.0,
            ];
        }

        // Alertes : mêmes conditions que les listes filtrées vers lesquelles elles renvoient
        $produits = new ProductModel($this->app->db());
        $commandes = new OrderModel($this->app->db());
        $stockBas = ['stock_bas' => '1'];
        $retard = ['retard' => '1'];

        $this->app->render('dashboard/index', [
            'alertes' => [
                'stock' => [
                    'total' => $produits->count($stockBas),
                    'lignes' => $produits->getPage(5, 0, $stockBas, 'stock', 'asc'),
                ],
                'retard' => [
                    'total' => $commandes->count($retard),
                    'lignes' => $commandes->getPage(5, 0, $retard, 'date', 'asc'),
                ],
            ],
            'du' => $du,
            'au' => $au,
            'summary' => $summary,
            'series' => $series,
            'erreur' => $erreur,
        ]);
    }
}
