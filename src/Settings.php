<?php

class Typembed_Settings
{
    public static function fields()
    {
        $toggle = array('0' => '关闭', '1' => '开启');

        return array(
            'layout' => array('播放器布局', 'responsive', array('responsive' => '响应式', 'fixed' => '固定尺寸'), '固定尺寸使用下方宽高。响应式默认 16:9，桌面宽高均为纯数字时按这两个数字计算比例。'),
            'width' => array('桌面宽度', '100%', null, '例如 800、800px 或 100%。'),
            'height' => array('桌面高度', '500px', null, '固定尺寸及自定义比例模式使用。'),
            'mobile_width' => array('移动端宽度', '100%', null, '视口宽度不超过 768px 时使用。'),
            'mobile_height' => array('移动端高度', '250px', null, '固定尺寸使用此高度，自定义比例模式下作为高度上限。'),
            'jump_play' => array('源站播放', '0', $toggle, '开启后点击播放按钮进入媒体源站。'),
            'tips_status' => array('播放提示', '0', $toggle, '开启后在播放器或源站播放按钮下方显示相应设备的提示。'),
            'tips_content' => array('桌面提示', '', null, '可选。点击提示可以打开源站。'),
            'tips_content_mobile' => array('移动端提示', '', null, '可选。视口宽度不超过 768px 时显示。'),
            'youtube_nocookie' => array('YouTube 隐私增强模式', '0', $toggle, '开启后使用 youtube-nocookie.com。'),
        );
    }

    public static function normalize($stored, $cms)
    {
        $stored = is_array($stored) ? $stored : array();
        if ($cms === 'wordpress') {
            foreach (array('mobile_width' => 'width_mobile', 'mobile_height' => 'height_mobile') as $key => $old) {
                if (!isset($stored[$key]) && isset($stored[$old])) {
                    $stored[$key] = $stored[$old];
                }
            }
        }

        $fields = self::fields();
        $settings = array();
        foreach ($fields as $key => $field) {
            $settings[$key] = isset($stored[$key]) && is_scalar($stored[$key]) ? trim((string) $stored[$key]) : $field[1];
        }

        foreach (array('jump_play', 'tips_status', 'youtube_nocookie') as $key) {
            $settings[$key] = $settings[$key] === '1' ? '1' : '0';
        }
        foreach (array('width', 'height', 'mobile_width', 'mobile_height') as $key) {
            if (!self::isDimension($settings[$key])) {
                $settings[$key] = $fields[$key][1];
            } elseif (strtolower($settings[$key]) === 'auto') {
                $settings[$key] = 'auto';
            }
        }

        if (!in_array($settings['layout'], array('responsive', 'fixed'), true) || !isset($stored['layout'])) {
            if ($cms === 'wordpress') {
                $settings['layout'] = isset($stored['response']) && (string) $stored['response'] === '0'
                    ? 'fixed' : 'responsive';
            } elseif ((isset($stored['width']) || isset($stored['height'])) && self::customAspectRatio($settings) === null) {
                $settings['layout'] = 'fixed';
                $width = $settings['width'];
                $mobile = $settings['mobile_width'];
                if ($width !== 'auto' && $mobile !== 'auto' && $width !== $mobile) {
                    $settings['mobile_width'] = 'min(' . self::cssLength($width) . ', ' . self::cssLength($mobile) . ')';
                } elseif ($mobile === 'auto') {
                    $settings['mobile_width'] = $width;
                }
            } else {
                $settings['layout'] = 'responsive';
            }
        }
        return $settings;
    }

    public static function customAspectRatio($settings)
    {
        $width = $settings['width'];
        $height = $settings['height'];
        return is_numeric($width) && is_numeric($height) && $width > 0 && $height > 0
            ? $width . '/' . $height : null;
    }

    public static function cssLength($value)
    {
        return is_numeric($value) ? $value . 'px' : $value;
    }

    private static function isDimension($value)
    {
        $unit = 'px|em|rem|ex|ch|in|cm|mm|q|pt|pc|lh|rlh|[sld]?v(?:w|h|min|max)';
        $functions = 'calc|min|max|clamp';
        return preg_match('/^(?:\d+(?:\.\d+)?(?:%|' . $unit . ')?|auto)$/iD', $value)
            || preg_match('/^(?:' . $functions . ')\((?:' . $functions . '|' . $unit . '|[0-9.%+*\/(), \-])+\)$/iD', $value);
    }
}
