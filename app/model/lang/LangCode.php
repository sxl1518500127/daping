<?php
/**
 * LayTp - 基于 ThinkPHP + LayUI 的极速后台开发框架
 * ============================================================================
 * 开源协议: Apache License 2.0（仅限非商业用途免费使用）
 * 商用授权: 如需用于商业项目，请到官方网站购买商业授权
 * 官方网站: https://www.laytp.com
 * 仓库地址: https://gitee.com/junstar/laytp
 * 技术支持: 523723269@qq.com
 * 作   者: JunStar
 * ----------------------------------------------------------------------------
 * © 2025 LayTp 开发团队。保留所有权利。
 * 未经商业授权，禁止将本框架用于盈利性项目、SaaS 平台或商业产品分发。
 * ============================================================================
 */
/**
 * 语言详情模型
 */
namespace app\model\lang;

use laytp\BaseModel;
use think\model\concern\SoftDelete;

class LangCode extends BaseModel
{
	use SoftDelete;
	protected $defaultSoftDelete=0;

    //模型名
    protected $name = 'lang_code';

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
    public function type(){
        return $this->belongsTo('app\model\lang\LangType','type_id','id')->alias('LangType');
    }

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
