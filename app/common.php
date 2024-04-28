<?php

if (!function_exists('get_dotted_str')) {
    /**
     * 获取点分离数据，如 "1.0.0" 的位置 0 是 "1"
     * @param string $data
     * @param int $position
     * @return string
     */
    function get_dotted_str(string $data, int $position)
    {
        return explode('.', $data)[$position];
    }
}

if (!function_exists('set_dotted_str')) {
    /**
     * 设置点分离数据，如 "1.0.0" 的位置 0 是 "1"，在这个位置设置为 "2" 后，$data 变为 "2.0.0"
     * @param string $data
     * @param int $position
     * @param string $value
     */
    function set_dotted_str(string &$data, int $position, string $value)
    {
        $val = explode('.', $data);
        $val[$position] = $value;
        $data = implode('.', $val);
    }
}

if (!function_exists('inc_version')) {
    /**
     * 增加版本号，如 "1.0.3" 在第 1 位上 +1 变为 "1.1.3"，不清除更低版本号的数据
     * @param string $version
     * @param int $position
     */
    function inc_version(string &$version, int $position)
    {
        set_dotted_str($version, $position, get_dotted_str($version, $position) + 1);
    }
}

if (!function_exists('dec_version')) {
    /**
     * 降低版本号，如 "1.5.3" 在第 1 位上 -1 变为 "1.4.3"，不清除更低版本号的数据
     * @param string $version
     * @param int $position
     */
    function dec_version(string &$version, int $position)
    {
        set_dotted_str($version, $position, get_dotted_str($version, $position) - 1);
    }
}

if (!function_exists('get_pure_domain')) {
    /**
     * 获取纯域名，如 "http://www.example.com/a/b/c" 的结果是 "www.example.com"
     * @param string $domain
     * @return string
     */
    function get_pure_domain(string $domain)
    {
        return preg_replace("/\/.*/", '', preg_replace("/^(http:\/\/|https:\/\/)/", '', $domain));
    }
}

if (!function_exists('str_replace_batch')) {
    /**
     * 批量替换字符串
     * 
     * <code>
     * <?php
     * $str = "a=1,b=2,c=3,d=4";
     * $replacement = [
     *     "," => ".",
     *     "=" => ":",
     * ];
     * str_replace_batch($replacement, $str);
     * echo $str;
     * // $str 变为 "a:1.b:2.c:3.d:4"
     * </code>
     * 
     * @param array $replacement
     * @param string $string
     */
    function str_replace_batch(array $replacement, string &$string)
    {
        foreach ($replacement as $pattern => $replace) {
            $string = str_replace($pattern, $replace, $string);
        }
    }
}

if (!function_exists('path_join')) {
    /**
     * 拼接路径
     * 
     * <code>
     * <?php
     * $path = path_join("a/b/c", ["d", "e", "f"]);
     * echo $path;
     * // $path 为 "a/b/c/d/e/f"
     * </code>
     * 
     * @param string $basepath
     * @param array $path
     * @return string
     */
    function path_join(string $basepath, array $path)
    {
        return str_replace(DS . DS, DS, $basepath . DS . implode(DS, $path));
    }
}

if (!function_exists('del_dir')) {
    /**
     * 递归删除目录及里面的文件
     * 
     * <code>
     * <?php
     * del_dir("a/b/c");
     * </code>
     * 
     * @param string $dir
     */
    function del_dir(string $dir)
    {
        if (file_exists($dir)) {
            $dh = opendir($dir);
            while ($file = readdir($dh)) {
                if ($file != "." && $file != "..") {
                    $fullpath = $dir . "/" . $file;
                    if (!is_dir($fullpath)) {
                        unlink($fullpath);
                    } else {
                        del_dir($fullpath);
                    }
                }
            }
            closedir($dh);
            rmdir($dir);
        }
    }
}