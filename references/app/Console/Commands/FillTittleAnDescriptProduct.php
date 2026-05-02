<?php

namespace App\Console\Commands;

use App\Contracts\KiotViet\KiotVietDescriptionServiceConstract;
use App\Contracts\Product\ProductDetailServiceContract;
use App\Models\ProductModel;
use App\Services\KiotViet\KiotVietDescriptionService;
use App\Services\Product\ProductDetailService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use stdClass;

class FillTittleAnDescriptProduct extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:FillTitleAndDescriptionProducts';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Tự động điền vào các trường meta_title và meta_description và no- số thứ tự bị thiếu vào 1:10 sáng hằng ngày';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    private ProductDetailServiceContract $ProductDetailService;
    private KiotVietDescriptionServiceConstract $KiotVietDescriptionService;

    private $typeOfProductToInsertWhereNulls = [
        'meta_title',
        'description',
        'meta_description',
        'no'
    ];
    private $prefix = [
        'brand' => 'Thương hiệu: ',
        'unit' => 'Đơn vị: ',
        'warranty' => 'BH: liên hệ',
        'tax_product' => 'Thuế: ',
        'branch_name' => 'Tồn: '
    ];
    public function __construct()
    {
        parent::__construct();
        $this->ProductDetailService = new ProductDetailService();
        $this->KiotVietDescriptionService = new KiotVietDescriptionService();
        $this->typeOfProductToInsertWhereNulls;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        foreach ($this->typeOfProductToInsertWhereNulls as $typeOfProductToInsertWhereNull) {
            $type = $typeOfProductToInsertWhereNull;
            if ($type == 'description') {
                Log::channel('product_description')->info('Updating ' . $type);
                $this->updateDescription($type);
                Log::channel('product_description')->info('Updating ' . $type);
            }
            if ($type == 'meta_description') {
                Log::channel('product_description')->info('Updating ' . $type);
                $this->updateDescription($type);
                Log::channel('product_description')->info('Updating ' . $type);
            }
            if ($type == 'meta_title') {
                Log::channel('product_description')->info('Updating tiltle SEO');
                $this->insertTitleSeo($type);
                Log::channel('product_description')->info('Updating tiltle SEO done');
            }
            if ($type == 'no') {
                Log::channel('product_description')->info('Updating numerical');
                $this->updateNumberRical($type);
                Log::channel('product_description')->info('Updating numerical done');
            }
        }
    }
    private function setTitle($productNulltitle)
    {
        return $productNulltitle->title;
    }
    private function setNewDescription($productNullDescription, $countWrongProduct, $type)
    {
        $countWrongProduct = 0;
        $isStopsale = false;
        try {
            if (isset($productNullDescription)) {
                $getBunchOfProductData = $this->ProductDetailService->getBunchOfProductData($productNullDescription);
                $attributeSuperKeys = $getBunchOfProductData["attributeSuperKeys"];
                $attributeString = "";
                foreach ($attributeSuperKeys as $attributeSuperKey) {
                    $attributeValue = "";
                    foreach ($attributeSuperKey["values"] as $attributeSuperKeyValues) {
                        $attributeValue = $attributeValue . ", " . $attributeSuperKeyValues;
                    }
                    if ($type == 'description') {
                        $attributeString = $attributeString . " " . $attributeSuperKey["name"] . $attributeValue . ", ";
                    } elseif ($type == 'meta_description') {
                        $attributeString = $attributeString . " " . $attributeValue . ", ";
                    }
                }
                $prefix = [];
                if ($type == "description") {
                    $prefix = $this->prefix;
                } elseif ($type == "meta_description") {
                    $prefix = [
                        'brand' => '',
                        'unit' => '',
                        'warranty' => 'BH',
                        'tax_product' => '',
                        'branch_name' => ''
                    ];
                }
                $productData = $getBunchOfProductData["productData"][0];
                $title = $productNullDescription->title;
                $brand = $prefix['brand'] . $productNullDescription->brand;
                $price = "Giá: " . number_format($productData["price"], 0, ',', '.') . " VNĐ";
                $unit = $prefix['unit'] .  $productData["unit"];
                $warranty = $prefix['warranty'];
                $tax_product = $prefix['tax_product'] . "+ VAT";
                if (!isset($productData["activeInvetories"]["0"])) {
                    $onHandReal = "";
                    $onHandDescript = " Ngừng kinh doanh";
                    $branch_name = "Kho Hóc Môn:";
                    $isStopsale = true;
                } else {
                    $onHandDescript = "Liên hệ ";
                    $onHandReal = $productData["activeInvetories"]["0"]["on_hand"];
                    if ($onHandReal > 0) {
                        $onHandDescript = $onHandReal . " " . $productData["unit"] . " ";
                    }
                    if ($type == 'meta_description') {
                        $onHandDescript = '';
                    }
                    $branch_name = $prefix['branch_name'] . $productData["activeInvetories"]["0"]["branch_name"] . " ";
                }
                $infoDescription = new stdClass();
                $commaAttribute = ",";
                if ($type == 'meta_description') {
                    $commaAttribute = "";
                }
                $description = $title." " . $commaAttribute . $attributeString . $brand . ", " . $branch_name . $onHandDescript . ", " . $tax_product . ", " . $warranty . ", " .  $unit . ", " . $price;
                $infoDescription->isStopSale = $isStopsale;
                $infoDescription->description = $description;
                return $infoDescription;
            }
            return $productNullDescription->title;
        } catch (\Throwable $th) {
            $countWrongProduct++;
        }
    }
    private function updateDescription($type)
    {
        $productNullDescriptions = $this->returnNullModelofType($type);
        $countDescription = 0;
        $countWrongProductDescription = 0;
        $countStopSaleProductDescription = 0;
        foreach ($productNullDescriptions as $productNullDescription) {
            $productInfoupdate = $this->setNewDescription($productNullDescription, $countWrongProductDescription, $type);
            if (!isset($productInfoupdate->description)) {
                Log::channel('product_description')->info("1 wrong des null type:" . $type);
                continue;
            } else {
                $productNullDescription->$type = $productInfoupdate->description;
            }
            $productNullDescription->save();
            if ($type == 'description') {
                $this->updateDescriptionKiotViet($productNullDescription->id_kiotviet, $productInfoupdate->description);
            }
            if ($productInfoupdate->isStopSale) {
                $countStopSaleProductDescription++;
            }
            $countDescription++;
        }
        Log::channel('product_description')->info("Đã tự động thêm " . $countDescription . $type . " của danh sách sản phẩm");
        Log::channel('product_description')->info("Đã tự động thêm " . $countStopSaleProductDescription . $type . " của danh sách sản phẩm ngừng kinh doanh");
        Log::channel('product_description')->info("Số lượng sp lỗi " . $type . " " . $countWrongProductDescription);
    }
    private function updateNumberRical($type)
    {
        $productNullNos = $this->returnNullModelofType($type);
        $countNo = 0;
        foreach ($productNullNos as $productNullNo) {
            $productNullNo->no = 0;
            $productNullNo->save();
            $countNo++;
        }
        Log::channel('product_description')->info("Đã tự động thêm " . $countNo . " số thứ tự của danh sách sản phẩm");
    }
    private function insertTitleSeo($type)
    {
        $productNullMetaTitles = $this->returnNullModelofType($type);
        $countMetatitle = 0;
        foreach ($productNullMetaTitles as $productNullMetaTitle) {
            $productNullMetaTitle->meta_title = $this->setTitle($productNullMetaTitle);
            $productNullMetaTitle->save();
            $countMetatitle++;
        }
    }
    private function returnNullModelofType($type)
    {
        $products = ProductModel::whereNull($type)->get();
        return $products;
    }
    private function updateDescriptionKiotViet($idkiotViet, $description)
    {
        $this->KiotVietDescriptionService->pushProductDescriptionInfo($idkiotViet, $description);
    }
}
