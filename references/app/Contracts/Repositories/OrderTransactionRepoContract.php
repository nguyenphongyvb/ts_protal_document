<?php

namespace App\Contracts\Repositories;

interface OrderTransactionRepoContract
{
    public  function getFullInfoTransactions($userId);
    public  function getFullInfoTransaction($id);
}
