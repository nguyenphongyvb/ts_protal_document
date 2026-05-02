<?php

namespace App\Console\Commands;

use App\Contracts\Repositories\ProductRepoContract;
use App\Models\ProductImageModel;
use App\Models\ProductModel;
use App\Repositories\ProductRepo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class GenerateSitemap extends Command
{
    protected $signature = 'generate:sitemap_product_images';
    protected $description = 'Generate sitemap_product_images.xml file';
    private ProductRepoContract $productRepo;
    public function __construct()
    {
        parent::__construct();
        $this->productRepo = new ProductRepo();
    }
    public function handle()
    {
        $xmlContent = '<?xml version="1.0" encoding="UTF-8"?>';
        $xmlContent .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" 
        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">';
        $products = $this->productRepo->getPageProduct(1, 10000, $idKiotvietGroup = []);

        foreach ($products as $product) {
            $xmlContent .= '<url>';
            $xmlContent .= '<loc>' . url('/san-pham/' . $product->slug) . '</loc>';
            $xmlContent .= '<lastmod>' . $product->updated_at->toDateString() . '</lastmod>';

            $images = ProductImageModel::where('id_kiotviet_product', $product->id_kiotviet)->get();
            $index = 1;
            foreach ($images as $image) {
                $xmlContent .= '<image:image>';
                $xmlContent .= '<image:loc>' . $image->image . '</image:loc>';
                $xmlContent .= '<image:title>' . htmlspecialchars($product->title, ENT_XML1, 'UTF-8').' '.$index . '</image:title>';
                $xmlContent .= '<image:caption>' .'hình ảnh '. htmlspecialchars($product->title, ENT_XML1, 'UTF-8').' số '.$index . '</image:caption>';
                $xmlContent .= '</image:image>';
                $index ++;
            }

            $xmlContent .= '<changefreq>daily</changefreq>';
            $xmlContent .= '<priority>0.9</priority>';
            $xmlContent .= '</url>';
        }

        $xmlContent .= '</urlset>';
        file_put_contents(public_path('sitemap_product_images.xml'), $xmlContent);
        $this->info('Sitemap has been generated.');
        return 0;
    }
}
