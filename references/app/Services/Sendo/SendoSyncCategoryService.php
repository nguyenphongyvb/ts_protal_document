<?php

namespace App\Services\Sendo;

use Illuminate\Support\Facades\Log;


use App\Contracts\Repositories\SendoCategoryQueueRepoContract;
use App\Contracts\Repositories\SendoCategoryRepoContract;
use App\Contracts\Repositories\SendoAttributeRepoContract;
use App\Contracts\Repositories\SendoAttributeValueRepoContract;

use App\Repositories\SendoCategoryQueueRepo;
use App\Repositories\SendoCategoryRepo;
use App\Repositories\SendoAttributeRepo;
use App\Repositories\SendoAttributeValueRepo;

use App\Api\Sendo\SendoCategory;

use App\Contracts\Sendo\SendoSyncCategoryServiceContract;
class SendoSyncCategoryService implements SendoSyncCategoryServiceContract
{
    private SendoCategoryQueueRepoContract $sendoCategoryQueueRepo;
    private SendoCategoryRepoContract $sendoCategoryRepo;
    private SendoAttributeRepoContract $sendoAttributeRepo;
    private SendoAttributeValueRepoContract $sendoAttributeValueRepo;

    private SendoCategory $sendoCategory;


    public function __construct(){
        $this->sendoCategory = new SendoCategory();

        $this->sendoCategoryQueueRepo = new SendoCategoryQueueRepo();
        $this->sendoCategoryRepo = new SendoCategoryRepo();
        $this->sendoAttributeRepo = new SendoAttributeRepo();
        $this->sendoAttributeValueRepo = new SendoAttributeValueRepo();
    }

    public function syncCategoryInformation(){
        $queueCategoriesTotal = $this->sendoCategoryQueueRepo->getAllItems();
        $queueCategories = $this->sendoCategoryQueueRepo->getBulkOfPendingItems(20);
        if(count($queueCategories) == 0 && count($queueCategoriesTotal) > 0){
            return "done";
        }
        elseif(count($queueCategories) == 0){
            $sendoId=1;
            $data = $this->sendoCategory->getChildrenCategories($sendoId);
            $this->syncCategoryInfo($data);
        }else{
            foreach($queueCategories as $queueCategory){
                $this->changeStatusSendoCategoryQueue($queueCategory->sendo_id, 'running');
            }

            $count = 0;
            foreach($queueCategories as $queueCategory){
                $sendoId = $queueCategory->sendo_id;
                $data = $this->sendoCategory->getChildrenCategories($sendoId);
                $this->syncCategoryInfo($data);
                $this->changeStatusSendoCategoryQueue($queueCategory->sendo_id, 'completed');
                $count++;
                if($count%5 == 0){
                    sleep(1);
                }
            }
        }
    }

    private function syncCategoryInfo($data){
        if(isset($data['result']) && isset($data['success']) && $data['success']){
            foreach($data['result'] as $category){
                $this->syncCategory($category);
                $this->addToSendoCategoryQueue($category);
            }
        }else{
            Log::channel("sendo")->info("- No data results");
            Log::channel("sendo")->info(print_r($data, 1));
        }
    }

    private function syncCategory($category){
        $item = $this->sendoCategoryRepo->findBySendoId($category['id']);
        $data = [];
        $data['sendo_id'] = $category['id'];
        $data['name'] = $category['name'];
        $data['parent_id'] = ($category['parent_id'] != 1) ? $category['parent_id'] : null;
        $data['level'] = $category['level'];
        $data['is_config_variant'] = ($category['is_config_variant']) ? 1 : 0;
        $data['is_self_shipping'] = ($category['is_self_shipping']) ? 1 : 0;
        $data['is_product_type'] = ($category['product_types']) ? 1 : 0;
        $data['updated_at'] = date('Y-m-d H:i:s');
        if(!$item){
            $data['created_at'] = date('Y-m-d H:i:s');
            $this->sendoCategoryRepo->create($data);
        } else{
            $this->sendoCategoryRepo->update($item->id, $data);
        }
        if($category['attribute'] !== null){
            foreach($category['attribute'] as $attribute){
                $this->syncSendoAttributes($attribute, $category['id']);
            }
        }
    }

    private function syncSendoAttributes($attribute, $categoryId){
        $item = $this->sendoAttributeRepo->findBySendoId($attribute['id']);
        $data = [];
        $data['sendo_id'] = $attribute['id'];
        $data['sendo_category_id'] = $categoryId;
        $data['control_type'] = $attribute['control_type'];
        $data['name'] = $attribute['name'];
        $data['is_required'] = ($attribute['is_required']) ? 1 : 0;
        $data['is_checkout'] = ($attribute['is_checkout']) ? 1 : 0;
        $data['updated_at'] = date('Y-m-d H:i:s');
        if(!$item){
            $data['created_at'] = date('Y-m-d H:i:s');
            $this->sendoAttributeRepo->create($data);
        } else{
            $this->sendoAttributeRepo->update($item->id, $data);
        }
        foreach($attribute['attribute_values'] as $attributeValue){
            $this->syncSendoAttributeValue($attributeValue, $attribute['id']);
        }
    }

    private function syncSendoAttributeValue($attributeValue, $attributeId){
        $item = $this->sendoAttributeValueRepo->findBySendoId($attributeValue['id']);
        $data = [];
        $data['sendo_id'] = $attributeValue['id'];
        $data['sendo_attribute_id'] = $attributeId;
        $data['value'] = $attributeValue['value'];
        $data['is_selected'] = ($attributeValue['is_selected']) ? 1 : 0;
        $data['updated_at'] = date('Y-m-d H:i:s');
        if(!$item){
            $data['created_at'] = date('Y-m-d H:i:s');
            $this->sendoAttributeValueRepo->create($data);
        } else{
            $this->sendoAttributeValueRepo->update($item->id, $data);
        }
    }

    private function addToSendoCategoryQueue($category){
        $item = $this->sendoCategoryQueueRepo->findBySendoId($category['id']);
        $data = [];
        $data['sendo_id'] = $category['id'];
        $data['parent_id'] = ($category['parent_id'] != 1) ? $category['parent_id'] : null;
        $data['last_sync_date'] =  date('Y-m-d H:i:s');
        $data['status'] =  'pending';

        $data['updated_at'] = date('Y-m-d H:i:s');
        if(!$item){
            $data['created_at'] = date('Y-m-d H:i:s');
            $this->sendoCategoryQueueRepo->create($data);
        } else{
            $this->sendoCategoryQueueRepo->update($item->id, $data);
        }
    }
    private function changeStatusSendoCategoryQueue($sendoId, $type){
        $item = $this->sendoCategoryQueueRepo->findBySendoId($sendoId);
        if($item){
            $data = [];
            $data['status'] = $type;
            $data['updated_at'] = date('Y-m-d H:i:s');
            $this->sendoCategoryQueueRepo->update($item->id, $data);
        }
    }
}
