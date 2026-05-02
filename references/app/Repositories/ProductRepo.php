<?php

namespace App\Repositories;

use App\Repositories\BaseRepo;
use App\Contracts\Repositories\ProductRepoContract;

use App\Repositories\Traits\RatingStarList;

class ProductRepo extends BaseRepo implements ProductRepoContract
{
    use RatingStarList;

    public function getModel()
    {
        return \App\Models\ProductModel::class;
    }

    public function getNumberActivedMasterProduct($level = null, $categoryID = null)
    {
        $countProduct =  $this->model
            ->whereNull("id_master_product")
            ->where("status", 1)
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
            );

        if ($categoryID !== null && $level !== null) {
            $countProduct = $countProduct->where('id_kiotviet_lv' . $level, $categoryID);
        }

        return  $countProduct->count();
    }

    public function getPageProduct($page, $numberItems, $idKiotvietGroup = [])
    {
        $skip = ($page - 1) * $numberItems;

        $products = $this->model->select("*")->orderBy('no', 'desc');;
        $products =  $products
            ->with('dependentAttributeProducts')
            ->with([
                "unit" => function ($query) {
                    $query->select('id_kiotviet_product', 'unit');
                },
                "activeInvetories" => function ($query) {
                    $query->select('id_kiotviet_product', 'branch_name', 'on_hand');
                },
            ])
            ->whereNull("id_master_product")
            ->where("status", 1)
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
            );
        if ($idKiotvietGroup) {
            $products =  $products->where($idKiotvietGroup['col'], $idKiotvietGroup['value']);
        }
        $products =  $products
            ->withCount('ratings as totalRating')
            ->withAvg('ratings as averagePoint', 'point')
            ->withSum('activeInvetories as total_on_hand', 'on_hand');
        $products = $products->orderBy('total_on_hand', 'desc');

        $products =  $products->skip($skip)
            ->limit($numberItems);

        $products = $products->get();
        return $products;
    }

    public function getActivedMasterProduct($value, $fieldName = 'id', $isWholesaler = false)
    {
        $idKiotvietBook = 1000000;
        if ($isWholesaler) {
            $idKiotvietBook = 3002;
        }

        $product =
            $this->model
            ->select("*")
            ->whereNull("id_master_product")
            ->where($fieldName, $value)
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
                "ratings.user" => function ($query) {
                    $query->select('id', 'email', 'image', 'first_name', 'last_name', 'social_img');
                },
                "prices" => function ($query) use ($idKiotvietBook) {
                    $query->where('id_kiotviet_book', $idKiotvietBook);
                },
                "unit",
                "activeInvetories",
                "attributes",
                "images",
                "comments" => function ($query) {
                    $query->where("type", 'product')
                        ->where("parent_id", null)
                        ->orderBy("created_at", "desc")
                        ->with('children')
                        ->with(['product', 'user']);
                },
                "dependentProducts"
            ])
            ->withCount([
                'ratings as totalRating',
                'ratings as oneRating' => function ($query) {
                    $query->where('point', 1);
                },
                'ratings as twoRating' => function ($query) {
                    $query->where('point', 2);
                },
                'ratings as threeRating' => function ($query) {
                    $query->where('point', 3);
                },
                'ratings as fourRating' => function ($query) {
                    $query->where('point', 4);
                },
                'ratings as fiveRating' => function ($query) {
                    $query->where('point', 5);
                },
            ])
            ->withAvg('ratings as averagePoint', 'point')
            ->first();

        if ($product) {
            $product->starItemList = $this->getRatingStarList($product->averagePoint);
            $product->separateStarList = $this->getSeparateStarList($product);
        }

        return $product;
    }


    public function getGoogleActivedMasterProducts($targetedDatetime, $round, $numberItems, $isWholesaler = false)
    {
        $skipItems = ($round - 1) * $numberItems;
        $idKiotvietBook = 1000000;
        if ($isWholesaler) {
            $idKiotvietBook = 3002;
        }

        $products =
            $this->model
            ->select("*")
            ->whereNull("id_master_product")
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
            );

        if ($targetedDatetime) {
            $products = $products->where("updated_at", ">=", $targetedDatetime);
        }

        $products = $products
            ->with([
                "ratings.user" => function ($query) {
                    $query->select('id', 'email', 'image', 'first_name', 'last_name', 'social_img');
                },
                "prices" => function ($query) use ($idKiotvietBook) {
                    $query->where('id_kiotviet_book', $idKiotvietBook);
                },
                "unit",
                "activeInvetories",
                "attributes",
                "images"
            ])

            ->withCount([
                'ratings as totalRating',
                'ratings as oneRating' => function ($query) {
                    $query->where('point', 1);
                },
                'ratings as twoRating' => function ($query) {
                    $query->where('point', 2);
                },
                'ratings as threeRating' => function ($query) {
                    $query->where('point', 3);
                },
                'ratings as fourRating' => function ($query) {
                    $query->where('point', 4);
                },
                'ratings as fiveRating' => function ($query) {
                    $query->where('point', 5);
                },
            ])
            ->withAvg('ratings as averagePoint', 'point')
            ->skip($skipItems)
            ->limit($numberItems)
            ->get();

        if ($products) {
            foreach ($products as &$product) {
                $product->starItemList = $this->getRatingStarList($product->averagePoint);
                $product->separateStarList = $this->getSeparateStarList($product);
            }
        }
        return $products;
    }

    public function getSendoActivedMasterProductIds($targetedDatetime, $round, $numberItems)
    {
        $skipItems = ($round - 1) * $numberItems;

        $products =
            $this->model
            ->select("id")
            ->whereNull("id_master_product")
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
            );

        if ($targetedDatetime) {
            $products = $products->where("updated_at", ">=", $targetedDatetime);
        }

        $products = $products
            ->skip($skipItems)
            ->limit($numberItems)
            ->get();
        return $products;
    }

    public function getSearchPageProduct($productsIds)
    {
        $products = $this->model->select("*");
        $products =  $products
            ->whereIn('id', $productsIds)
            ->withCount('ratings as totalRating')
            ->withAvg('ratings as averagePoint', 'point')
            ->withSum('activeInvetories as total_on_hand', 'on_hand')->get();
        return $products;
    }

    public function getNumberActivedMasterProductForCheckSeacrch($selectFields)
    {
        return $this->model
            ->select($selectFields)
            ->whereNull("id_master_product")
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
            ->get();
    }

    public function getBunchOfProduct($slug, $isWholesaler = false)
    {
        $idKiotvietBook = 1000000;
        if ($isWholesaler) {
            $idKiotvietBook = 3002;
        }

        $product =
            $this->model
            ->select("*")
            ->whereNull("id_master_product")
            ->where('slug', $slug)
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
                "ratings.user" => function ($query) {
                    $query->select('id', 'email', 'image', 'first_name', 'last_name', 'social_img');
                },
                "prices" => function ($query) use ($idKiotvietBook) {
                    $query->select('id_kiotviet_product', 'price');
                    $query->where('id_kiotviet_book', $idKiotvietBook);
                },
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
                "comments" => function ($query) {
                    $query->where("type", 'product')
                        ->where("parent_id", null)
                        ->orderBy("created_at", "desc")
                        ->with('children')
                        ->with(['product', 'user']);
                },
                "dependentProducts" => function ($query) use ($idKiotvietBook) {
                    $query->with([
                        "prices" => function ($query) use ($idKiotvietBook) {
                            $query->select('id_kiotviet_product', 'price');
                            $query->where('id_kiotviet_book', $idKiotvietBook);
                        },
                    ]);
                }
            ])
            ->withCount([
                'ratings as totalRating',
                'ratings as oneRating' => function ($query) {
                    $query->where('point', 1);
                },
                'ratings as twoRating' => function ($query) {
                    $query->where('point', 2);
                },
                'ratings as threeRating' => function ($query) {
                    $query->where('point', 3);
                },
                'ratings as fourRating' => function ($query) {
                    $query->where('point', 4);
                },
                'ratings as fiveRating' => function ($query) {
                    $query->where('point', 5);
                },
            ])
            ->withAvg('ratings as averagePoint', 'point')
            ->first();

        if ($product) {
            $product->starItemList = $this->getRatingStarList($product->averagePoint);
            $product->separateStarList = $this->getSeparateStarList($product);
        }

        return $product;
    }

    public function getBunchOfAnyProduct($slug, $isWholesaler = false)
    {
        $idKiotvietBook = 1000000;
        if ($isWholesaler) {
            $idKiotvietBook = 3002;
        }

        $product =
            $this->model
            ->select("*")
            ->whereNull("id_master_product")
            ->where('slug', $slug)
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
                "ratings.user" => function ($query) {
                    $query->select('id', 'email', 'image', 'first_name', 'last_name', 'social_img');
                },
                "prices" => function ($query) use ($idKiotvietBook) {
                    $query->select('id_kiotviet_product', 'price');
                    $query->where('id_kiotviet_book', $idKiotvietBook);
                },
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
                "comments" => function ($query) {
                    $query->where("type", 'product')
                        ->where("parent_id", null)
                        ->orderBy("created_at", "desc")
                        ->with('children')
                        ->with(['product', 'user']);
                },
                "dependentProducts" => function ($query) use ($idKiotvietBook) {
                    $query->with([
                        "prices" => function ($query) use ($idKiotvietBook) {
                            $query->select('id_kiotviet_product', 'price');
                            $query->where('id_kiotviet_book', $idKiotvietBook);
                        },
                    ]);
                }
            ])
            ->withCount([
                'ratings as totalRating',
                'ratings as oneRating' => function ($query) {
                    $query->where('point', 1);
                },
                'ratings as twoRating' => function ($query) {
                    $query->where('point', 2);
                },
                'ratings as threeRating' => function ($query) {
                    $query->where('point', 3);
                },
                'ratings as fourRating' => function ($query) {
                    $query->where('point', 4);
                },
                'ratings as fiveRating' => function ($query) {
                    $query->where('point', 5);
                },
            ])
            ->withAvg('ratings as averagePoint', 'point')
            ->first();

        if ($product) {
            $product->starItemList = $this->getRatingStarList($product->averagePoint);
            $product->separateStarList = $this->getSeparateStarList($product);
        }

        return $product;
    }

    public function getBunchOfProductWithExchange($id, $idKiotvietBook = 1000000)
    {
        $product =
            $this->model
            ->select("*")
            ->whereNull("id_master_product")
            ->where('id', $id)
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
                "prices" => function ($query) use ($idKiotvietBook) {
                    $query->select('id_kiotviet_product', 'price');
                    $query->where('id_kiotviet_book', $idKiotvietBook);
                },
                "unit" => function ($query) {
                    $query->select('id_kiotviet_product', 'unit', 'weight');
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
                "dependentProducts" => function ($query) use ($idKiotvietBook) {
                    $query->with([
                        "prices" => function ($query) use ($idKiotvietBook) {
                            $query->select('id_kiotviet_product', 'price');
                            $query->where('id_kiotviet_book', $idKiotvietBook);
                        },
                        "unit" => function ($query) {
                            $query->select('id_kiotviet_product', 'unit', 'weight');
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
            ])
            ->first();

        return $product;
    }

    public function getActiveMainUnitProducts()
    {
        return
            $this->model
            ->select("*")
            ->whereNull("id_master_unit")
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
            ->get();
    }

    public function getMasterProductSlug($slug)
    {
        $product =
            $this->model
            ->select("slug", "id_master_product")
            ->where('slug', $slug)
            ->where('status', 1)
            ->where("allow_sale", 1)
            ->where("update_kiotviet", "!=", "outofdate")->first();
        if ($product && $product->id_master_product) {
            $product =
                $this->model
                ->select("*")
                ->where('id_kiotviet', $product->id_master_product)
                ->where('status', 1)
                ->where("allow_sale", 1)
                ->where("update_kiotviet", "!=", "outofdate")->first();
        }

        $slug = null;
        if ($product) {
            $slug = $product->slug;
        }
        return $slug;
    }
}
