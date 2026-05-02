<?php

namespace App\Exports;

use App\Services\PriceCustom\CustomPriceService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Protection;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use App\Models\PriceBookModel;
use Illuminate\Support\Facades\Log;


class EditCusTomPriceProductExport implements FromArray, WithEvents, WithCustomStartCell
{
    protected $customPriceService;
    protected $productGroupID = null;
    protected $groupLevel = 0;

    protected static $dataKeyToSortPriceTable;

    public function __construct($productGroupID = null, $groupLevel = 0)
    {
        $this->customPriceService = new CustomPriceService();
        $this->productGroupID = $productGroupID;
        $this->groupLevel = $groupLevel;
    }

    public function array(): array
    {
        $result = [];
        $products = $this->customPriceService->getListProductPriceCustomToexport($this->productGroupID, $this->groupLevel);
        self::$dataKeyToSortPriceTable = PriceBookModel::where('status', 1)
            ->orderBy('no')
            ->get();

        $prevLv1 = null;
        $prevLv2 = null;
        $prevLv3 = null;

        // Lưu lại vị trí các dòng cấp độ để xử lý merge & style ở afterSheet
        $this->levelRows = [
            'lv1' => [],
            'lv2' => [],
            'lv3' => [],
        ];

        foreach ($products as $product) {
            // Thêm dòng cấp độ 1 nếu thay đổi
            if (($product['product_lv1_name'] ?? '') !== $prevLv1) {
                $result[] = [
                    'Lv1: ' . ($product['product_lv1_name'] ?? ''),
                ];
                $this->levelRows['lv1'][] = 4 + count($result) - 1; // lưu lại row index thực tế (bắt đầu từ A3)
                $prevLv1 = $product['product_lv1_name'] ?? '';
                $prevLv2 = null;
                $prevLv3 = null;
            }
            // Thêm dòng cấp độ 2 nếu thay đổi
            if (($product['product_lv2_name'] ?? '') !== $prevLv2) {
                $result[] = [
                    'Lv2: ' . ($product['product_lv2_name'] ?? ''),
                ];
                $this->levelRows['lv2'][] = 4 + count($result) - 1;
                $prevLv2 = $product['product_lv2_name'] ?? '';
                $prevLv3 = null;
            }
            // Thêm dòng cấp độ 3 nếu thay đổi
            if (($product['product_lv3_name'] ?? '') !== $prevLv3) {
                $result[] = [
                    'Lv3: ' . ($product['product_lv3_name'] ?? ''),
                ];
                $this->levelRows['lv3'][] = 4 + count($result) - 1;
                $prevLv3 = $product['product_lv3_name'] ?? '';
            }

            $row = [
                "\u{200B}" . $product['sku'], //thêm zero space đảm bảo không số
                $product['name'] ?? '',
                $product['unit'] ?? '',
                $product['kiot_capital_price'] ?? '',
                $product['kiot_update_price'] ?? '',
            ];

            $rowIndex = 4 + count($result);

            $columnGroups = [
                ['F', 'G', 'H'],
                ['I', 'J', 'K'],
                ['L', 'M', 'N'],
                ['O', 'P', 'Q'],
                ['R', 'S', 'T'],
                ['U', 'V', 'W'],
                ['X', 'Y', 'Z'],
            ];
            foreach ($product['activeEditCustomPrices'] as $idx => $customPrice) {
                if ($idx > 6) {
                    continue;
                }
                $cols = $columnGroups[$idx];
                $eCol = 'E' . $rowIndex;
                $dCol = 'D' . $rowIndex;
                $fCol = $cols[0] . $rowIndex;
                $gCol = $cols[1] . $rowIndex;

                $row[] = $customPrice['price_value'];
                $row[] = $customPrice['price_type'];

                $formula = "=IF(AND($eCol<>\"\",$eCol<>0),IF($gCol=1,CEILING(INT($eCol)+INT($eCol)*INT($fCol)/100,100),IF($gCol=0,CEILING(INT($eCol)+INT($fCol),100),\"\")),IF($dCol<>\"\",IF($gCol=1,CEILING(INT($dCol)+INT($dCol)*INT($fCol)/100,100),IF($gCol=0,CEILING(INT($dCol)+INT($fCol),100),\"\")),\"\"))";
                $row[] = $formula;
            }
            $result[] = $row;
        }

        $GLOBALS['custom_price_export_levelRows'] = $this->levelRows;

        return $result;
    }

    public function startCell(): string
    {
        return 'A4';
    }

    protected $levelRows = [
        'lv1' => [],
        'lv2' => [],
        'lv3' => [],
    ];
    public static function afterSheet(AfterSheet $event)
    {
        if (isset($GLOBALS['custom_price_export_levelRows'])) {
            $levelRows = $GLOBALS['custom_price_export_levelRows'];
            $highestColumn = $event->sheet->getDelegate()->getHighestColumn();
            $event->sheet->getDelegate()->freezePane('A3');
            foreach ($levelRows['lv1'] as $row) {
                $cellRange = "A{$row}:{$highestColumn}{$row}";
                $event->sheet->getDelegate()->mergeCells($cellRange);
                $event->sheet->getDelegate()->getStyle($cellRange)->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 14,
                        'color' => ['rgb' => '000000'],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'color' => ['rgb' => 'e39698'],
                    ],
                    'alignment' => [
                        'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT,
                        'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                    ],
                ]);
            }

            // Style cho các dòng cấp độ 2
            foreach ($levelRows['lv2'] as $row) {
                $cellRange = "A{$row}:{$highestColumn}{$row}";
                $event->sheet->getDelegate()->mergeCells($cellRange);
                $event->sheet->getDelegate()->getStyle($cellRange)->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 12,
                        'color' => ['rgb' => '000000'],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'color' => ['rgb' => 'fffe15'],
                    ],
                    'alignment' => [
                        'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT,
                        'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                    ],
                ]);
            }

            // Style cho các dòng cấp độ 3
            foreach ($levelRows['lv3'] as $row) {
                $cellRange = "A{$row}:{$highestColumn}{$row}";
                $event->sheet->getDelegate()->mergeCells($cellRange);
                $event->sheet->getDelegate()->getStyle($cellRange)->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 11,
                        'color' => ['rgb' => '000000'],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'color' => ['rgb' => '00af50'],
                    ],
                    'alignment' => [
                        'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT,
                        'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                    ],
                ]);
            }
        }
        $sheet = $event->sheet;
        $delegate = $sheet->getDelegate();
        $arrayColorForPriceTitleColum = ['#f7f434', '#ffffff', '#f7f434', '#ffffff', '#f7f434', '#ffffff', '#f7f434', '#ffffff'];
        $arrayTextColorForPriceTitleColum = ['#000000', '#000000', '#000000', '#000000', '#000000', '#000000', '#000000', '#000000'];
        $columnGroups = [
            ['C', 'D', 'E'],
            ['F', 'G', 'H'],
            ['I', 'J', 'K'],
            ['L', 'M', 'N'],
            ['O', 'P', 'Q'],
            ['R', 'S', 'T'],
            ['U', 'V', 'W'],
            ['X', 'Y', 'Z'],
        ];
        $columnsToFormat = [
            'A',
            'B',
            'C',
            'D',
            'E',
            'F',
            'H',
            'I',
            'K',
            'L',
            'N',
            'O',
            'Q',
            'R',
            'T',
            'U',
            'W',
            'X',
            'Z'
        ];

        $line1 = ["", "", "Tên Sổ", "", ""];
        $line2 = ["", "", "Mã Sổ", "", ""];
        $line3 = ["SKU", "Tên SP", "Đơn Vị", "Vốn Kiot", "Vốn Mới"];
        $lastColumn = 5;
        $numOfTitleName = count(self::$dataKeyToSortPriceTable);
        $titles = [""];
        $priceBookIDs = [""];
        foreach (self::$dataKeyToSortPriceTable as $priceBook) {
            $titles[] = mb_convert_case($priceBook->book_description, MB_CASE_TITLE, "UTF-8");
            $priceBookIDs[] = $priceBook->id_kiotviet_book;
        }

        for ($i = 1; $i <= $numOfTitleName; $i++) {
            $lastColumn += 3;
            $line1[] = "{$titles[$i]}";
            $line1[] = "";
            $line1[] = "";
            $line2[] = "{$priceBookIDs[$i]}";
            $line2[] = "";
            $line2[] = "";
            $line3[] = "GT";
            $line3[] = "CT";
            $line3[] = "DG";
        }

        $delegate->fromArray($line1, null, 'A1');
        $delegate->fromArray($line2, null, 'A2');
        $delegate->fromArray($line3, null, 'A3');

        foreach ($columnGroups as $i => $cols) {
            if ($i > $numOfTitleName) {
                continue;
            }
            $colStart = $cols[0];
            $colEnd = $cols[2];

            $bgColor = ltrim($arrayColorForPriceTitleColum[$i], '#');
            $textColor = ltrim($arrayTextColorForPriceTitleColum[$i], '#');

            $cellRange = "{$colStart}1:{$colEnd}1";
            $delegate->mergeCells($cellRange);
            $delegate->getStyle($cellRange)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $delegate->getStyle($cellRange)->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
            $delegate->getStyle($cellRange)->applyFromArray([
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'color' => ['rgb' => $bgColor],
                ],
                'font' => [
                    'color' => ['rgb' => $textColor],
                    'bold' => true,
                ],
            ]);
            $cellRange = "{$colStart}2:{$colEnd}2";
            $delegate->mergeCells($cellRange);
            $delegate->getStyle($cellRange)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $delegate->getStyle($cellRange)->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
            $delegate->getStyle($cellRange)->applyFromArray([
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'color' => ['rgb' => $bgColor],
                ],
                'font' => [
                    'color' => ['rgb' => $textColor],
                    'bold' => true,
                ],
            ]);


            $cellRangeRow2 = "{$colStart}2:{$colEnd}2";
            $delegate->getStyle($cellRangeRow2)->applyFromArray([
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'color' => ['rgb' => $bgColor],
                ],
                'font' => [
                    'color' => ['rgb' => $textColor],
                    'bold' => true,
                ],
            ]);
            $highestRow = $delegate->getHighestRow();
            $range = 'D3:' . $columnsToFormat[$lastColumn] . $highestRow;
            $cellRangeCols = "{$colStart}3:{$colEnd}$highestRow";
            $delegate->getStyle($cellRangeCols)->applyFromArray([
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'color' => ['rgb' => $bgColor],
                ],
                'font' => [
                    'color' => ['rgb' => $textColor],
                ],
            ]);
        }

        $delegate->getStyle('A3:' . $columnsToFormat[$lastColumn] . '3')->applyFromArray([
            'font' => ['bold' => true],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
        ]);

        $delegate->getProtection()->setSheet(true);

        $delegate->getStyle('A1:A1048576')->getProtection()->setLocked(Protection::PROTECTION_PROTECTED);
        $delegate->getStyle('C1:C1048576')->getProtection()->setLocked(Protection::PROTECTION_PROTECTED);

        $delegate->getStyle('B1:B3')->getProtection()->setLocked(Protection::PROTECTION_PROTECTED);

        $delegate->getColumnDimension('B')->setAutoSize(false);
        $delegate->getColumnDimension('B')->setWidth(30);
        $delegate->getStyle('B1:B1048576')->getAlignment()->setWrapText(true);


        $delegate->getStyle($range)->getProtection()->setLocked(Protection::PROTECTION_UNPROTECTED);

        $highestColumn = $delegate->getHighestColumn();
        $delegate->setAutoFilter("A3:{$highestColumn}3");

        $highestRow = $delegate->getHighestRow();
        $borderRange = "A1:{$highestColumn}{$highestRow}";
        $delegate->getStyle($borderRange)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'],
                ],
            ],
        ]);

        foreach ($columnsToFormat as $index => $col) {
            if ($index < 3) {
                continue;
            }
            $range = "{$col}3:{$col}{$highestRow}";
            $delegate->getStyle($range)->getNumberFormat()->setFormatCode('#,##0');
        }

        $customFormatCols = ['G', 'J', 'M', 'P', 'S', 'V', 'Y'];
        foreach ($customFormatCols as $col) {
            $range = "{$col}3:{$col}{$highestRow}";
            $delegate->getStyle($range)->getNumberFormat()->setFormatCode('[=1]"%";[=0]"vnd";General');
        }
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => [self::class, 'afterSheet'],

        ];
    }
}
