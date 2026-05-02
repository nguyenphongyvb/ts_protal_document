<?php


namespace App\Exports\Sheets;

use App\Contracts\Repositories\ProductLv1RepoContract;
use App\Repositories\ProductLv1Repo;

use Maatwebsite\Excel\Concerns\FromArray;

use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

use Maatwebsite\Excel\Concerns\WithDrawings;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

use Illuminate\Support\Facades\Log;


class CommonQuote implements FromArray, WithStyles, WithDrawings
{
    /**
    * @return \Illuminate\Support\Collection
    */
    private int $numRow;
    private string $type;
    private int $priceColumn;
    private string $typeName;
    private array $markRows;
    private ProductLv1RepoContract $productLv1Repo;

    function __construct($type = 'retailer'){
        $this->numRow = 0;

        $this->type = $type;
        switch($this->type) {
            case 'retailer':
                $this->priceColumn = 1000000;
                $this->typeName = "LẺ";
                break;
            case 'wholesaler':
                $this->priceColumn = 3002;
                $this->typeName = "SỶ";
                break;
            case 'salervip':
                $this->priceColumn = 3009;
                $this->typeName = "SỶ VIP";
                break;
            case 'provideservice':
                $this->priceColumn = 3103;
                $this->typeName = "DỊCH VỤ";
                break;
            case 'ecommerce':
                $this->priceColumn = 7401;
                $this->typeName = "THƯƠNG MẠI ĐIỆN TỬ";
                break;
            case 'export':
                $this->priceColumn = 8381;
                $this->typeName = "XUẤT DÙNG";
                break;
            default:
                $this->priceColumn = 1000000;
                $this->typeName = "LẺ";
        }
        $this->productLv1Repo = new ProductLv1Repo();
    }

    protected function setDataTable(&$fullProducts){
        $sheet = [];
        $this->numRow++;
        $sheet[] = [""];
        //LV1
        foreach($fullProducts as $productLv1){
            $this->numRow++;
            $sheet[] = [mb_strtoupper('Bảng Giá '.$this->typeName." ". $productLv1->title)];
            $this->markRows['productLv1'][] = $this->numRow;

            //LV2
            if(isset($productLv1->childrenQuoteInfo)){
                foreach($productLv1->childrenQuoteInfo as $productLv2Key => $productLv2){

                    $this->numRow++;
                    $sheet[] = ['NO'.($productLv2Key + 1), mb_convert_case($productLv2->title, MB_CASE_TITLE)];
                    $this->markRows['productLv2'][] = $this->numRow;

                    //LV3
                    if(isset($productLv2->childrenQuoteInfo)){
                        foreach($productLv2->childrenQuoteInfo as $productLv3){

                            $this->numRow++;
                            $sheet[] = [mb_convert_case($productLv3->title, MB_CASE_TITLE)];
                            $this->markRows['productLv3'][] = $this->numRow;

                            $this->numRow++;
                            $sheet[] = ['STT','TÊN HÀNG HÓA','ĐƠN VỊ','GIÁ '.$this->typeName,'GHI CHÚ'];
                            $this->markRows['headLv3'][] = $this->numRow;

                            //detail
                            if(isset($productLv3->childrenQuoteInfoForRetailerFullProduct)){
                                foreach($productLv3->childrenQuoteInfoForRetailerFullProduct as $productKey => $product){
                                    $this->numRow++;

                                    $no = str_pad(($productKey + 1), 2, '0', STR_PAD_LEFT);
                                    $title = $product->title;
                                    if(count($product->attributes)){
                                        $title .= " ( ";

                                        foreach($product->attributes as $attribute){
                                            $title .= ($attribute->value." - ");
                                        }
                                        $title = substr($title, 0, strlen($title) - 3);
                                        $title .= " ) ";
                                    }

                                    if(isset($product->unit->unit)){
                                        $unit = $product->unit->unit;
                                    }

                                    $price = 0; // Initialize price
                                    foreach($product->prices as $priceInfo){
                                        if($priceInfo->id_kiotviet_book == $this->priceColumn){
                                            $price = $priceInfo->price;
                                            break; // Exit loop once price is found
                                        }
                                    }

                                    $sheet[] = [$no,$title,$unit,$price];
                                    $this->markRows['productDetail'][] = $this->numRow;

                                }
                            }
                        }
                    }
                }
            }
        }

        return $sheet;

    }

    public function array(): array
    {
        $fullProducts = $this->productLv1Repo->getQuoteHierarchyProductsForRetailerFullProducts(4);
        return $this->setDataTable($fullProducts);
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
        $sheet->getStyle('A1:E'.($this->numRow))->applyFromArray($styleArray);

        //column
		$sheet->getStyle('A2:A'.($this->numRow))->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
		$sheet->getStyle('C2:C'.($this->numRow))->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
		$sheet->getStyle('D2:D'.($this->numRow))->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);

        //image header
        $sheet->mergeCells('A1:E1');
        $sheet->getRowDimension(1)->setRowHeight(93.75);

        // Set width for multiple cells
        $sheet->getColumnDimension('A')->setWidth(7);
        $sheet->getColumnDimension('B')->setWidth(41);
        $sheet->getColumnDimension('C')->setWidth(12);
        $sheet->getColumnDimension('D')->setWidth(12);
        $sheet->getColumnDimension('E')->setWidth(15);

        $sheet->getStyle('B')->getAlignment()->setWrapText(true);
        $sheet->getStyle('C')->getAlignment()->setWrapText(true);
        $sheet->getStyle('E')->getAlignment()->setWrapText(true);
        $sheet->getStyle('C')->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle('D')->getNumberFormat()->setFormatCode('#,##0');

        //LV1 Rows
        foreach($this->markRows['productLv1'] as $rowLv1){
            $sheet->mergeCells('A'.$rowLv1.':E'.$rowLv1);

            $sheet->getStyle('A'.$rowLv1.':E'.$rowLv1)->getFont()->setBold(true)->setName('Times New Roman')->setSize(22)->getColor()->setRGB('FF0000');
            $sheet->getStyle('A'.$rowLv1.':E'.$rowLv1)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
            $sheet->getRowDimension($rowLv1)->setRowHeight(40);

        }

        //LV2 Rows
        foreach($this->markRows['productLv2'] as $rowLv2){
            $sheet->mergeCells('B'.$rowLv2.':E'.$rowLv2);

            $sheet->getStyle('A'.$rowLv2.':E'.$rowLv2)->getFont()->setBold(true)->setName('Times New Roman')->setSize(12.5)->getColor()->setRGB('000000');
            $sheet->getStyle('A'.$rowLv2.':E'.$rowLv2)->getFill()->SetFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->GetStartColor()->setRGB('DA9694');
        }

        //LV3 Rows
        if(isset($this->markRows['productLv3'])){
            foreach($this->markRows['productLv3'] as $rowLv3){
                $sheet->mergeCells('A'.$rowLv3.':E'.$rowLv3);

                $sheet->getStyle('A'.$rowLv3.':E'.$rowLv3)->getFont()->setBold(true)->setName('Times New Roman')->setSize(12.5)->getColor()->setRGB('000000');
                $sheet->getStyle('A'.$rowLv3.':E'.$rowLv3)->getFill()->SetFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->GetStartColor()->setRGB('FFFF00');
                $sheet->getStyle('A'.$rowLv3.':E'.$rowLv3)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT)->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
            }
        }

        if(isset($this->markRows['headLv3'])){
            foreach($this->markRows['headLv3'] as $rowHeadLv3){
                $sheet->getStyle('A'.$rowHeadLv3.':E'.$rowHeadLv3)->getFont()->setBold(true)->setName('Times New Roman')->setSize(12)->getColor()->setRGB('000000');
                $sheet->getStyle('A'.$rowHeadLv3.':E'.$rowHeadLv3)->getFill()->SetFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->GetStartColor()->setRGB('00B050');
            }
        }
    }

    public function drawings()
    {

        $drawing = new Drawing();
        $drawing->setName('Logo');
        $drawing->setDescription('Banner Báo Giá');
        $drawing->setPath(public_path('/assets/images/bao-gia-tuyet-son.jpg'));
        $drawing->setWidth(609);
        $drawing->setCoordinates('A1');
        $this->numRow++;

        return $drawing;
    }
}
