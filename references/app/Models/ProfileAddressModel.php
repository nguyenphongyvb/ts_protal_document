<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;


class ProfileAddressModel extends Model
{
    protected $table = "profile_addresses";
    public $timestamps = true;

    function city(){
        return $this->belongsTo(AddressCityModel::class, 'id_city', 'id');
    }
    function dictrict(){
        return $this->belongsTo(AddressDictrictModel::class, 'id_dictrict', 'id');
    }
    function block(){
        return $this->belongsTo(AddressBlockModel::class, 'id_block', 'id');
    }

    static function getAddressBook($userId){
        $book = self::with(['city','dictrict','block'])
                    ->where('id_user', $userId)
                    ->get();
        return $book;
    }

    static function getAddress($id){
        $address = self::with(['city','dictrict','block'])
                        ->where('id', $id)
                        ->first();
        return $address;
    }

    static function getDefaultAddress($id){

        $address = self::with(['city','dictrict','block'])
                        ->where('id_user', $id)
                        ->where('default',1)
                        ->first();
        return $address;
    }



}
