<?php

namespace App\Services\Webhook\EventUpdate;

use App\Contracts\KiotViet\KiotVietEventWebHookServiceConstract;
use App\Models\StoreModel;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class KiotVietBranchUpdateService implements KiotVietEventWebHookServiceConstract
{
    protected array $data = [];
    const eventName = "branch.update"; // tên sự kiện service đảm nhiệm
    // xử lý thông tin json
    public function setPayLoad(string $Json): self
    {
        $json = json_decode($Json, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \InvalidArgumentException('Payload is not valid JSON');
        }
        $this->data = $json['Notifications'][0]['Data'][0] ?? [];
        return $this;
    }
    // kiểm thông tin json truyền vào
    public function validate(): self
    {
        $dataValids = $this->getDataValidates();
        $validator = Validator::make($this->data, $dataValids[self::eventName]);
        if ($validator->fails()) {
            throw ValidationException::withMessages($validator->errors()->toArray());
        }
        return $this;
    }
    // thực thi khi kiểm thử hoàn thành
    public function handle(): void
    {
        $id = $this->data['Id'];
        $method = $this->checkCase($id) === 'create' ? 'createNew' : 'modify';
        $this->{$method}($this->data);
    }
    // tạo bản ghi mới 
    protected function createNew($datas)
    {
        $store = new StoreModel();
        $store->id_kiotviet = $datas['Id'];
        $store->name = $datas['Name'];
        $store->slug = "";
        $store->address = $datas['Address'] . " " . $datas['WardName'] . ", " . $datas['Location'];
        $store->phone = $datas['ContactNumber'];
        $store->status = $datas['IsActive'];
        $store->save();
    }
    // chỉnh sửa bản ghi đã có
    protected function modify($datas)
    {
        $store = StoreModel::where('id_kiotviet', $datas['Id']);
        $store = $store->first();
        $store->name = $datas['Name'];
        $store->address = $datas['Address'] . " " . $datas['WardName'] . ", " . $datas['Location'];
        $store->phone = $datas['ContactNumber'];
        $store->status = $datas['IsActive'];
        $store->save();
    }
    // lấy mảng trường thông tin bắt buộc của api
    function getDataValidates()
    {
        return require app_path('Rules/Webhook/KiotIncomingWebhookValidation.php');
    }
    // kiểm tra trường hợp bản ghi được nhận
    private function checkCase($id)
    {
        return StoreModel::where('id_kiotviet', $id)->exists() ? 'update' : 'create';
    }
}
