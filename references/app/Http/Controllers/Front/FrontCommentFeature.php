<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Auth;

use App\Models\ProductModel;
use App\Models\CommentModel;

use App\Http\Controllers\Front\General\FrontContentManeger;
class FrontCommentFeature extends FrontContentManeger
{
    function __construct(){
        parent::__construct();
    }

    //Add
    public function addNewComment(Request $request){
        if(!Auth::check()){
            $responseData["error"]  = true;
            $responseData["error_message"]  ="authentication is not valid";
            return response()->json($responseData);
        }
        if($request->message === '' || $request->message === null){
            $responseData["error"]  = true;
            $responseData["error_message"]  ="message is empty";
            return response()->json($responseData);
        }

        $userID = Auth::id();
        $newComment = new CommentModel;
        $newComment->item_id = $request->item_id;
        $newComment->user_id = $userID;
        $newComment->message = htmlspecialchars($request->message);
        $newComment->type = $request->type;
        $newComment->parent_id = $request->parent_id;

        $newComment->save();

        $responseData["newComment"] = $newComment;
        return response()->json($responseData);
    }

    public function delete(Request $request){
        CommentModel::where('id', $request->comment_id)->delete();
        $responseData["state"] = "success";
        return response()->json($responseData);
    }

    //Add
    public function update(Request $request){
        $targetComment = CommentModel::where('id',$request->comment_id)->first();
        if(!$targetComment){
            $responseData["error"]  = true;
            $responseData["error_message"]  ="no record";
            return response()->json($responseData);
        }

        $targetComment->message = htmlspecialchars($request->message);
        $targetComment->save();

        $responseData["target_comment"] = $targetComment;
        return response()->json($responseData);
    }

}
