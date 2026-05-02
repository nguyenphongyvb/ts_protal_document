<?php

namespace App\Services\Webhook\EventDelete;

use App\Contracts\KiotViet\KiotVietEventWebHookServiceConstract;
use App\Models\StoreModel;
use Illuminate\Support\Facades\Validator;

class KiotVietBranchDeleteService implements KiotVietEventWebHookServiceConstract
{
    protected array $data = [];
    const eventName = "branch.delete";
    public function setPayLoad(string $Json): self
    {
        $this->data = json_decode($Json,1);
        return $this;
    }
    public function validate(): self
    {
        $dataValids = $this->getDataValidates();
        $validator = Validator::make($this->data, $dataValids[self::eventName]);

        if ($validator->fails()) {
            throw new \InvalidArgumentException(
                "Invalid data: " . $validator->errors()->first()
            );
        }
        return $this;
    }
    public function handle(): void
    {
        $this->delete($this->data); 
    }
    function getDataValidates()
    {
        return require app_path('Rules/Webhook/KiotIncomingWebhookValidation.php');
    }
    // tạo mới

    protected function delete($datas)
    {
        $store = StoreModel::where('id_kiotviet', $datas['RemoveId']);
        $store = $store->first();
        if($store){
            $store->delete();
        }
    }
}
