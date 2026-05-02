<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Response;

use App\Http\Requests\Admin\TinyUploadTextareaRequest;

use Validator;
use App\Models\ProductModel;

use App\Http\Controllers\Admin\General\Tools;
class AdminTinymceController extends Tools
{

    public function uploadImgTextarea(Request $request){
        $this->validRequest = new TinyUploadTextareaRequest;
        $validData = Validator::make($request->all(),$this->validRequest->rules(),$this->validRequest->messages());
        if(!$validData->passes())
            return response()->json(['errors' => $validData->errors()]);
        
        $imageDir = $request->path."/details";
        $image = $this->uploadImage($request->image,$imageDir);

        $responseData['location'] = '/'.$imageDir.'/'.$image;
        return response()->json($responseData);

    }
}
