<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Events\AfterSheet;

class DocumentsExport implements FromArray, WithHeadings, WithEvents, WithStyles, WithTitle
{
    protected $reportData;
    protected $title;
    protected $settings;
    protected $generatedDate;

    public function __construct(array $reportData, string $title, $settings)
    {
        $this->reportData = $reportData;
        $this->title = $title;
        $this->settings = $settings;
        $this->generatedDate = date('d/m/Y H:i');
    }

    /**
     * Return the data rows.
     */
    public function array(): array
    {
        $result = [];
        $counter = 1;
        foreach ($this->reportData as $row) {
            $result[] = array_merge(['#' => $counter++], $row);
        }
        return $result;
    }

    /**
     * Define the header row.
     */
    public function headings(): array
    {
        return [
            '#',
            'Numéro du dossier',
            'Sujet',
            'Boîte',
            'Localisation',
            'Description',
            'Mots-clés',
            'Perdu',
            'Actif',
            'Versions',
            'Catégorie',
            'Année',
            'Créé le',
        ];
    }

    /**
     * Register events to insert custom rows at the top.
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $sheet->insertNewRowBefore(1, 11);

                $sheet->setCellValue('M1', 'Généré le : ' . $this->generatedDate);
                $sheet->getStyle('M1')->applyFromArray([
                    'font' => ['italic' => true, 'size' => 10],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_RIGHT,
                    ],
                ]);

                $sheet->mergeCells('A3:E3');
                $sheet->setCellValue('A3', $this->settings->company_name ?? 'Entreprise');
                $sheet->getStyle('A3')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 12],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_LEFT,
                    ],
                ]);

                $sheet->mergeCells('A4:E4');
                $sheet->setCellValue('A4', $this->settings->address ?? '');
                $sheet->getStyle('A4')->applyFromArray([
                    'font' => ['size' => 10],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_LEFT,
                    ],
                ]);

                $sheet->mergeCells('A5:E5');
                $sheet->setCellValue('A5', $this->settings->phone_number ?? '');
                $sheet->getStyle('A5')->applyFromArray([
                    'font' => ['size' => 10],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_LEFT,
                    ],
                ]);

                $sheet->mergeCells('A6:E6');
                $sheet->setCellValue('A6', $this->settings->email ?? '');
                $sheet->getStyle('A6')->applyFromArray([
                    'font' => ['size' => 10],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_LEFT,
                    ],
                ]);

                $sheet->mergeCells('A7:E7');
                $sheet->setCellValue('A7', $this->settings->website ?? '');
                $sheet->getStyle('A7')->applyFromArray([
                    'font' => ['size' => 10],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_LEFT,
                    ],
                ]);

                $manager = 'Responsable : ' . ($this->settings->manager ?? '');
                $sheet->mergeCells('A8:E8');
                $sheet->setCellValue('A8', $manager);
                $sheet->getStyle('A8')->applyFromArray([
                    'font' => ['size' => 10],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_LEFT,
                    ],
                ]);

                $sheet->getRowDimension('9')->setRowHeight(10);

                $sheet->mergeCells('A10:K10');
                $sheet->setCellValue('A10', $this->title);
                $sheet->getStyle('A10')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 16],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                    ],
                ]);

                $sheet->getRowDimension('11')->setRowHeight(10);

                $sheet->getStyle('A12:M12')->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'F2F2F2'],
                    ],
                    'font' => ['bold' => true],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => '000000'],
                        ],
                    ],
                ]);

                $sheet->getColumnDimension('A')->setWidth(5);
                $sheet->getColumnDimension('B')->setWidth(20);
                $sheet->getColumnDimension('C')->setWidth(35);
                $sheet->getColumnDimension('D')->setWidth(15);
                $sheet->getColumnDimension('E')->setWidth(20);
                $sheet->getColumnDimension('F')->setWidth(40);
                $sheet->getColumnDimension('G')->setWidth(35);
                $sheet->getColumnDimension('H')->setWidth(10);
                $sheet->getColumnDimension('I')->setWidth(10);
                $sheet->getColumnDimension('J')->setWidth(10);
                $sheet->getColumnDimension('K')->setWidth(20);
                $sheet->getColumnDimension('L')->setWidth(10);
                $sheet->getColumnDimension('M')->setWidth(15);

                $sheet->getDefaultRowDimension()->setRowHeight(25);

                $highestRow = $sheet->getHighestRow();
                $sheet->getStyle("A13:M{$highestRow}")
                    ->getAlignment()
                    ->setWrapText(true)
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER);

                $sheet->getStyle("A12:M{$highestRow}")
                    ->getBorders()
                    ->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN);
            },
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [];
    }

    public function title(): string
    {
        return substr($this->title, 0, 31);
    }
}
