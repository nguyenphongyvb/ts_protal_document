<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FavoriteModel extends Model
{
    protected $table = "favorites";
    public $timestamps = true;

    static function getFavorites($userId){
        $favoriteItems = self::select('id_product')
                                ->where('id_user',$userId)
                                ->get()
                                ->toArray();

        $favorites = array_column($favoriteItems, 'id_product');

        return $favorites;
    }
    static function getFullInfoFavorites($userId){

        $favorites = self::getFavorites($userId);

        $favoriteItems = array();
        foreach($favorites as $favorite){
            $favoriteItems[] = ProductModel::getFullDetailsProductById($favorite);
        }

        return $favoriteItems;
    }
}
