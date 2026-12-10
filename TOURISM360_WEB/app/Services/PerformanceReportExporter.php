<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\Title;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpWord\IOFactory as WordWriterFactory;
use PhpOffice\PhpWord\PhpWord;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * @phpstan-type Metric array{label: string, value: int|float|string, hint: string, icon: string, color: string}
 * @phpstan-type Series array{label: string, values: list<int|float>, color: string}
 * @phpstan-type Chart array{title: string, subtitle: string, labels: list<string>, series: list<Series>}
 * @phpstan-type BreakdownRow array{label: string, value: int|float, color: string}
 * @phpstan-type Breakdown array{title: string, rows: list<BreakdownRow>}
 * @phpstan-type Report array{metrics: list<Metric>, chart: Chart, breakdown: Breakdown, destinations: \Illuminate\Database\Eloquent\Collection<int, \App\Models\Destination>}
 * @phpstan-type Context array{userName: string, roleLabel: string, generatedAt: string, period: string, filename: string, isDemo: bool}
 */
class PerformanceReportExporter
{
    /**
     * @param  Report  $report
     * @param  Context  $context
     */
    public function export(string $format, array $report, array $context): Response
    {
        return match ($format) {
            'pdf' => $this->pdf($report, $context),
            'docx' => $this->docx($report, $context),
            'xlsx' => $this->xlsx($report, $context),
            default => abort(404),
        };
    }

    /** @param Report $report @param Context $context */
    private function pdf(array $report, array $context): Response
    {
        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);

        $document = new Dompdf($options);
        $document->loadHtml(view('exports.dashboard-pdf', compact('report', 'context'))->render(), 'UTF-8');
        $document->setPaper('A4', 'landscape');
        $document->render();
        $canvas = $document->getCanvas();
        $font = $document->getFontMetrics()->getFont('DejaVu Sans', 'normal');
        $canvas->page_text(
            $canvas->get_width() - 92,
            $canvas->get_height() - 19,
            __('Page :current of :total', ['current' => '{PAGE_NUM}', 'total' => '{PAGE_COUNT}']),
            $font,
            7,
            [0.48, 0.53, 0.49],
        );

        return response($document->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$context['filename'].'.pdf"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** @param Report $report @param Context $context */
    private function docx(array $report, array $context): BinaryFileResponse
    {
        $word = new PhpWord;
        $word->setDefaultFontName('Aptos');
        $word->setDefaultFontSize(10);
        $word->getDocumentProperties()->setCreator('Tourism360')->setTitle('Laporan performa '.$context['roleLabel']);
        $section = $word->addSection([
            'pageSizeW' => 15840,
            'pageSizeH' => 12240,
            'marginTop' => 720,
            'marginBottom' => 720,
            'marginLeft' => 720,
            'marginRight' => 720,
        ]);
        $section->addText('TOURISM360', ['bold' => true, 'size' => 9, 'color' => '1F684F', 'allCaps' => true]);
        $section->addTitle(__('Performance report'), 1);
        $section->addText($context['roleLabel'].' · '.$context['userName'], ['size' => 12, 'bold' => true, 'color' => '183A2D']);
        $section->addText(__('Reporting period').': '.$context['period'], ['size' => 9, 'color' => '637168']);
        $section->addText(__('Generated').': '.$context['generatedAt'], ['size' => 9, 'color' => '637168']);
        if ($context['isDemo']) {
            $section->addText(__('This report contains sample data for a local demo account.'), ['size' => 9, 'bold' => true, 'color' => '8A5B14', 'bgColor' => 'FFF4D8']);
        }
        $section->addTextBreak(1);

        $section->addTitle(__('Key performance indicators'), 2);
        $kpiTable = $section->addTable(['borderSize' => 4, 'borderColor' => 'DDE5DF', 'cellMargin' => 110, 'width' => 10000, 'unit' => 'pct']);
        $kpiTable->addRow();
        foreach ($report['metrics'] as $metric) {
            $cell = $kpiTable->addCell(2500, ['bgColor' => 'F2F6F3', 'valign' => 'center']);
            $cell->addText(__($metric['label']), ['size' => 8, 'color' => '526158']);
            $cell->addText($this->metricValue($metric['value']), ['size' => 16, 'bold' => true, 'color' => '183A2D']);
            $cell->addText(__($metric['hint']), ['size' => 7, 'color' => '68766D']);
        }

        $section->addTextBreak(1);
        $section->addTitle(__($report['chart']['title']), 2);
        $section->addText(__($report['chart']['subtitle']), ['size' => 9, 'color' => '637168']);

        $chartSeries = $report['chart']['series'];
        $first = $chartSeries[0];
        $wordChart = $section->addChart('line', $report['chart']['labels'], $first['values'], [
            'width' => 960,
            'height' => 410,
            'colors' => array_map(static fn (array $item): string => ltrim($item['color'], '#'), $chartSeries),
            'title' => __($report['chart']['title']),
            'showLegend' => true,
            'LegendPosition' => 'b',
            'showAxisLabels' => true,
            'gridY' => true,
            'categoryAxisTitle' => __('Week'),
            'valueAxisTitle' => __('Activity'),
        ], __($first['label']));

        foreach (array_slice($chartSeries, 1) as $series) {
            $wordChart->addSeries($report['chart']['labels'], $series['values'], __($series['label']));
        }

        $section->addTextBreak(1);
        $section->addTitle(__($report['breakdown']['title']), 2);
        $this->addWordTable($section, [__('Category'), __('Count')], array_map(
            static fn (array $row): array => [__($row['label']), $row['value']],
            $report['breakdown']['rows'],
        ));

        if ($report['destinations']->isNotEmpty()) {
            $section->addTitle(__('Destination references'), 2);
            $this->addWordTable($section, [__('Destination'), __('Province'), __('Category')], $report['destinations']
                ->map(static fn ($destination): array => [
                    $destination->localized('name'),
                    $destination->localized('province'),
                    $destination->localized('category'),
                ])->all());
        }

        $footer = $section->addFooter();
        $footer->addPreserveText('Tourism360 · '.$context['generatedAt'].' · '.__('Page :current of :total', ['current' => '{PAGE}', 'total' => '{NUMPAGES}']), ['size' => 8, 'color' => '7A867D']);

        $path = $this->temporaryPath('tourism360-report-', '.docx');
        try {
            WordWriterFactory::createWriter($word, 'Word2007')->save($path);
        } catch (Throwable $error) {
            @unlink($path);
            throw $error;
        }

        return response()->download($path, $context['filename'].'.docx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'X-Content-Type-Options' => 'nosniff',
        ])->deleteFileAfterSend();
    }

    /** @param Report $report @param Context $context */
    private function xlsx(array $report, array $context): BinaryFileResponse
    {
        $spreadsheet = new Spreadsheet;
        $summary = $spreadsheet->getActiveSheet();
        $summary->setTitle('Ringkasan');
        $summary->mergeCells('A1:H1');
        $this->setString($summary, 'A1', 'TOURISM360 · '.__('Performance report'));
        $summary->getStyle('A1:H1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 18, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '174737']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $summary->getRowDimension(1)->setRowHeight(34);
        $summary->mergeCells('A2:H2');
        $this->setString($summary, 'A2', $context['roleLabel'].' · '.$context['userName'].' · '.$context['period']);
        $summary->getStyle('A2:H2')->getFont()->getColor()->setRGB('637168');
        if ($context['isDemo']) {
            $summary->mergeCells('A3:H3');
            $this->setString($summary, 'A3', __('This report contains sample data for a local demo account.'));
            $summary->getStyle('A3:H3')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => '8A5B14']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFF4D8']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
        }

        foreach (range('A', 'H') as $column) {
            $summary->getColumnDimension($column)->setWidth(15);
        }

        $summary->mergeCells('A4:H4');
        $this->setString($summary, 'A4', __('Key performance indicators'));
        $summary->getStyle('A4:H4')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('174737');
        foreach ($report['metrics'] as $index => $metric) {
            $firstColumn = 1 + ($index * 2);
            $lastColumn = $firstColumn + 1;
            $first = Coordinate::stringFromColumnIndex($firstColumn);
            $last = Coordinate::stringFromColumnIndex($lastColumn);
            $labelRow = 5;
            $valueRow = 6;
            $hintRow = 7;
            foreach ([[$labelRow, __($metric['label'])], [$valueRow, $this->metricValue($metric['value'])], [$hintRow, __($metric['hint'])]] as [$row, $value]) {
                $summary->mergeCells("{$first}{$row}:{$last}{$row}");
                $this->setString($summary, "{$first}{$row}", (string) $value);
            }
            $summary->getStyle("{$first}5:{$last}7")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F2F6F3']],
                'borders' => ['outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DDE5DF']]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            ]);
            $summary->getStyle("{$first}5")->getFont()->setSize(9)->getColor()->setRGB('526158');
            $summary->getStyle("{$first}6")->getFont()->setBold(true)->setSize(16)->getColor()->setRGB('183A2D');
            $summary->getStyle("{$first}7")->getFont()->setSize(8)->getColor()->setRGB('68766D');
        }
        $summary->getRowDimension(6)->setRowHeight(28);

        $summary->mergeCells('A10:H10');
        $this->setString($summary, 'A10', __('Generated').': '.$context['generatedAt']);
        $summary->getStyle('A10')->getFont()->setSize(9)->getColor()->setRGB('637168');
        $summary->freezePane('A5');

        $trendSheet = $spreadsheet->createSheet();
        $trendSheet->setTitle('Tren 90 Hari');
        $this->setString($trendSheet, 'A1', __('Week'));
        foreach ($report['chart']['series'] as $index => $series) {
            $column = Coordinate::stringFromColumnIndex($index + 2);
            $this->setString($trendSheet, $column.'1', __($series['label']));
        }
        foreach ($report['chart']['labels'] as $index => $label) {
            $row = $index + 2;
            $this->setString($trendSheet, 'A'.$row, $label);
            foreach ($report['chart']['series'] as $seriesIndex => $series) {
                $column = Coordinate::stringFromColumnIndex($seriesIndex + 2);
                $trendSheet->setCellValue($column.$row, $series['values'][$index]);
            }
        }
        $lastRow = count($report['chart']['labels']) + 1;
        $lastSeriesColumn = Coordinate::stringFromColumnIndex(count($report['chart']['series']) + 1);
        $trendSheet->getStyle('A1:'.$lastSeriesColumn.'1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '174737']],
        ]);
        $trendSheet->getStyle('A1:'.$lastSeriesColumn.$lastRow)->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_HAIR)->getColor()->setRGB('DDE5DF');
        $trendSheet->getColumnDimension('A')->setWidth(18);
        for ($column = 2; $column <= count($report['chart']['series']) + 1; $column++) {
            $trendSheet->getColumnDimension(Coordinate::stringFromColumnIndex($column))->setWidth(22);
        }
        $trendSheet->freezePane('B2');
        $trendSheet->setAutoFilter('A1:'.$lastSeriesColumn.$lastRow);
        $trendSheet->addChart($this->spreadsheetChart($report));

        $detailSheet = $spreadsheet->createSheet();
        $detailSheet->setTitle('Rincian KPI');
        foreach ([__('Indicator'), __('Value'), __('Detail')] as $index => $header) {
            $this->setString($detailSheet, Coordinate::stringFromColumnIndex($index + 1).'1', $header);
        }
        foreach ($report['metrics'] as $index => $metric) {
            $row = $index + 2;
            $this->setString($detailSheet, 'A'.$row, __($metric['label']));
            $this->setString($detailSheet, 'B'.$row, $this->metricValue($metric['value']));
            $this->setString($detailSheet, 'C'.$row, __($metric['hint']));
        }
        $breakdownStart = count($report['metrics']) + 5;
        $this->setString($detailSheet, 'A'.$breakdownStart, __($report['breakdown']['title']));
        $detailSheet->mergeCells("A{$breakdownStart}:C{$breakdownStart}");
        $this->setString($detailSheet, 'A'.($breakdownStart + 1), __('Category'));
        $this->setString($detailSheet, 'B'.($breakdownStart + 1), __('Count'));
        $lastDetailRow = $breakdownStart + 1;
        foreach ($report['breakdown']['rows'] as $index => $row) {
            $excelRow = $breakdownStart + $index + 2;
            $this->setString($detailSheet, 'A'.$excelRow, __($row['label']));
            $detailSheet->setCellValue('B'.$excelRow, $row['value']);
            $lastDetailRow = $excelRow;
        }
        if ($report['destinations']->isNotEmpty()) {
            $destinationStart = $breakdownStart + count($report['breakdown']['rows']) + 5;
            $this->setString($detailSheet, 'A'.$destinationStart, __('Destination references'));
            $detailSheet->mergeCells("A{$destinationStart}:C{$destinationStart}");
            foreach ([__('Destination'), __('Province'), __('Category')] as $index => $header) {
                $this->setString($detailSheet, Coordinate::stringFromColumnIndex($index + 1).($destinationStart + 1), $header);
            }
            foreach ($report['destinations'] as $index => $destination) {
                $row = $destinationStart + $index + 2;
                $this->setString($detailSheet, 'A'.$row, $destination->localized('name'));
                $this->setString($detailSheet, 'B'.$row, $destination->localized('province'));
                $this->setString($detailSheet, 'C'.$row, $destination->localized('category'));
                $lastDetailRow = $row;
            }
            $detailSheet->getStyle('A'.($destinationStart + 1).':C'.($destinationStart + 1))->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '174737']],
            ]);
            $detailSheet->getStyle("A{$destinationStart}:C{$destinationStart}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => '174737']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E7F0E7']],
            ]);
        }
        $detailSheet->getStyle('A1:C1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '174737']],
        ]);
        $detailSheet->getStyle('A'.($breakdownStart + 1).':C'.($breakdownStart + 1))->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '174737']],
        ]);
        $detailSheet->getStyle("A1:C{$lastDetailRow}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_HAIR)->getColor()->setRGB('DDE5DF');
        $detailSheet->getStyle("A{$breakdownStart}:C{$breakdownStart}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '174737']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E7F0E7']],
        ]);
        $detailSheet->getColumnDimension('A')->setWidth(38);
        $detailSheet->getColumnDimension('B')->setWidth(22);
        $detailSheet->getColumnDimension('C')->setWidth(58);
        $detailSheet->getStyle('A:C')->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);

        $spreadsheet->setActiveSheetIndex(0);
        $path = $this->temporaryPath('tourism360-report-', '.xlsx');
        try {
            $writer = new Xlsx($spreadsheet);
            $writer->setIncludeCharts(true);
            $writer->save($path);
        } catch (Throwable $error) {
            @unlink($path);
            throw $error;
        } finally {
            $spreadsheet->disconnectWorksheets();
        }

        return response()->download($path, $context['filename'].'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'X-Content-Type-Options' => 'nosniff',
        ])->deleteFileAfterSend();
    }

    /** @param Report $report */
    private function spreadsheetChart(array $report): Chart
    {
        $seriesLabels = [];
        $seriesValues = [];
        foreach ($report['chart']['series'] as $index => $series) {
            $column = Coordinate::stringFromColumnIndex($index + 2);
            $seriesLabels[] = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, "'Tren 90 Hari'!\${$column}\$1", null, 1);
            $seriesValues[] = new DataSeriesValues(
                DataSeriesValues::DATASERIES_TYPE_NUMBER,
                "'Tren 90 Hari'!\${$column}\$2:\${$column}\$".(count($report['chart']['labels']) + 1),
                null,
                count($report['chart']['labels']),
            );
        }
        $categories = [new DataSeriesValues(
            DataSeriesValues::DATASERIES_TYPE_STRING,
            "'Tren 90 Hari'!\$A\$2:\$A\$".(count($report['chart']['labels']) + 1),
            null,
            count($report['chart']['labels']),
        )];
        $dataSeries = new DataSeries(
            DataSeries::TYPE_LINECHART,
            DataSeries::GROUPING_STANDARD,
            array_keys($seriesValues),
            $seriesLabels,
            $categories,
            $seriesValues,
            null,
            false,
            DataSeries::STYLE_LINEMARKER,
        );

        $chart = new Chart(
            'tourism360-performance',
            new Title(__($report['chart']['title'])),
            new Legend(Legend::POSITION_BOTTOM, null, false),
            new PlotArea(null, [$dataSeries]),
            true,
            DataSeries::EMPTY_AS_ZERO,
        );
        $chart->setTopLeftPosition('E2');
        $chart->setBottomRightPosition('N19');

        return $chart;
    }

    /**
     * @param  array<int, string>  $headers
     * @param  list<array<int, string|int|float>>  $rows
     */
    private function addWordTable(mixed $section, array $headers, array $rows): void
    {
        $table = $section->addTable(['borderSize' => 4, 'borderColor' => 'DDE5DF', 'cellMargin' => 90, 'width' => 10000, 'unit' => 'pct']);
        $table->addRow();
        foreach ($headers as $header) {
            $table->addCell(null, ['bgColor' => '174737', 'valign' => 'center'])->addText((string) $header, ['bold' => true, 'color' => 'FFFFFF', 'size' => 9]);
        }
        foreach ($rows as $row) {
            $table->addRow();
            foreach ($row as $value) {
                $table->addCell(null, ['valign' => 'center'])->addText((string) $value, ['size' => 9, 'color' => '29362E']);
            }
        }
    }

    private function metricValue(int|float|string $value): string
    {
        return is_numeric($value) ? number_format((float) $value, 0, ',', '.') : $value;
    }

    private function setString(Worksheet $sheet, string $coordinate, string $value): void
    {
        $sheet->setCellValueExplicit($coordinate, $value, DataType::TYPE_STRING);
    }

    private function temporaryPath(string $prefix, string $extension): string
    {
        $path = tempnam(sys_get_temp_dir(), Str::slug($prefix));
        abort_if($path === false, 500, 'Tidak dapat menyiapkan berkas laporan.');
        $target = $path.$extension;
        if (! rename($path, $target)) {
            @unlink($path);
            abort(500, 'Tidak dapat menyiapkan berkas laporan.');
        }

        return $target;
    }
}
