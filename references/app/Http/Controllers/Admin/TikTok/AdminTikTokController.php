<?php

namespace App\Http\Controllers\Admin\TikTok;

use App\Services\Tiktok\TiktokCategoryService;
use App\Http\Controllers\Controller;
use App\Models\Tiktok\AuthoInfoModel;
use App\Models\Tiktok\TiktokCategory;
use Illuminate\Http\Request;

class AdminTikTokController extends Controller
{
    public function __construct() {}
    function getAuthoCode($autho_code)
    {
        echo "đã gởi mã ủy quyền quyền cho " . request()->getHost();
        if (AuthoInfoModel::count() < 10) {
            $authoInfo = new AuthoInfoModel();
            $authoInfo->app_key = "tiktok_app";
            $authoInfo->app_secret = "tiktok_secret";
            $authoInfo->grant_type = "tiktok_app_grant_type";
            $authoInfo->auth_code = $autho_code;
            $authoInfo->save();
        } else {
            return redirect(route('admin.deskboard'));
        }
        return redirect(route('admin.deskboard'));
    }
    function linktiktokautho()
    {
        $url = env('TIKTOK_AUTHOAPP_LINK');
        return redirect($url);
    }
    public function handleProviderCallback(Request $request)
    {
        $authCode = $request->query('code');
        $state = $request->query('state');

        if (!$authCode) {
            return response()->json(['error' => 'Auth code not found'], 400);
        } else {
            if (AuthoInfoModel::count() < 10) {
                $authoInfo = new AuthoInfoModel();
                $authoInfo->app_key = "tiktok_app";
                $authoInfo->app_secret = "tiktok_secret";
                $authoInfo->grant_type = "tiktok_app_grant_type";
                $authoInfo->auth_code = $authCode;
                $authoInfo->save();
                return redirect(route('admin.deskboard'));
            } else {
                return redirect(route('admin.deskboard'));
            }
        }
    }



    public function importCategories()
    {

        if (TiktokCategory::count() === 0) {
            $filePath = storage_path('app/tiktokCategories.json');
            $jsonData = json_decode(file_get_contents($filePath), true);

            $service = new TiktokCategoryService();
            $service->processCategories($jsonData);

            return response()->json(['message' => 'Categories imported successfully!']);
        } else {
            return response()->json(['message' => 'Categories already exist, import skipped.']);
        }
    }
}
