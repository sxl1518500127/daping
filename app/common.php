<?php

if (!function_exists('get_dotted_str')) {
    function get_dotted_str(string $data, int $position)
    {
        return explode('.', $data)[$position];
    }
}

if (!function_exists('set_dotted_str')) {
    function set_dotted_str(string &$data, int $position, string $value)
    {
        $val = explode('.', $data);
        $val[$position] = $value;
        $data = implode('.', $val);
    }
}

if (!function_exists('inc_version')) {
    function inc_version(string &$version, int $position)
    {
        set_dotted_str($version, $position, get_dotted_str($version, $position) + 1);
    }
}

if (!function_exists('dec_version')) {
    function dec_version(string &$version, int $position)
    {
        set_dotted_str($version, $position, get_dotted_str($version, $position) - 1);
    }
}

if (!function_exists('get_pure_domain')) {
    function get_pure_domain(string $domain)
    {
        return preg_replace("/\/.*/", '', preg_replace("/^(http:\/\/|https:\/\/)/", '', $domain));
    }
}

if (!function_exists('str_replace_batch')) {
    function str_replace_batch(array $replacement, string &$string)
    {
        foreach ($replacement as $pattern => $replace) {
            $string = str_replace($pattern, $replace, $string);
        }
    }
}

if (!function_exists('del_dir')) {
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