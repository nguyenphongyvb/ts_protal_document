<?php


namespace App\Exports\Sheets;

use App\Contracts\Repositories\ProductLv1RepoContract;
use App\Repositories\ProductLv1Repo;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithDrawings;

use Illuminate\Support\Facades\Log;

use App\Exports\Sheets\CommonQuote;
class CategoryQuote extends CommonQuote implements FromArray, WithStyles, WithDrawings
{
    private int $categoryId;
    private ProductLv1RepoContract $productLv1Repo;

    /**
    * @return \Illuminate\Support\Collection
    */
    function __construct($categoryId, $type = 'retailer'){
        $this->categoryId = $categoryId;
        $this->productLv1Repo = new ProductLv1Repo();

        parent::__construct($type);
    }

    public function array(): array
    {
        $fullProducts = $this->productLv1Repo->getQuoteHierarchyProductsForRetailerFullProducts(4,$this->categoryId);
        return $this->setDataTable($fullProducts);
    }

}
