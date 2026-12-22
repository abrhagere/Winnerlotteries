<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\ReportExport;
use CodeIgniter\HTTP\ResponseInterface;

class Reports extends BaseController
{
    public function index(): string
    {
        $report = service('numberShop')->report();
        $show   = (string) $this->request->getGet('show');
        $allowed = ['all', 'pending', 'sold', 'unsold', 'ft'];

        if (! in_array($show, $allowed, true)) {
            $show = 'all';
        }

        $rows = match ($show) {
            'pending' => $report['pending'],
            'sold'    => $report['sold'],
            'unsold'  => $report['unsold'],
            'ft'      => array_values(array_filter(
                $report['sold'],
                static fn (array $row): bool => (string) $row['ft'] !== ''
            )),
            default   => $report['tickets'],
        };

        $slice = page_slice($rows, (int) $this->request->getGet('page'), 20);

        return view('admin/reports/index', [
            'title'  => 'Reports',
            'report' => $report,
            'show'   => $show,
            'rows'   => $slice['rows'],
            'page'   => $slice['page'],
            'pages'  => $slice['pages'],
            'total'  => $slice['total'],
        ]);
    }

    public function excel(): ResponseInterface
    {
        $report = service('numberShop')->report();
        $export = new ReportExport();

        return $this->download(
            $export->xlsx($report),
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'winner-lottery-report.xlsx'
        );
    }

    public function pdf(): ResponseInterface
    {
        $report = service('numberShop')->report();
        $export = new ReportExport();

        return $this->download($export->pdf($report), 'application/pdf', 'winner-lottery-report.pdf');
    }

    public function csv(): ResponseInterface
    {
        $report = service('numberShop')->report();
        $export = new ReportExport();

        return $this->download($export->csv($report), 'text/csv; charset=UTF-8', 'winner-lottery-report.csv');
    }

    private function download(string $body, string $type, string $name): ResponseInterface
    {
        return $this->response
            ->setHeader('Content-Type', $type)
            ->setHeader('Content-Disposition', 'attachment; filename="' . $name . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($body);
    }
}
