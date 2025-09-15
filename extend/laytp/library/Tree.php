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

/**
 * 通用树型类 - laytp极速后台框架（优化版）
 * @Author:  JunStar (refactor by ChatGPT)
 * @Version: 1.1.0
 * @Date:    2022-01-07
 * @Updated: 2025-08-17
 */
class Tree
{
    protected static $instance;

    /** @var array<int|string, array> 以主键为key的引用映射 */
    public $map = [];

    /** 主键字段名 */
    public $mapName = 'id';

    /** 父级字段名 */
    public $pidName = 'pid';

    /** 子节点字段名 */
    public $childName = 'children';

    /** 根PID（默认0，可按业务调整） */
    public $rootPid = 0;

    /**
     * 单例
     */
    public static function instance()
    {
        if (is_null(self::$instance)) {
            self::$instance = new static();
        }
        return self::$instance;
    }

    /**
     * 初始化
     * 注意：请传二维数组（e.g. select()->toArray()）
     * @param array $arr
     * @param string|null $mapName  可覆盖主键字段名，不传则用对象属性
     * @return $this
     */
    public function init(array $arr = [], ?string $mapName = null)
    {
        if ($mapName) {
            $this->mapName = $mapName;
        }

        $map = [];
        foreach ($arr as &$row) {
            // 统一预置 children，避免重复构建时累加
            if (!array_key_exists($this->childName, $row) || !is_array($row[$this->childName])) {
                $row[$this->childName] = [];
            } else {
                // 清空已有的 children，防止外部传入已有结构时叠加
                $row[$this->childName] = [];
            }

            if (!isset($row[$this->mapName])) {
                // 主键缺失直接跳过
                continue;
            }
            $map[$row[$this->mapName]] = &$row;
        }
        unset($row); // 释放引用

        $this->map = $map;
        return $this;
    }

    /**
     * 构建整棵森林（会重置 children，避免重复累加）
     * @return array 返回所有“潜在根”（父不存在或父==rootPid）的节点引用数组
     */
    protected function buildForest(): array
    {
        // 先清空所有 children，保证幂等
        foreach ($this->map as &$node) {
            $node[$this->childName] = [];
        }
        unset($node);

        $roots = [];
        foreach ($this->map as $id => &$item) {
            $pid = $item[$this->pidName] ?? null;

            // 父存在且不是自己，挂到父节点；否则视为根
            if ($pid !== null && $pid !== $id && isset($this->map[$pid])) {
                $this->map[$pid][$this->childName][] = &$item;
            } else {
                // 父不存在 或 pid 等于 rootPid 时视为根
                if ($pid === $this->rootPid || !isset($this->map[$pid])) {
                    $roots[] = &$item;
                }
            }
        }
        unset($item);

        return $roots;
    }

    /**
     * 获取所有根树（以 rootPid 为根）
     * @return array
     */
    public function getRootTrees(): array
    {
        $roots = $this->buildForest();
        // 仅保留 pid == rootPid 的严格根（避免把“父不存在的孤儿”也算根）
        $rootTrees = [];
        foreach ($roots as $node) {
            $pid = $node[$this->pidName] ?? null;
            if ($pid === $this->rootPid) {
                $rootTrees[] = $node;
            }
        }
        return $rootTrees;
    }

    /**
     * 提供给外部调用的静态方法
     * @param array $arr
     * @param string $pidName
     * @param string|null $mapName
     * @return array
     */
    public static function getRootTreesByData(array $arr, string $pidName = 'pid', ?string $mapName = null): array
    {
        return self::instance()->setPidName($pidName)->init($arr, $mapName)->getRootTrees();
    }

    /**
     * 获取所有树（包含“父不存在”的孤儿节点作为一层根返回）
     * @return array
     */
    public function getTrees(): array
    {
        return $this->buildForest();
    }

    public function setPidName(string $pidName)
    {
        $this->pidName = $pidName;
        return $this;
    }

    /**
     * 提供给外部调用的静态方法
     * @param array $arr
     * @param string $pidName
     * @param string|null $mapName
     * @return array
     */
    public static function getTreesByData(array $arr, string $pidName = 'pid', ?string $mapName = null): array
    {
        return self::instance()->setPidName($pidName)->init($arr, $mapName)->getTrees();
    }

    /**
     * 获取某ID的子树（含自身）
     * @param int|string $id
     * @return array|null
     */
    public function getSubtree($id): ?array
    {
        $this->buildForest();
        return $this->map[$id] ?? null;
    }

    /**
     * 获取某ID的所有子级ID
     * @param string|array $ids  可传"1,2,3"或数组
     * @param bool $withSelf
     * @return array
     */
    public function getChildIds($ids, $withSelf=true){
        $map = $this->map;
        $res = [];//最终结果
        if(!is_array($ids)){
            $ids = explode(',', $ids);
            $sourceIds = $ids;
        }else{
            $sourceIds = $ids;
        }

        $state = true;
        while($state){
            $otherIds = [];
            foreach ($ids as $id) {
                foreach ($map as $key => $value) {
                    if($value[$this->pidName] == $id){
                        $res[] = $value[$this->mapName];//找到我的下级立即添加到最终结果中
                        $otherIds[] = $value[$this->mapName];//将我的下级id保存起来用来下轮循环他的下级
                    }
                }
            }

            if(!$otherIds){
                $state = false;
            }else{
                $ids = $otherIds;//foreach中找到的我的下级集合,用来下次循环
            }
        }

        if($withSelf){
            foreach($sourceIds as $sId){
                $res[] = intval($sId);
            }
        }

        return $res;
    }

    /**
     * 获取某ID的所有父级ID
     * @param $ids string|array 要查询父级的ID
     * @param bool $withSelf 返回的结果是否包含$id
     * @return array
     */
    public function getParentIds($ids, $withSelf=true){
        $map = $this->map;
        $res = [];//最终结果
        if(!is_array($ids)){
            $ids = explode(',', $ids);
            $sourceIds = $ids;
        }else{
            $sourceIds = $ids;
        }

        $state = true;
        while($state){
            $otherIds = [];
            foreach ($ids as $id) {
                foreach ($map as $key => $value) {
                    if($value[$this->mapName] == $map[$id][$this->pidName]){
                        $res[] = $value[$this->mapName];//找到我的上级立即添加到最终结果中
                        $otherIds[] = $value[$this->mapName];//将我的上级id保存起来用来下次轮循环他的下级
                    }
                }
            }

            if(!$otherIds){
                $state = false;
            }else{
                $ids = $otherIds;//foreach中找到的我的上级集合,用来下次循环
            }
        }

        if($withSelf){
            foreach($sourceIds as $sId){
                $res[] = intval($sId);
            }
        }

        return $res;
    }

    /**
     * 按指定ID集合构造树/森林
     * - 仅使用传入的ID集合构建层级；不会修改 $this->map 原数据
     * - $includeParents=true 时，会把这些ID的所有上级一并补全，保证树结构连通
     *
     * @param string|array $ids "1,2,3" 或 [1,2,3]
     * @param bool $includeParents 是否补全所有父级（直到 rootPid 或父不存在）
     * @return array 返回由若干棵树组成的数组（森林）
     */
    public function getTreesByIds($ids, bool $includeParents = false): array
    {
        // 1) 归一化ID集合
        $want = is_array($ids)
            ? array_values(array_filter($ids, static function($v){ return $v !== '' && $v !== null; }))
            : array_values(array_filter(array_map('trim', explode(',', (string)$ids)), 'strlen'));

        if (!$want) return [];

        // 2) 只保留存在于map中的ID
        $exists = [];
        foreach ($want as $id) {
            if (isset($this->map[$id])) $exists[(string)$id] = true;
        }
        if (!$exists) return [];

        // 3) 可选：补全所有父级，保证层级连通
        if ($includeParents) {
            $stack = array_keys($exists);
            $guard = 0;
            $limit = max(1, count($this->map) * 2);
            while ($stack) {
                $cur = array_pop($stack);
                $pid = $this->map[$cur][$this->pidName] ?? null;
                if ($pid === null || $pid === $cur) continue;
                if (isset($this->map[$pid]) && !isset($exists[(string)$pid])) {
                    $exists[(string)$pid] = true;
                    $stack[] = (string)$pid;
                }
                if (++$guard > $limit) break; // 防环
            }
        }

        // 4) 复制选中节点为“干净节点”（清空children），以免污染原map
        $nodes = [];
        foreach ($exists as $sid => $_) {
            $orig = $this->map[$sid];
            $orig[$this->childName] = [];
            $nodes[$sid] = $orig; // 浅拷贝
        }

        // 5) 组装：父也在集合内，则挂到父children；否则视作根
        $roots = [];
        foreach ($nodes as $id => $item) {
            $pid = $item[$this->pidName] ?? null;
            // 父在集合内且不是自指
            if ($pid !== null && $pid !== $id && isset($nodes[(string)$pid])) {
                $parent = &$nodes[(string)$pid];
                $parent[$this->childName][] = $item;
                unset($parent); // 释放引用
            } else {
                // 父不在集合，或父等于rootPid，或不存在 => 视为根
                $roots[] = $item;
            }
        }

        return $roots;
    }

    /**
     * 按指定ID集合构造子树（只包含自己和所有子级，不补全父级，这个会单独返回子级）
     *
     * @param string|array $ids  "1,2,3" 或 [1,2,3]
     * @return array 由若干棵树组成的数组
     */
    public function getSubtreesByIds($ids): array
    {
        $ids = is_array($ids)
            ? array_values(array_filter($ids, static fn($v) => $v !== '' && $v !== null))
            : array_values(array_filter(array_map('trim', explode(',', (string)$ids)), 'strlen'));

        if (!$ids) return [];

        // 先构造完整森林
        $forest = $this->getTrees();

        // 递归函数：找到目标id的节点（含子）
        $findNode = function($trees, $id) use (&$findNode) {
            foreach ($trees as $node) {
                if ($node[$this->mapName] == $id) {
                    return $node;
                }
                if (!empty($node[$this->childName])) {
                    $found = $findNode($node[$this->childName], $id);
                    if ($found !== null) {
                        return $found;
                    }
                }
            }
            return null;
        };

        $result = [];
        foreach ($ids as $id) {
            $node = $findNode($forest, $id);
            if ($node !== null) {
                $result[] = $node;
            }
        }

        return $result;
    }

    /**
     * 根据传入ID集合构造子树（只保留顶层ID，不单独返回其子级ID）
     *
     * @param string|array $ids  "1,2,3" 或 [1,2,3]
     * @return array
     */
    public function getTopSubtrees($ids): array
    {
        $ids = is_array($ids)
            ? array_values(array_filter($ids, static fn($v) => $v !== '' && $v !== null))
            : array_values(array_filter(array_map('trim', explode(',', (string)$ids)), 'strlen'));

        if (!$ids) return [];

        // 去重
        $ids = array_unique($ids);

        // 先构造完整森林
        $forest = $this->getTrees();

        // 找节点的递归函数
        $findNode = function($trees, $id) use (&$findNode) {
            foreach ($trees as $node) {
                if ($node[$this->mapName] == $id) {
                    return $node;
                }
                if (!empty($node[$this->childName])) {
                    $found = $findNode($node[$this->childName], $id);
                    if ($found !== null) {
                        return $found;
                    }
                }
            }
            return null;
        };

        // 过滤掉“已经是别人子节点”的ID，只保留顶层
        $allChildren = [];
        foreach ($ids as $id) {
            $childIds = $this->getChildIds($id, false); // 拿到所有子ID（不含自己）
            foreach ($childIds as $cid) {
                $allChildren[] = (string)$cid;
            }
        }
        $allChildren = array_unique($allChildren);

        $topIds = array_diff($ids, $allChildren);

        // 返回顶层ID对应的子树
        $result = [];
        foreach ($topIds as $id) {
            $node = $findNode($forest, $id);
            if ($node !== null) {
                $result[] = $node;
            }
        }

        return $result;
    }

}
