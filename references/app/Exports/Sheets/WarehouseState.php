<?php


namespace App\Exports\Sheets;

use App\Contracts\Repositories\ProductRepoContract;
use App\Models\ProductImageModel;
use App\Repositories\ProductRepo;

use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

use Illuminate\Support\Facades\Log;

class WarehouseState extends DefaultValueBinder implements FromArray, WithHeadings, WithStyles, WithCustomValueBinder
{
    private int $numRow;
    private array $markRows;
    private ProductRepoContract $productRepo;

    /**
     * @return \Illuminate\Support\Collection
     */
    function __construct()
    {
        $this->productRepo = new ProductRepo();
        $this->numRow = 0;
        $this->markRows = [];
    }

    public function array(): array
    {
        $activeMainUnitProducts = $this->productRepo->getActiveMainUnitProducts();
        return $this->setDataTable($activeMainUnitProducts);
    }

    private function setDataTable(&$activeMainUnitProducts)
    {
        $sheet = [];

        if (count($activeMainUnitProducts)) {
            foreach ($activeMainUnitProducts as $product) {
                $this->numRow++;
                $onHand = null;
                if (count($product->activeInvetories)) {
                    $onHand = 0;
                    foreach ($product->activeInvetories as $invetory) {
                        $onHand += $invetory->on_hand;
                    }
                }

                $title = $product->title;
                if (count($product->attributes)) {
                    $title .= " ( ";

                    foreach ($product->attributes as $attribute) {
                        $title .= ($attribute->value . " - ");
                    }
                    $title = substr($title, 0, strlen($title) - 3);
                    $title .= " ) ";
                }

                $sheet[] = [
                    $product->productLv1->title,
                    $product->productLv2->title,
                    $product->productLv3->title,
                    $product->code_kiotviet,
                    $product->bar_code,

                    $title,
                    ($product->unit) ? ($product->unit->unit) : null,
                    $product->brand,
                    ($product->unit) ? ($product->unit->weight) : null,
                    $onHand,

                    $product->description,
                    $product->meta_title,
                    $product->meta_description,
                    $product->meta_keywords,
                    ($product->status) ? "Hiện" : "Ẩn",
                    ($product->id_master_product) ? "Master" : null,
                    $this->getFirstImg($product->id_kiotviet),
                    $this->getFirstLineOfContent($product->content)

                ];
            }
        }
        return $sheet;
    }

    public function headings(): array
    {
        return [
            'Danh Mục 1',
            'Danh Mục 2',
            'Danh Mục 3',
            'Mã Kiotviet',
            'Mã Kho',

            'Tên Sản Phẩm',
            'Đơn Vị',
            'Thương Hiệu',
            'Trọng Lượng',
            'Tồn Kho',

            'Mô Tả',
            'Tiêu Đề SEO',
            'Mô Tả SEO',
            'Từ Khóa SEO',
            'Trạng Thái',
            'Master',
            'Hình ảnh',
            'Nội dung'
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $styleArray = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color' => ['argb' => '#000000'],
                ],
            ],
        ];
        $sheet->getStyle('A1:R' . ($this->numRow + 1))->applyFromArray($styleArray);
        $sheet->getStyle('A1:R1')->getFont()->setBold(true);
        // Set width for multiple cells
        $sheet->getColumnDimension('A')->setWidth(25);
        $sheet->getColumnDimension('B')->setWidth(25);
        $sheet->getColumnDimension('C')->setWidth(25);
        $sheet->getColumnDimension('D')->setWidth(12);
        $sheet->getColumnDimension('E')->setWidth(15);
        $sheet->getColumnDimension('F')->setWidth(41);
        $sheet->getColumnDimension('G')->setWidth(12);
        $sheet->getColumnDimension('H')->setWidth(15);
        $sheet->getColumnDimension('I')->setWidth(12);
        $sheet->getColumnDimension('J')->setWidth(12);
        $sheet->getColumnDimension('K')->setWidth(81);
        $sheet->getColumnDimension('L')->setWidth(41);
        $sheet->getColumnDimension('M')->setWidth(81);
        $sheet->getColumnDimension('N')->setWidth(81);
        $sheet->getColumnDimension('O')->setWidth(7);
        $sheet->getColumnDimension('P')->setWidth(7);
        $sheet->getColumnDimension('Q')->setWidth(41);
        $sheet->getColumnDimension('R')->setWidth(41);


        $sheet->getStyle('A')->getAlignment()->setWrapText(true);
        $sheet->getStyle('B')->getAlignment()->setWrapText(true);
        $sheet->getStyle('C')->getAlignment()->setWrapText(true);
        $sheet->getStyle('D')->getAlignment()->setWrapText(true);
        $sheet->getStyle('E')->getAlignment()->setWrapText(true);
        $sheet->getStyle('F')->getAlignment()->setWrapText(true);
        $sheet->getStyle('G')->getAlignment()->setWrapText(true)
            ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('H')->getAlignment()->setWrapText(true);
        $sheet->getStyle('I')->getAlignment()->setWrapText(true)
            ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('J')->getAlignment()->setWrapText(true)
            ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('K')->getAlignment()->setWrapText(true);
        $sheet->getStyle('L')->getAlignment()->setWrapText(true);
        $sheet->getStyle('M')->getAlignment()->setWrapText(true);
        $sheet->getStyle('N')->getAlignment()->setWrapText(true);
        $sheet->getStyle('O')->getAlignment()->setWrapText(true);
        $sheet->getStyle('P')->getAlignment()->setWrapText(true);
        $sheet->getStyle('Q')->getAlignment()->setWrapText(true);
        $sheet->getStyle('R')->getAlignment()->setWrapText(true);
    }

    public function bindValue(Cell $cell, $value)
    {
        $numericalColumns = ['I', 'J']; // columns with numerical values
        $headRows = [1]; // columns with numerical values
        if (in_array($cell->getRow(), $headRows) || $value == '' || $value == null) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        if (!in_array($cell->getColumn(), $numericalColumns) || $value == '' || $value == null) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        if (in_array($cell->getColumn(), $numericalColumns)) {
            $cell->setValueExplicit((float) $value, DataType::TYPE_NUMERIC);

            return true;
        }

        // else return default behavior
        return parent::bindValue($cell, $value);
    }
    function getFirstLineOfContent($content)
    {
        $firstText = null;
        if (preg_match('/<[^>]+>(.*?)<\/[^>]+>/', $content, $matches)) {
            $firstText = $matches[1];
        }
        $result = $content ? $firstText : null;
        return $result;
    }
    function getFirstImg($productKiotId)
    {
        $productImg = ProductImageModel::where('id_kiotviet_product', $productKiotId)->first();
        return $productImg ? $productImg->image : null;
    }
}
