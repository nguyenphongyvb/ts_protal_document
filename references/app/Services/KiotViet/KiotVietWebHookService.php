<?php

namespace App\Services\KiotViet;

use Illuminate\Support\Facades\Log;
use App\Api\KiotViet\KiotWebHook;

use App\Services\KiotViet\ConfigTrait;


use App\Contracts\KiotViet\KiotVietWebHookServiceContract;

class KiotVietWebHookService implements KiotVietWebHookServiceContract
{
    use ConfigTrait;

    private KiotWebHook $kiotWebHook;

    public function __construct()
    {
        $this->kiotWebHook = new KiotWebHook();
    }

    public function getWebHooks()
    {
        return $this->kiotWebHook->getItems();
    }
    public function registerWebhook($type)
    {
        Log::channel('webhook_kiot')->info("====================");

        $checkRegister = $this->getOption('kiot_webhook_register_' . $type);
        Log::channel('webhook_kiot')->info(print_r($checkRegister, 1));

        if ($checkRegister == '1') {
            return 'register';
        }

        $result = [];
        switch ($type) {
            //stock
            case "stock.update":
                $result = $this->kiotWebHook->registerWebhook($type);
                break;
            //pricebook
            case "pricebook.update":
                $result = $this->kiotWebHook->registerWebhook($type);
                break;
            case "pricebook.delete":
                $result = $this->kiotWebHook->registerWebhook($type);
                break;
            //branch
            case "branch.update":
                $result = $this->kiotWebHook->registerWebhook($type);
                break;
            case "branch.delete":
                $result = $this->kiotWebHook->registerWebhook($type);
                break;
            //category
            case "category.update":
                $result = $this->kiotWebHook->registerWebhook($type);
                break;
            case "category.delete":
                $result = $this->kiotWebHook->registerWebhook($type);
                break;
            //pricebookdetail
            case "pricebookdetail.update":
                $result = $this->kiotWebHook->registerWebhook($type);
                break;
            case "pricebookdetail.delete":
                $result = $this->kiotWebHook->registerWebhook($type);
                break;
            //product is exits
            default:
                break;
        }

        $this->setOption('kiot_webhook_register_' . $type, 1);
        Log::channel('kiotviet')->info("====================");
        Log::channel('kiotviet')->info('Registered Webhook on Kiot Viet with type "' . $type . '"');
        Log::channel('kiotviet')->info(print_r($result, 1));
    }
}
