<?php
/**
 * 后台管理员表模型
 */

namespace app\model\admin;

use laytp\BaseModel;
use laytp\library\UploadDomain;
use think\model\concern\SoftDelete;

class AdminUser extends BaseModel
{
    use SoftDelete;

    //模型名
    protected $name = 'admin_user';

    public function avatarFile(){
        return $this->belongsTo('app\model\Files','avatar','id');
    }

    // 定义默认头像
    public function getAvatarFileAttr($value){
        if(!$value){
            return [
                'id' => "",
                'filename' => L('默认头像'),
                'path' => UploadDomain::getDefaultAvatar(),
            ];
        }else{
            return $value;
        }
    }

    public function roleIds()
    {
        return $this->hasMany(\app\model\admin\role\AdminRoleUser::class, 'admin_user_id');
    }
}
