<?php

namespace App\Services\Tiktok;

use App\Models\Tiktok\TiktokCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TiktokCategoryService
{
    public function processCategories($jsonData)
    {
        DB::beginTransaction();

        try {
            $categories = $jsonData['data']['category_list'] ?? [];

            foreach ($categories as $categoryData) {
                $level = null;

                if ($categoryData['parent_id'] == 0) {
                    $level = 1;
                } elseif (!$categoryData['is_leaf']) {
                    $level = 2;
                } elseif ($categoryData['is_leaf']) {
                    $level = 3;
                }

                TiktokCategory::create([
                    'id' => $categoryData['id'],
                    'is_leaf' => $categoryData['is_leaf'],
                    'local_display_name' => $categoryData['local_display_name'],
                    'parent_id' => $categoryData['parent_id'],
                    'status' => json_encode($categoryData['status']),
                    'level' => $level,
                ]);
            }

            DB::commit();
            Log::info('Đã thêm dữ liệu thành công');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Lỗi khi thêm dữ liệu: ' . $e->getMessage());
            throw $e;
        }
    }
}
