<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommentModel extends Model
{
    protected $table = "comments";
    public $timestamps = true;

    public function parent()
    {
        return $this->belongsTo(CommentModel::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(CommentModel::class, 'parent_id')
                    ->with(['product','user'])
                    ->orderBy("created_at","desc");

    }
    
    public function product()
    {
        return $this->belongsTo(ProductModel::class, 'item_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    static function getProductCommentsByIdProduct($productID){
       return self::with('children')
                    ->with(['product','user'])
                    ->where("item_id", $productID)
                    ->where("type", 'product')
                    ->where("parent_id", null)
                    ->orderBy("created_at","desc")
                    ->get();
    }
}
