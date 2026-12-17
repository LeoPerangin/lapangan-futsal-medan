<?php

namespace App\Controllers;

use App\Libraries\WeatherService;
use App\Models\CourtModel;
use App\Models\MasterDataModel;

class FutsalController extends BaseController
{
    public function index(): string
    {
        return $this->renderFrontendPage('directory', 'FutsalMedan | Direktori & Rekomendasi Lapangan Futsal Kota Medan');
    }

    public function map(): string
    {
        return $this->renderFrontendPage('map', 'FutsalMedan | Peta Sebaran Lapangan Futsal Medan');
    }

    private function renderFrontendPage(string $activePage, string $title): string
    {
        $model = new CourtModel();
        $masterModel = new MasterDataModel();

        $res = $model->getFilteredCourts([], 1, 500);
        $courts = $res['items'];
        $stats = $model->getSummaryStats();

        $masterAll = cache()->remember('futsalmedan_master_all', 300, static fn (): array => $masterModel->getAllMaster());
        $medanWeather = (new WeatherService(timeout: 5))->getMedanSummarySafe();

        return view('futsal/index', [
            'title'            => $title,
            'activePage'       => $activePage,
            'courts'           => $courts,
            'stats'            => $stats,
            'medanWeather'     => $medanWeather,
            'price_categories' => $masterAll['price_categories'] ?? [],
            'districts'        => $masterAll['districts'] ?? [],
            'surface_types'    => $masterAll['surface_types'] ?? [],
            'facilities'       => $masterAll['facilities'] ?? [],
        ]);
    }

    public function admin(): string
    {
        $model = new CourtModel();
        $masterModel = new MasterDataModel();
        $res = $model->getFilteredCourts([], 1, 500);
        $courts = $res['items'];
        $stats = $model->getSummaryStats();

        $masterAll = cache()->remember('futsalmedan_master_all', 300, static fn (): array => $masterModel->getAllMaster());

        return view('futsal/admin', [
            'title'            => 'FutsalMedan | Portal Admin & Manajemen Lapangan',
            'courts'           => $courts,
            'stats'            => $stats,
            'price_categories' => $masterAll['price_categories'] ?? [],
            'districts'        => $masterAll['districts'] ?? [],
            'surface_types'    => $masterAll['surface_types'] ?? [],
            'facilities'       => $masterAll['facilities'] ?? [],
        ]);
    }
}
