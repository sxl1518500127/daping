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
namespace laytp\library;

use think\facade\Request;

class BuildSearchParam
{
    public function exec($query, $sp='')
    {
        if(!$sp){
            $sp = Request::param('search_param/a', []);
            if (empty($sp)) return $query;
        }

        // 统一为 {logic, rules[]}
        $group = $this->normalizeGroup($sp);
        if (!$group) return $query;

        return $query;
    }

    protected function normalizeGroup(array $sp): ?array
    {
        if (isset($sp['logic'], $sp['rules']) && is_array($sp['rules'])) {
            $grp = ['logic' => strtoupper($sp['logic'] ?? 'AND'), 'rules' => array_values($sp['rules'])];
            foreach ($grp['rules'] as &$r) {
                if (isset($r['group']) && is_array($r['group'])) {
                    $r['group'] = $this->normalizeGroup($r['group']);
                }
            }
            return $grp;
        }

        // 兼容旧格式：{ field: { value, condition } }，默认 AND
        $rules = [];
        foreach ($sp as $field => $vc) {
            if (!is_array($vc)) continue;
            $val  = array_key_exists('value', $vc) ? $vc['value'] : null;
            $op   = strtoupper(trim((string)($vc['condition'] ?? '=')));
            $need = !in_array($op, ['IS NULL','IS NOT NULL'], true);
            if ($need && ($val === '' || $val === null)) continue; // 0 保留
            $rules[] = ['field' => $field, 'op' => $op, 'value' => $val];
        }
        if (!$rules) return null;

        return ['logic' => 'AND', 'rules' => $rules];
    }
}