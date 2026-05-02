<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProductModel extends Model
{
    protected $table = "products";
    public $timestamps = true;

    function prices()
    {
        return $this->hasMany(ProductPriceModel::class, "id_kiotviet_product", "id_kiotviet")
            ->select("*")
            ->where("status", 1)
            ->where("update_kiotviet", "!=", "outofdate");
    }
    function unit()
    {
        return $this->hasOne(ProductUnitModel::class, "id_kiotviet_product", "id_kiotviet")
            ->select("*")
            ->where("update_kiotviet", "!=", "outofdate");
    }
    function attributes()
    {
        return $this->hasMany(ProductAttributeModel::class, "id_kiotviet_product", "id_kiotviet")
            ->select("*")
            ->where("update_kiotviet", "!=", "outofdate");
    }
    function activeInvetories()
    {
        return $this->hasMany(ProductInventoryModel::class, "id_kiotviet_product", "id_kiotviet")
            ->select("*")
            ->where("status", 1)
            ->where("update_kiotviet", "!=", "outofdate");
    }
    function invetories()
    {
        return $this->hasMany(ProductInventoryModel::class, "id_kiotviet_product", "id_kiotviet")
            ->select("*")
            ->where("update_kiotviet", "!=", "outofdate");
    }
    function images()
    {
        return $this->hasMany(ProductImageModel::class, "id_kiotviet_product", "id_kiotviet")
            ->select("*")
            ->where("update_kiotviet", "!=", "outofdate");
    }
    function ratings()
    {
        return $this->hasMany(RatingProductModel::class, 'product_id', 'id');
    }
    function comments()
    {
        return $this->hasMany(CommentModel::class, 'item_id', 'id')
            ->where('type', 'product');
    }

    function productLv1()
    {
        return $this->belongsTo(ProductLv1Model::class, 'id_kiotviet_lv1', 'id_kiotviet');
    }
    function productLv2()
    {
        return $this->belongsTo(ProductLv2Model::class, 'id_kiotviet_lv2', 'id_kiotviet');
    }
    function productLv3()
    {
        return $this->belongsTo(ProductLv3Model::class, 'id_kiotviet_lv3', 'id_kiotviet');
    }
    function dependentProducts()
    {
        return $this->hasMany(ProductModel::class, 'id_master_product', 'id_kiotviet')
            ->where('status', 1)
            ->where("allow_sale", 1)
            ->where("update_kiotviet", "!=", "outofdate")
            ->whereHas(
                "productLv1",
                function ($query) {
                    $query->where('status', 1);
                    $query->where('update_kiotviet', '!=', "outofdate");
                }
            )
            ->whereHas(
                "productLv2",
                function ($query) {
                    $query->where('status', 1);
                    $query->where('update_kiotviet', '!=', "outofdate");
                }
            )
            ->whereHas(
                "productLv3",
                function ($query) {
                    $query->where('status', 1);
                    $query->where('update_kiotviet', '!=', "outofdate");
                }
            )
            ->with([
                "unit" => function ($query) {
                    $query->select('id_kiotviet_product', 'unit');
                },
                "activeInvetories" => function ($query) {
                    $query->select('id_kiotviet_product', 'branch_name', 'on_hand');
                },
                "attributes" => function ($query) {
                    $query->select('id_kiotviet_product', 'name', 'value');
                },
                "images" => function ($query) {
                    $query->select('id_kiotviet_product', 'image', 'thumb');
                },
            ]);
    }

    function dependentAttributeProducts()
    {
        return $this->hasMany(ProductModel::class, 'id_master_product', 'id_kiotviet')
            ->where('status', 1)
            ->where("allow_sale", 1)
            ->where("update_kiotviet", "!=", "outofdate")
            ->whereNull('id_master_unit')
            ->whereHas(
                "productLv1",
                function ($query) {
                    $query->where('status', 1);
                    $query->where('update_kiotviet', '!=', "outofdate");
                }
            )
            ->whereHas(
                "productLv2",
                function ($query) {
                    $query->where('status', 1);
                    $query->where('update_kiotviet', '!=', "outofdate");
                }
            )
            ->whereHas(
                "productLv3",
                function ($query) {
                    $query->where('status', 1);
                    $query->where('update_kiotviet', '!=', "outofdate");
                }
            )
            ->with([
                "unit" => function ($query) {
                    $query->select('id_kiotviet_product', 'unit');
                },
                "activeInvetories" => function ($query) {
                    $query->select('id_kiotviet_product', 'branch_name', 'on_hand');
                },
                "attributes" => function ($query) {
                    $query->select('id_kiotviet_product', 'name', 'value');
                },
                "images" => function ($query) {
                    $query->select('id_kiotviet_product', 'image', 'thumb');
                },
            ]);
    }
    /**
     * get details of product by ID
     */
    static function getFullDetailsProductById($id)
    {

        $product = self::select("*")
            ->where('id', $id)
            ->where('status', 1)
            ->first();

        if (!$product) {
            return $product;
        }

        $product->prices = ProductPriceModel::select("*")
            ->where('id_kiotviet_product', $product->id_kiotviet)
            ->where("status", 1)
            ->where("update_kiotviet", "!=", "outofdate")
            ->get()
            ->keyBy('id_kiotviet_book');
        $product->targetedPrice = self::getTargetedPrice($product->prices);

        $product->inventories = ProductInventoryModel::select("*")
            ->where('id_kiotviet_product', $product->id_kiotviet)
            ->where("status", 1)
            ->where("update_kiotviet", "!=", "outofdate")
            ->get()
            ->keyBy('branch_id');
        $product->attribute = ProductAttributeModel::select("*")
            ->where('id_kiotviet_product', $product->id_kiotviet)
            ->where("update_kiotviet", "!=", "outofdate")
            ->first();
        $product->units = ProductUnitModel::select("*")
            ->where('id_kiotviet_product', $product->id_kiotviet)
            ->where("update_kiotviet", "!=", "outofdate")
            ->get()
            ->keyBy('type');

        if ($product->id_master_product && $product->attribute && $product->id_master_unit) {
            $productKiotID = $product->id_master_product;
        } else {
            $productKiotID = $product->id_kiotviet;
        }

        $product->images = ProductImageModel::select("*")
            ->where('id_kiotviet_product', $productKiotID)
            ->where("update_kiotviet", "!=", "outofdate")
            ->get();


        return $product;
    }

    /**
     * get custom info for an specific product
     */
    private static function getTargetedPrice($prices)
    {
        $targetedPriceCode = 1000000;
        if (Auth::user()) {
            if (Auth::user()->unlock(103))
                $targetedPriceCode = 3002;
        }
        if (isset($prices[$targetedPriceCode]))
            $targetedPrice = $prices[$targetedPriceCode]->price;
        else
            $targetedPrice =  null;

        return $targetedPrice;
    }
    public function tax()
    {
        return $this->belongsTo(TaxProductsModel::class, 'tax_product_code', 'tax_code');
    }

    public function editCustomPrices()
    {
        return $this->hasMany(ProductPriceEditModel::class, 'id_kiotviet_product', 'id_kiotviet');
    }
    public function activeEditCustomPrices()
    {
        return $this->hasMany(ProductPriceEditModel::class, 'id_kiotviet_product', 'id_kiotviet')
            ->whereHas('priceBook', function ($query) {
                $query->where('status', 1);
            })
            ->orderBy(
                PriceBookModel::select('no')
                    ->whereColumn('price_books.id_kiotviet_book', 'custom_price.id_kiotviet_book'),
                'asc'
            );
    }
}
