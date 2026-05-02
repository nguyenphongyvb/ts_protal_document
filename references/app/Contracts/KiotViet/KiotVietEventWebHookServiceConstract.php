<?php

namespace App\Contracts\KiotViet;

interface KiotVietEventWebHookServiceConstract
{
    function getDataValidates();
    public function setPayLoad(string $Json);
    public function validate();
    public function handle();
}
