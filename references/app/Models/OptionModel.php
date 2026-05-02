<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class OptionModel extends Model
{
    protected $table = "options";
    public $timestamps = true;

    protected $fillable = [
        'name',
        'description',
        'value'
    ];

    public static function getValue($configName)
    {
        $value = null;
        $config = self::where("name", $configName)->first();
        if ($config && $config->value) {
            $value = $config->value;
        }
        return json_decode($value);
    }
    public static function setValue($configName, $value, $others = [])
    {
        if (is_object($value)) {
            $value = (array)$value;
        }
        if (is_array($value)) {
            $value = json_encode($value);
        }
        OptionModel::updateOrCreate(
            [
                'name' => $configName
            ],
            array_merge(['value' => $value], $others)
        );
    }

    public static  function incrementAttrsValueWithLock($configName, $valueFields)
    {
        return DB::transaction(function () use ($configName, $valueFields) {

            $config = OptionModel::where('name', $configName)->lockForUpdate()->first();
            if (!$config) {
                throw new \Exception("Config '{$configName}' không tồn tại");
            }
            $value = json_decode($config->value, true);
            foreach ($valueFields as $valueField) {
                $value[$valueField] = isset($value[$valueField]) ? ($value[$valueField] + 1) : 1;
            }

            $value = json_encode($value) ?? [];
            $config->value = $value;
            $config->save();

            return json_decode($value);
        });
    }
}
