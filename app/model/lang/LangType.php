<?php
/**
 * 语言类型模型
 */
namespace app\model\lang;

use laytp\BaseModel;
use think\model\concern\SoftDelete;

class LangType extends BaseModel
{
	use SoftDelete;
	protected $defaultSoftDelete=0;

    //模型名
    protected $name = 'lang_type';

    //附加属性
    protected $append = ['create_time_int','update_time_int','delete_time_int'];

    //时间戳字段转换
    protected $type = [
		'create_time'  =>  'timestamp:Y-m-d H:i:s',
		'update_time'  =>  'timestamp:Y-m-d H:i:s',
		'delete_time'  =>  'timestamp:Y-m-d H:i:s',
	];

    //表名
    

    //关联模型
    

    //新增属性的方法
    public function getCreateTimeIntAttr($value, $data)
	{
		return isset($data['create_time']) ? $data['create_time'] : 0;
	}

	public function getUpdateTimeIntAttr($value, $data)
	{
		return isset($data['update_time']) ? $data['update_time'] : 0;
	}

	public function getDeleteTimeIntAttr($value, $data)
	{
		return isset($data['delete_time']) ? $data['delete_time'] : 0;
	}
}
