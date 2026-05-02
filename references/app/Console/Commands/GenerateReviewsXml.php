<?php

namespace App\Console\Commands;

use App\Contracts\Repositories\ProductRepoContract;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use App\Models\ProductModel;
use App\Repositories\ProductRepo;
use stdClass;

class GenerateReviewsXml extends Command
{
    // Tên và mô tả của command
    protected $signature = 'generate:ratings-xml';
    protected $description = 'Generate an XML file containing all product ratings';
    private ProductRepoContract $productRepo;

    public function __construct()
    {
        parent::__construct();
        $this->productRepo = new ProductRepo();
    }

    public function handle()
    {
        // Truy vấn dữ liệu
        $products = $this->productRepo->getPageProduct(1, 10000, $idKiotvietGroup = []);
        $productsIdSlugs  = [];
        foreach($products as $product){
            $productsIdSlug = new stdClass();
            $productsIdSlug -> id = $product->id;
            $productsIdSlug -> slug = $product->slug;
            array_push($productsIdSlugs, $productsIdSlug);
        }
        $arrayReviews = [];
        foreach($productsIdSlugs as $productsIdSlug){
            $productRatingSlugLink = new stdClass();
            $productReview = ProductModel::where('id',$productsIdSlug->id)->whereHas('ratings', function ($query) {
                $query->whereNotNull('message');
            })->with(['ratings' => function ($query) {
                $query->whereNotNull('message')->with('user');
            }])->first();
            if(!isset($productReview)){
                continue;
            }
            $productRatingSlugLink-> name = $productReview->title;
            $productRatingSlugLink-> link = $productReview->slug;
            $productRatingSlugLink-> ratings = $productReview->ratings;
            array_push($arrayReviews, $productRatingSlugLink);
        }
        $xml = new \DOMDocument('1.0', 'UTF-8');
        $xml->formatOutput = true;

        $feed = $xml->createElement('feed');
        $feed->setAttribute('xmlns:vc', 'http://www.w3.org/2007/XMLSchema-versioning');
        $feed->setAttribute('xmlns:xsi', 'http://www.w3.org/2001/XMLSchema-instance');
        $feed->setAttribute('xsi:noNamespaceSchemaLocation', 'http://www.google.com/shopping/reviews/schema/product/2.3/product_reviews.xsd');
        $xml->appendChild($feed);

        $version = $xml->createElement('version', '2.3');
        $feed->appendChild($version);

        // Publisher
        $publisher = $xml->createElement('publisher');
        $publisherName = $xml->createElement('name', 'Văn phòng phẩm Tuyết Sơn');
        $publisherFavicon = $xml->createElement('favicon', 'http://www.tuyetson.vn/favicon.ico');
        $publisher->appendChild($publisherName);
        $publisher->appendChild($publisherFavicon);
        $feed->appendChild($publisher);

        // Reviews
        $reviewsElement = $xml->createElement('reviews');
        $feed->appendChild($reviewsElement);
        foreach ($arrayReviews as $Review) {
            foreach ($Review->ratings as $rating) {
                $reviewElement = $xml->createElement('review');

                $reviewId = $xml->createElement('review_id', $rating->id);
                $reviewElement->appendChild($reviewId);

                $reviewerElement = $xml->createElement('reviewer');
                $first_name = "";
                $last_name ="";
                if(isset($rating->user->first_name)){
                    $first_name = $rating->user->first_name;
                }
                if(isset($rating->user->last_name)){
                    $last_name = $rating->user->last_name;
                }
                $username = $first_name . ' ' . $last_name;
                $reviewerName = $xml->createElement('name', $username);
                if ($rating->is_anonymous) {
                    $reviewerName->setAttribute('is_anonymous', 'true');
                }

                $reviewElement->appendChild($reviewerElement);

                $reviewTimestamp = $xml->createElement('review_timestamp', $rating->created_at->toIso8601String());
                $reviewElement->appendChild($reviewTimestamp);

                $content = $xml->createElement('content', $rating->message);
                $reviewElement->appendChild($content);
             
                $reviewUrl = $xml->createElement('review_url', 'https://tuyetson.vn/san-pham/' . $Review->link);
                $reviewUrl->setAttribute('type', 'singleton');
                $reviewElement->appendChild($reviewUrl);



                $ratingsElement = $xml->createElement('ratings');
                $overallElement = $xml->createElement('overall', $rating->point);
                $overallElement->setAttribute('min', '1');
                $overallElement->setAttribute('max', '5');
                $ratingsElement->appendChild($overallElement);
                $reviewElement->appendChild($ratingsElement);

                $productsElement = $xml->createElement('products');
                $productElement = $xml->createElement('product');

                $productIdsElement = $xml->createElement('product_ids');


                $productElement->appendChild($productIdsElement);
                $productNameElement = $xml->createElement('product_name', $Review->name);
                $productElement->appendChild($productNameElement);
                $productUrlElement = $xml->createElement('product_url', 'https://tuyetson.vn/san-pham/' . $Review->link);
                $productElement->appendChild($productUrlElement);

                $productsElement->appendChild($productElement);
                $reviewElement->appendChild($productsElement);
                $isSpamElement = $xml->createElement('is_spam', 'false');
                $reviewElement->appendChild($isSpamElement);
                $reviewsElement->appendChild($reviewElement);
            }
        }

        // Lưu tệp XML
        $filePath = public_path('ratings.xml');
        file_put_contents($filePath, $xml->saveXML());

        $this->info('XML file generated successfully.');
    }
}
