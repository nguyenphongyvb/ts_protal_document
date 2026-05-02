<?php

namespace App\Services\ProductContent;

use App\Models\ProductAttributeModel;
use App\Models\ProductImageModel;
use App\Models\ProductModel;
use App\Models\ProductUnitModel;

class generateContent
{
    public function fullNullGenerateContents()
    {
        $productAlls = ProductModel::whereNull('content')->where('update_kiotviet', '!=', 'outofdate')->pluck('id_kiotviet');
        dd($productAlls);
    }

    public function generate($id)
    {
        $product = ProductModel::where('update_kiotviet', '!=', 'outofdate')->where('id', $id)->first();
        $content = $this->fullFormContent($product);
        return $content;
    }
    function fullFormContent($product)
    {

        $contentStruct = $this->sortStructTag();
        $note = $this->editNote();
        $title = $this->lineRender($product->title, $contentStruct['title']);
        $notelineCaption = $this->lineRender($note['detailCaption'], $contentStruct['note']);
        $brand = $this->lineRender($product->brand, $contentStruct['brand']);
        $unit = $this->lineRender($product->id_kiotviet, $contentStruct['unit']);
        $attribute = $this->lineRender($product->id_kiotviet, $contentStruct['attribute']);
        $tax = $this->lineRender((isset($product->tax->name)) ? $product->tax->name : "+VAT", $contentStruct['tax']);
        $warranty = $this->lineRender($product->warranty, $contentStruct['warranty']);
        $image = $this->lineRender($product->id_kiotviet, $contentStruct['image']);
        $notelinefooter = $this->lineRender($note['footerAnother'], $contentStruct['note']);
        $notelinesale = $note['saleNote'];
        $lastLine = $title . $notelineCaption . "<ul>" . $brand . $tax . $warranty . $unit . $attribute . "</ul>" . $image . $notelinefooter . $notelinesale;
        return $lastLine;
    }
    function editNote()
    {
        $arrayAnotherNote = [
            'detailCaption' => "Thông tin chi tiết sản phẩm: ",
            'footerAnother' => "Thông tin khác về sản phẩm: ",
            'saleNote' => "<p style='color: #ba372a;'>Để mua hàng hóa quý khách có thể đặt trực tiếp ở giõ hàng trên website hoặc liên hệ chúng tôi theo thông tin dưới</p>"
        ];
        return $arrayAnotherNote;
    }
    function lineRender($text, $arrayConfig)
    {
        $arcfg = $arrayConfig;
        if ($arcfg['name'] === 'attribute') {
            $productAttributes = ProductAttributeModel::select('name', 'value')
                ->where('id_kiotviet_product', $text)
                ->get();
            $lineAttribute = "";
            foreach ($productAttributes as $productAttribute) {
                $stringAttribute = $productAttribute->name . ": " . $productAttribute->value;
                $productChilds = ProductModel::where('id_master_product', $text)->where('update_kiotviet', '!=', 'outofdate')->whereNull('id_master_unit')->pluck('id_kiotviet');
                foreach ($productChilds as $productChild) {
                    $productAttributes = ProductAttributeModel::select('name', 'value')
                        ->where('id_kiotviet_product', $productChild)
                        ->get();
                    if ($productAttributes->isNotEmpty()) {
                        foreach ($productAttributes as $attribute) {
                            $stringAttribute .= ", " . $attribute->value;
                        }
                    }
                }
                $lineAttribute .= "<" . $arcfg['typeElement'] . " style='" . $arcfg['style'] . "'>" . $stringAttribute . "</" . $arcfg['typeElement'] . ">";
            }
            return $arcfg['prefix'] . $lineAttribute;
        } elseif ($arcfg['name'] === 'unit') {
            $lineUnits = "";
            $productUnits = ProductUnitModel::where('id_kiotviet_product', $text)->pluck('unit');

            foreach ($productUnits as $unit) {
                $lineUnits .= "<" . $arcfg['typeElement'] . " style='" . $arcfg['style'] . "'>"
                    . $arcfg['prefix'] . $unit
                    . "</" . $arcfg['typeElement'] . ">";
            }

            return $lineUnits;
        } else
        if ($arcfg['typeElement'] === 'img') {
            $lineImgs = "";
            $alt = ProductModel::where('id_kiotviet', $text)->first()->title;
            $productImgs = ProductImageModel::where('id_kiotviet_product', $text)->pluck('image');
            foreach ($productImgs as $img) {
                $lineImg = "<" . $arcfg['typeElement'] . " style ='" . $arcfg['style'] . "'" . "src='" . $img . "'" . "alt ='" . $alt . "'" . ">";
                $lineImgs .= $lineImg . "<br>";
            }
            $divCenter = "<div style ='text-align:center;'>" . $lineImgs . "</div>";
            $imgPrefix = "<h3 style = 'color: #0804f9;'>" . $arcfg['prefix'] . "</h3>";
            return $imgPrefix . $divCenter;
        } else {
            if ($arcfg['name'] === 'warranty') {
                $textHtml = $this->warrantyText($text);
            } else {
                $textHtml = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            }

            $lineContent = "<" . $arcfg['typeElement'] . " style ='" . $arcfg['style'] . "'" . ">" . $arcfg['prefix'] . $textHtml . "</" . $arcfg['typeElement'] . ">";
            return $lineContent;
        }
    }
    function sortStructTag()
    {
        $getFullContentForTag = $this->structFormtag();
        uasort($getFullContentForTag, function ($a, $b) {
            return $a['no'] <=> $b['no'];
        });
        return $getFullContentForTag;
    }
    function structFormtag()
    {
        $data = [
            'title' => ['name' => 'title', 'style' => 'color: #ba372a; font-weight: bold; text-align: center; font-size: 24px;', 'no' => 0, 'typeElement' => 'h2', 'prefix' => ''],
            'brand' => ['name' => 'brand', 'style' => '', 'no' => 1, 'typeElement' => 'li', 'prefix' => 'Thương Hiệu: '],
            'note' => ['name' => 'note', 'style' => 'color: #0804f9;', 'no' => 2, 'typeElement' => 'h3', 'prefix' => ''],
            'unit' => ['name' => 'unit', 'style' => '', 'no' => 3, 'typeElement' => 'li', 'prefix' => 'Đơn Vị: '],
            'attribute' => ['name' => 'attribute', 'style' => '', 'no' => 4, 'typeElement' => 'li', 'prefix' => ''],
            'image' => ['name' => 'image', 'style' => 'text-align:center; width:50%; height:50%;', 'no' => 5, 'typeElement' => 'img', 'prefix' => 'Hình ảnh sản phẩm: '],
            'tax' => ['name' => 'tax', 'style' => '', 'no' => 6, 'typeElement' => 'li', 'prefix' => 'Thuế: '],
            'warranty' => ['name' => 'warranty', 'style' => '', 'no' => 7, 'typeElement' => 'li', 'prefix' => 'Bảo Hành: '],
        ];
        return $data;
    }
    function warrantyText($warrantyCode)
    {
        if (empty($warrantyCode) || $warrantyCode === 'null' || !isset($warrantyCode) || $warrantyCode === 'DMYE') {
            return 'Liên Hệ';
        }
        $result = [];
        if (preg_match('/D(\d+)/', $warrantyCode, $matches)) {
            $result[] = $matches[1] . ' ngày';
        }
        if (preg_match('/M(\d+)/', $warrantyCode, $matches)) {
            $result[] = $matches[1] . ' tháng';
        }
        if (preg_match('/(\d+)E/', $warrantyCode, $matches)) {
            $result[] = $matches[1] . ' năm';
        }
        return implode(' ', $result);
    }
}
