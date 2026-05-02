<?php

namespace App\Plugins;

use Illuminate\Support\Carbon;
use stdClass;

class DataStructGoogle
{
    public static function product(&$product)
    {
        $currentDate = Carbon::now()->format('Y-m-d');
        $dataStruct = [];
        $dataStruct["@context"] = "https://schema.org/";
        $dataStruct["@type"] = "Product";
        $dataStruct["name"] = $product->title;
        $dataStruct["sku"] = $product->bar_code;
        $dataStruct["brand"]["@type"] = "Brand";
        $dataStruct["brand"]["name"] = $product->brand;
        if ($product->images) {
            $dataStruct["image"] = [];
            foreach ($product->images as $image) {
                $dataStruct["image"][] = str_replace('/upload/kiotviet', '/upload/kiotviet/origin', $image->image);
            }
        }
        $dataStruct["description"] = $product->meta_description;
        if ($product->totalRating) {
            $dataStruct["aggregateRating"]["@type"] = "AggregateRating";
            $dataStruct["aggregateRating"]["ratingValue"] = $product->averagePoint;
            $dataStruct["aggregateRating"]["reviewCount"] = $product->totalRating;
        }
        $dataStruct["offers"]["@type"] = "Offer";
        $dataStruct["offers"]["url"] = route("front.product.detail", ["slug" => $product->slug]);
        $dataStruct["offers"]["priceCurrency"] = "VND";

        if (isset($product->prices[0]->price)) {
            $dataStruct["offers"]["price"] = $product->prices[0]->price;
        }

        $onHand = 0;
        foreach ($product->activeInvetories as $invetory) {
            $onHand += $invetory->on_hand;
        }
        $dataStruct["offers"]["availability"] = "https://schema.org/BackOrder";
        if ($onHand > 0) {
            $dataStruct["offers"]["availability"] = "https://schema.org/InStock";
        }

        $dataStruct["offers"]["itemCondition"] = "https://schema.org/NewCondition";
        if ($product->attributes) {
            foreach ($product->attributes as $attribute) {
                if (
                    $attribute->name === "TÌNH TRẠNG"
                    && ($attribute->value === "CŨ" || $attribute->value === "Đã sử dụng")
                ) {
                    $dataStruct["offers"]["itemCondition"] = "https://schema.org/UsedCondition";
                    break;
                }
            }
        }
        $dataStruct["offers"]["priceValidUntil"] = $currentDate;
        $dataStruct["offers"]["hasMerchantReturnPolicy"] = [
            "@type" => "MerchantReturnPolicy",
            "url" => "https://tuyetson.vn/chinh-sach/qui-dinh-bao-hanh-doi-tra-san-pham",
            "merchantReturnDays" => "30",
            "returnPolicyCategory" => "https://schema.org/MerchantReturnFiniteReturnWindow",
            "applicableCountry" => "VN",
            "returnMethod" => "https://schema.org/ReturnByMail",
            "returnFees" => "https://schema.org/FreeReturn",
        ];
        $dataStruct["offers"]["shippingDetails"] = [
            [
                "@type" => "OfferShippingDetails",
                "shippingRate" => [
                    "@type" => "MonetaryAmount",
                    "value" =>  0.0,
                    "currency" => "VND"
                ],
                "shippingDestination" => [
                    "@type" => "DefinedRegion",
                    "addressCountry" => "VN",
                    "addressRegion" => "HCM"
                ],
                "deliveryTime" => [
                    "@type" => "ShippingDeliveryTime",
                    "transitTime" => [
                        "@type" => "QuantitativeValue",
                        "minValue" => 1.0,
                        "maxValue" => 10.0,
                        "unitCode" => "d"
                    ],
                    "handlingTime" => [
                        "@type" => "QuantitativeValue",
                        "minValue" => 1.0,
                        "maxValue" => 10.0,
                        "unitCode" => "d"
                    ],
                ],
                "eligibleTransactionVolume" => [
                    "@type" => "PriceSpecification",
                    "priceCurrency" => "VND",
                    "minPrice" => 300000.0
                ],
                "applicableCountry" => "VN"
            ],
            [
                "@type" => "OfferShippingDetails",
                "shippingRate" => [
                    "@type" => "MonetaryAmount",
                    "value" => 0.0,
                    "currency" => "VND"
                ],
                "shippingDestination" => [
                    "@type" => "DefinedRegion",
                    "addressCountry" => "VN",
                    "addressRegion" => "HCM"
                ],
                "deliveryTime" => [
                    "@type" => "ShippingDeliveryTime",
                    "transitTime" => [
                        "@type" => "QuantitativeValue",
                        "minValue" => 1.0,
                        "maxValue" => 10.0,
                        "unitCode" => "d"
                    ],
                    "handlingTime" => [
                        "@type" => "QuantitativeValue",
                        "minValue" => 1.0,
                        "maxValue" => 10.0,
                        "unitCode" => "d"
                    ],
                ],
                "eligibleTransactionVolume" => [
                    "@type" => "PriceSpecification",
                    "priceCurrency" => "VND",
                    "minPrice" => 500000.0
                ],
                "applicableCountry" => "VN"
            ],
            [
                "@type" => "OfferShippingDetails",
                "shippingRate" => [
                    "@type" => "MonetaryAmount",
                    "value" =>  0.0,
                    "currency" => "VND"
                ],
                "shippingDestination" => [
                    "@type" => "DefinedRegion",
                    "addressCountry" => "VN",
                    "addressRegion" => "HCM"
                ],
                "deliveryTime" => [
                    "@type" => "ShippingDeliveryTime",
                    "transitTime" => [
                        "@type" => "QuantitativeValue",
                        "minValue" => 1.0,
                        "maxValue" => 10.0,
                        "unitCode" => "d"
                    ],
                    "handlingTime" => [
                        "@type" => "QuantitativeValue",
                        "minValue" => 1.0,
                        "maxValue" => 10.0,
                        "unitCode" => "d"
                    ],
                ],
                "eligibleTransactionVolume" => [
                    "@type" => "PriceSpecification",
                    "priceCurrency" => "VND",
                    "minPrice" => 1000000.0
                ],
                "applicableCountry" => "VN"
            ],
            [
                "@type" => "OfferShippingDetails",
                "shippingRate" => [
                    "@type" => "MonetaryAmount",
                    "value" =>  0.0,
                    "currency" => "VND"
                ],
                "shippingDestination" => [
                    "@type" => "DefinedRegion",
                    "addressCountry" => "VN",
                    "addressRegion" => "HCM"
                ],
                "deliveryTime" => [
                    "@type" => "ShippingDeliveryTime",
                    "transitTime" => [
                        "@type" => "QuantitativeValue",
                        "minValue" => 1.0,
                        "maxValue" => 10.0,
                        "unitCode" => "d"
                    ],
                    "handlingTime" => [
                        "@type" => "QuantitativeValue",
                        "minValue" => 1.0,
                        "maxValue" => 10.0,
                        "unitCode" => "d"
                    ],
                ],
                "eligibleTransactionVolume" => [
                    "@type" => "PriceSpecification",
                    "priceCurrency" => "VND",
                    "minPrice" => 1500000,
                    0
                ],
                "description" => "tính phí vận chuyển trong thanh toán",
                "applicableCountry" => "VN"
            ]
        ];
        return json_encode($dataStruct);
    }

    public static function searchBox()
    {
        $dataStruct = [];
        $dataStruct["@context"] = "https://schema.org";
        $dataStruct["@type"] = "WebSite";
        $dataStruct["url"] = route('front.home');

        $dataStruct["potentialAction"] = [];
        $dataStruct["potentialAction"]["@type"] = "SearchAction";
        $dataStruct["potentialAction"]["target"] = [];
        $dataStruct["potentialAction"]["target"]["@type"] = "EntryPoint";
        $dataStruct["potentialAction"]["target"]["urlTemplate"] = route('front.search.product', [
            "field" => "san-pham"
        ]) . "?keyword={search_term_string}";
        $dataStruct["potentialAction"]["query-input"] = "required name=search_term_string";

        return json_encode($dataStruct);
    }

    public static function organization($contact)
    {
        $dataStruct = [];
        $dataStruct["@context"] = "https://schema.org";
        $dataStruct["@type"] = "Organization";
        $dataStruct["url"] = route('front.home');
        $dataStruct["logo"] = env("APP_URL") . "/upload/images/contact/thumb/" . $contact->logo;

        return json_encode($dataStruct);
    }
    public static function localBusiness($contact)
    {

        $dataStruct = [];
        $dataStruct["@context"] = "https://schema.org";
        $dataStruct["@type"] = "LocalBusiness";
        $dataStruct["name"] = $contact->name;
        $dataStruct["image"] = [env("APP_URL") . "/upload/images/contact/thumb/" . $contact->logo];
        $dataStruct["@id"] = route('front.home');
        $dataStruct["url"] = route('front.home');
        $dataStruct["telephone"] = $contact->sale_phone;
        $dataStruct["contactPoint"] = self::contactPoint($contact);
        $dataStruct["priceRange"] = "₫900 - ₫60.000.000";
        $address = new \stdClass();
        $address->{'@type'} = 'PostalAddress';
        $address->streetAddress = '148 Huỳnh Thị Na, Đông Thạnh, Hóc Môn';
        $address->addressLocality = 'Hóc Môn';
        $address->addressRegion = 'Thành phố Hồ Chí Minh';
        $address->postalCode = '700000';
        $address->addressCountry = 'VN';
        $dataStruct['address'] = $address;
        $dataStruct["geo"] = (new self())->geo();
        $dataStruct["openingHoursSpecification"] = [
            (object)[
                "@type" => "OpeningHoursSpecification",
                "dayOfWeek" => [
                    "Monday",
                    "Tuesday",
                    "Wednesday",
                    "Thursday",
                    "Friday",
                    "Saturday",
                ],
                "opens" => "08:00",
                "closes" => "19:00"
            ]
        ];
        $dataStruct["sameAs"] = [$contact->fanpage];
        $dataStruct["description"] = $contact->slogan;
        return json_encode($dataStruct);
    }
    public function geo()
    {
        $geo = new \stdClass();
        $geo->{'@type'} = 'GeoCoordinates';
        $geo->latitude = 10.890631408300372;
        $geo->longitude = 106.6265292653528;
        return $geo;
    }
    private static function contactPoint($contact)
    {
        $contactPoints = [];
        $phones = [
            ['number' => $contact->sale_phone ?? '', 'type' => 'sales'],
            ['number' => $contact->sale_phone1 ?? '', 'type' => 'sales'],
            ['number' => $contact->sale_phone2 ?? '', 'type' => 'sales'],
            ['number' => $contact->sale_phone3 ?? '', 'type' => 'sales'],
            ['number' => $contact->support_phone ?? '', 'type' => 'technical support'],
            ['number' => $contact->service_phone ?? '', 'type' => 'customer service'],
        ];

        foreach ($phones as $phone) {
            if (!empty($phone['number'])) {
                $contactPoint = new \stdClass();
                $contactPoint->{'@type'} = 'ContactPoint';
                $contactPoint->telephone = $phone['number'];
                $contactPoint->contactType = $phone['type'];
                $contactPoint->areaServed = 'VN';
                $contactPoint->availableLanguage = ['Vietnamese'];
                $contactPoints[] = $contactPoint;
            }
        }
        return $contactPoints;
    }
    public static function productBreadcrumb(&$items)
    {
        $dataStruct = [];
        $dataStruct["@context"] = "https://schema.org";
        $dataStruct["@type"] = "BreadcrumbList";
        $dataStruct["itemListElement"] = [];

        foreach ($items as $indexItem => $item) {
            $dataStruct["itemListElement"][] = [
                "@type" => "ListItem",
                "position" => $indexItem + 1,
                "name" => $item->title,
                "item" => route('front.product.detail', [
                    'slug' => $item->slug
                ])
            ];
        }

        return json_encode($dataStruct);
    }

    public static function productLv1BreadCrumb(&$productsCategories)
    {
        $dataStruct = [];
        $dataStruct["@context"] = "https://schema.org";
        $dataStruct["@type"] = "BreadcrumbList";
        $dataStruct["itemListElement"] = [];

        foreach ($productsCategories as $indexItem => $item) {
            $dataStruct["itemListElement"][] = [
                "@type" => "ListItem",
                "position" => $indexItem + 1,
                "name" => $item->title,
                "item" => route('front.product.lv1', [
                    'slug' => $item->slug
                ])
            ];
        }

        return json_encode($dataStruct);
    }
    public static function articleBreadcrumb(&$articles)
    {
        $dataStruct = [];
        $dataStruct["@context"] = "https://schema.org";
        $dataStruct["@type"] = "BreadcrumbList";
        $dataStruct["itemListElement"] = [];

        foreach ($articles as $indexItem => $item) {
            $dataStruct["itemListElement"][] = [
                "@type" => "ListItem",
                "position" => $indexItem + 1,
                "name" => $item->title,
                "item" => route('front.article.detail', [
                    'slug' => $item->slug
                ])
            ];
        }

        return json_encode($dataStruct);
    }
    public static function article(&$article)
    {
        $dataStruct = [];
        $dataStruct["@context"] = "https://schema.org";
        $dataStruct["@type"] = "NewsArticle";
        $dataStruct["headline"] = $article->title;
        $dataStruct["datePublished"] = date(DATE_ATOM, strtotime($article->created_at));
        if ($article->updated_at) {
            $dataStruct["dateModified"] = date(DATE_ATOM, strtotime($article->updated_at));
        }
        if ($article->image) {
            $dataStruct["image"][] = env("APP_URL") . "/upload/images/contact/thumb/" . $article->image;
        }

        return json_encode($dataStruct);
    }
}
