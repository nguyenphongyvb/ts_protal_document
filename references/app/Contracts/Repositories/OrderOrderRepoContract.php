<?php

namespace App\Contracts\Repositories;

interface OrderOrderRepoContract  {
    public  function getCart($userId);
    public  function getFullInfoCart($userId);
    public  function deleteCart($userId);
}

