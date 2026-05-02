<?php

namespace App\Http\Controllers\Admin\General;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;


use Image;

class Tools extends Controller
{
    const EXCEPTION_TYPE_LIST = ['gif'];

    function uploadImage($image,$path,$newName="") {
        $this->removeShortcutUpdateDir($path);

        $filePath = $image->path();
        $fileName = $image->getClientOriginalName();

        $originalExt = strtolower($image->extension());

        if(in_array($originalExt, self::EXCEPTION_TYPE_LIST)){
            $extImage = $originalExt;

        }else{
            $originalImage = Image::make($filePath)->encode('webp', 100);
            $extImage = 'webp';
        }
        $originalJPGImage = Image::make($filePath)->encode('jpg', 100);


        $newBaseName = ($newName) ? $newName : pathinfo($fileName, PATHINFO_FILENAME);
        $fullNewImage = $newBaseName.".".$extImage;
        $fullNewJPGImage = $this->convertFileNameToJPG($fullNewImage);

        $suffixNumber = 0;
        do{
            $isExistImage = false;
            if(Storage::disk('public')->exists($path.'/'.$fullNewImage)){
                $suffixNumber++;
                $fullName = $newBaseName."-".sprintf("%02d", $suffixNumber);
                $fullNewImage = $fullName.".".$extImage;
                $isExistImage = true;
            }
        }while($isExistImage);

        if(in_array($originalExt, self::EXCEPTION_TYPE_LIST)){
            $image->move(public_path('upload').$path, $fullNewImage);

        }else{
            Storage::disk('public')->put($path.'/'.$fullNewImage, $originalImage);
        }
        Storage::disk('public')->put($path.'/jpg_origin/'.$fullNewJPGImage, $originalJPGImage);


        return $fullNewImage;
    }

    protected function uploadThumb($filename,$path,$paththumb,$newWidth,$newHeight){
        $this->removeShortcutUpdateDir($path);
        $this->removeShortcutUpdateDir($paththumb);

        $originFilePath = Storage::disk('public')->get($path.'/'.$filename);
        
        $thumbImage = Image::make($originFilePath)->resize($newWidth, null, function ($constraint) {
            $constraint->aspectRatio();
        })->encode('webp', 100);
        Storage::disk('public')->put($paththumb.'/'.$filename, $thumbImage);
    }

    protected function deleteImage($filename,$path){
        $this->removeShortcutUpdateDir($path);
        if(Storage::disk('public')->exists($path.'/'.$filename)){
            Storage::disk('public')->delete($path.'/'.$filename);
        }

        $jpgFilename = $this->convertFileNameToJPG($filename);
        if(Storage::disk('public')->exists($path.'/jpg_origin/'.$jpgFilename)){
            Storage::disk('public')->delete($path.'/jpg_origin/'.$jpgFilename);
        }
    }
    
    function removeShortcutUpdateDir(&$path) {
        $pattern = '/^upload/i';
        $path =  preg_replace($pattern, '', $path);
        return $path;
    }

    protected function convertFileNameToJPG($filename){
        return  pathinfo($filename)['filename'].".jpg";
    }
}
