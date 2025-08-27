<?php
/**
 * 地区列表模型
 */
namespace app\model\lang;

use laytp\BaseModel;

class LangCountry extends BaseModel
{

    //模型名
    protected $name = 'lang_country';

    //附加属性
    protected $append = [];

    //时间戳字段转换
    

    //表名
    

    //关联模型
    public function type(){
        return $this->belongsTo('app\model\lang\LangType','type_id','id');
    }

    //新增属性的方法
    
}
