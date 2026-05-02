<?php

namespace App\Console\Commands;

use App\Services\Webhook\EventWebHookSContainerService;
use Illuminate\Console\Command;

class testWebhookServiceCommand extends Command
{
  /**
   * The name and signature of the console command.
   *
   * @var string
   */
  protected $signature = 'testWebhookServiceCommand';

  /**
   * The console command description.
   *
   * @var string
   */
  protected $description = 'Command description';

  /**
   * Create a new command instance.
   *
   * @return void
   */
  protected $service;
  public function __construct()
  {
    parent::__construct();
    $this->service = new EventWebHookSContainerService();
  }

  /**
   * Execute the console command.
   *
   * @return int
   */
  public function handle()
  {
    $jsonArray = '{
    "Id": "ABC123",
    "Attempt": 122,
    "Notifications": [{
        "Action": "SomeAction",
        "Data": [{
            "Id": 154,
            "Name": "Kho Hóc Môn-Đông Thạnh-Gò Vấp-Hiệp Thành",
            "ContactNumber": "+84902608844",
            "SubContactNumber": "+84767608844",
            "Address": "148 Huỳnh Thị Na, Ấp 6",
            "Location": "Hồ Chí Minh - Huyện Hóc Môn",
            "WardName": "Xã Đông Thạnh",
            "IsActive": true,
            "IsLock": false,
            "CreatedDate": "2025-08-08T12:00:00",
            "ModifiedDate": null,
            "RetailerId": 890641
        }]
    }]
}';

    //delete branch
    $jsonDeleteBranch = '
{
    "RemoveId":154
}';

    $jsonPriceBook = '
{
    "Id": 12345,
    "Attempt": 12345,
    "Notifications": [{
        "Action": "update",
        "Data": [{
            "Id": 3002,
            "Name": "Sỉ",
            "IsActive": true,
            "IsGlobal": false,
            "StartDate": "2022-11-19T15:19:58.2700000",
            "EndDate": "2033-11-19T15:19:00.0000000",
            "ForAllCusGroup": false,
            "ForAllUser": false,
            "PriceBookBranches" :[],
            "PriceBookCustomerGroups" :[],
            "PriceBookUsers" :[]
            }]
        }]
    }';
    $jsonPriceBookDetail = '{
        "Id": "123",
        "Attempt": 12,
        "Notifications": [{
            "Action": "345",
            "Data": [{
                "PriceBookId": 3009,
                "ProductId": 3909135,
                "Price": 54006000.0
            }]
        }]
    }';

    $jsonPriceDetailDelete = '
{
    "Id": "12345",
    "Attempt": 123,
    "Notifications": [{
        "Action": 123,
        "Data": [{
            "PricebookId": 3009,
            "ProductIds": [3909135]
        }]
    }]
}
';
    $jsonProductUpdate = '{
  "Id": "NOTI-20250822-001",
  "Attempt": 1,
  "Notifications": [
    {
      "Action": "Update",
      "Data": [
        {
          "Id": 29210738,
          "Code": "HHSM9",
          "Name": "Hàng Hóa (Cái)",
          "FullName": "Hàng Hóa (Cái)",
          "CategoryId": 377182,
          "CategoryName": "Công cụ",
          "masterProductId": null,
          "AllowsSale": true,
          "HasVariants": true,
          "isActive": 1,
          "BasePrice": 50500,
          "Weight": 0.25,
          "Unit": "cái",
          "MasterUnitId": null,
          "ConversionValue": null,
          "Barcode": "HHSM5",
          "TradeMarkName" : "No Brandff",
          "ModifiedDate": "2025-08-22T11:00:00Z",
          "Attributes": [
            {
              "ProductId": 1001,
              "AttributeName": "Màu sắc",
              "AttributeValue": "Trắng"
            },
            {
              "ProductId": 1001,
              "AttributeName": "Kích thước",
              "AttributeValue": "L"
            }
          ],
          "Units": [
            {
              "Id": 2001,
              "Code": "C001",
              "Name": "Cái",
              "FullName": "Đơn vị cái",
              "Unit": "cái",
              "ConversionValue": 1,
              "BasePrice": 199000.00
            },
            {
              "Id": 2002,
              "Code": "D001",
              "Name": "Đôi",
              "FullName": "Đơn vị đôi (2 cái)",
              "Unit": "đôi",
              "ConversionValue": 2,
              "BasePrice": 380000.00
            }
          ],
          "Inventories": [
            {
              "ProductId": 29210738,
              "ProductCode": "HHSM5",
              "ProductName": "Hàng Hóa (Cái)",
              "BranchId": 11354,
              "BranchName": "Hóc Môn - Đông Thạnh - Gò Vấp-Hiệp Thành",
              "Cost": 90000,
              "OnHand": 155,
              "Reserved": 20
            },
            {
              "ProductId": 29210738,
              "ProductCode": "HHSM5",
              "ProductName": "Hàng Hóa (Cái)",
              "BranchId": 69180,
              "BranchName": "Kho Xuyên Mộc - Châu Đức - BRVT",
              "Cost": 0,
              "OnHand": 15,
              "Reserved": 0
            }
          ],
          "PriceBooks": [
            {
              "ProductId": 1001,
              "PriceBookId": 3001,
              "PriceBookName": "Khuyến Mãi Hè",
              "Price": 179000.00,
              "IsActive": true,
              "StartDate": "2025-08-20T00:00:00Z",
              "EndDate": "2025-08-30T23:59:59Z"
            },
            {
              "ProductId": 1001,
              "PriceBookId": 3002,
              "PriceBookName": "Giá Bán Lẻ",
              "Price": 199000.00,
              "IsActive": true,
              "StartDate": null,
              "EndDate": null
            }
          ],
          "Images": [
            "https://example.com/images/aothun_trang.jpg"
            ,
            "https://example.com/images/aothun_den.jpg"
          ]
        }
      ]
    }
  ]
}
';
    $productRemove = '{"RemoveId": [3910252]}';

    $this->service->productUpdateService()->setPayLoad($jsonProductUpdate)->validate()->handle();
    // $this->service->priceBookDetailUpdateService()->setPayLoad($jsonPriceBook)->validate()->handle();
    return 0;
  }
}
