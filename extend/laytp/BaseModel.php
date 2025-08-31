<?php
/**
 * 模型基类
 */

namespace laytp;

use think\Model;

class BaseModel extends Model
{
    public static function onBeforeInsert($model)
    {
        $model->created_at = time();
        $model->updated_at = time();
    }

    public static function onBeforeUpdate($model)
    {
        $model->updated_at = time();
    }

    public static function onBeforeDelete($model)
    {
        $model->deleted_at = time();
    }
}