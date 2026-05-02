<?php

    namespace App\Contracts\KiotViet;

    interface KiotVietWebHookServiceContract{
        public function registerWebhook($type);
        public function getWebHooks();

    }
