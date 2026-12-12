<?php
namespace TypechoPlugin\Typembed;

use Typecho\Plugin\PluginInterface;
use Typecho\Plugin\Exception;
use Typecho\Common;
use Typecho\Db;
use Typecho\Widget;
use Typecho\Widget\Helper\Form;
use Typecho\Widget\Helper\Form\Element\Text;
use Typecho\Widget\Helper\Form\Element\Radio;
use Typecho\Widget\Helper\Form\Element\Checkbox;
use Typecho\Widget\Helper\Form\Element\Hidden;
use Typecho\Widget\Helper\Layout;
use Widget\Archive;
use Widget\Options;
use Widget\Plugins\Edit;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    throw new Exception('__TYPECHO_ROOT_DIR__ is not defined');
}
/**
 * Typembed 视频播放插件
 *
 * @package Typembed
 * @author Fengzi
 * @version 3.0.0
 * @license GPL-2.0-or-later
 * @dependence 1.2.0-*
 * @link https://7yper.com/3636
 */
class Plugin implements PluginInterface{

    /**
     * 激活插件方法,如果激活失败,直接抛出异常
     *
     * @access public
     * @return void
     * @throws Exception
     */
    public static function activate(){
        \Typecho\Plugin::factory('Widget_Abstract_Contents')->contentEx = array(__CLASS__, 'parse');
        \Typecho\Plugin::factory('Widget_Abstract_Contents')->excerptEx = array(__CLASS__, 'parse');
    }

    public static function parse($content, $widget, $lastResult){
        $content = empty($lastResult) ? $content : $lastResult;
        if ($widget instanceof Archive){
            $content = preg_replace_callback(
                '~<p>\s*(?<anchor><a\b[^>]*>\s*)?(?<video_url>https?://[^\s<>"\']+)\s*(?(anchor)</a>\s*)</p>~i',
                array(__CLASS__, 'parseCallback'),
                $content
            );
        }
        return $content;
    }

    public static function parseCallback($matches){
        require_once __DIR__ . '/src/Resolver.php';
        require_once __DIR__ . '/src/Player.php';
        $url = html_entity_decode($matches['video_url'], ENT_QUOTES, 'UTF-8');
        $settings = self::settings();
        $media = \Typembed_Resolver::resolve($url, 'typecho', $settings, Options::alloc()->siteUrl);
        if ($media !== null) {
            // Older Typecho NetEase embeds kept the desktop width cap on mobile.
            if ($media['provider'] === 'music163' && !in_array('music163', $settings['source_providers'], true)) {
                $settings['mobile_width'] = $settings['width'] === 'auto' ? '100%' : $settings['width'];
            }
            return \Typembed_Player::render($media, $url, $settings, false, self::locale());
        }
        if (!empty($matches['anchor'])) {
            return $matches[0];
        }
        $source = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
        return '<p><a href="' . $source . '">' . $source . '</a></p>';
    }

    private static function storedOptions(){
        try {
            return Widget::widget('Widget_Options')->plugin('Typembed');
        } catch (Exception $e) {
            return null;
        }
    }

    private static function settings(){
        require_once __DIR__ . '/src/Settings.php';
        $options = self::storedOptions();
        $stored = is_callable(array($options, 'toArray')) ? $options->toArray() : (array) $options;
        return \Typembed_Settings::normalize($stored, 'typecho');
    }

    private static function locale(){
        return \Typembed_Messages::typechoLocale(Options::alloc()->lang);
    }

    /**
     * 禁用插件方法,如果禁用失败,直接抛出异常
     *
     * @static
     * @access public
     * @return void
     * @throws Exception
     */
    public static function deactivate(){}

    /**
     * 获取插件配置面板
     *
     * @access public
     * @param Form $form 配置面板
     * @return void
     */
    public static function config(Form $form){
        $settings = self::settings();
        $options = self::storedOptions();
        if ($options !== null) {
            // Typecho overlays stored values after this callback. Use the mapped
            // values on the in-memory config object without writing to the DB.
            $options->setDefault($settings, true);
        }
        $locale = self::locale();
        foreach (\Typembed_Settings::localizedFields($locale) as $key => $field) {
            list($label, , $choices, $description) = $field;
            $value = $settings[$key];
            if ($key === 'source_providers') {
                $form->addInput(new Hidden('source_providers_present', null, '1', ''));
                $input = new class($key, $choices, $value, $label, $description) extends Checkbox {
                    public function multiline(): Layout
                    {
                        return parent::multiline()->setAttribute('style', 'display:inline-flex;align-items:center;white-space:nowrap');
                    }
                };
            } elseif ($choices === null) {
                $input = new Text($key, null, $value, $label, $description);
            } else {
                $input = new Radio($key, $choices, $value, $label, $description);
                $input->addRule('enum', \Typembed_Messages::text('invalid_setting', $locale), array_keys($choices));
            }
            $form->addInput($input);
        }
        // Typecho 1.2 expects all saved fields to exist until the next save.
        if ($options !== null) {
            foreach (array('typembed_code', 'jump_play') as $legacyKey) {
                if (array_key_exists($legacyKey, $options->toArray())) {
                    $form->addInput(new Hidden($legacyKey, null, '', ''));
                }
            }
        }
    }

    public static function configHandle(array $submitted, bool $isInit){
        $current = self::settings();
        foreach ($current as $key => $value) {
            if ($key !== 'source_providers' && isset($submitted[$key]) && is_scalar($submitted[$key])) {
                $current[$key] = $submitted[$key];
            }
        }
        $source = \Typembed_Settings::submittedSourceProviders($submitted);
        if ($source !== null) {
            $current['source_providers'] = $source;
        }
        $settings = \Typembed_Settings::normalize($current, 'typecho');
        $db = Db::get();
        $name = 'plugin:Typembed';
        $row = $db->fetchRow($db->select()->from('table.options')->where('name = ?', $name)->where('user = ?', 0));
        if (!$row) {
            Edit::configPlugin('Typembed', $settings);
            return;
        }

        // Typecho's native option encoding changed from PHP serialization to JSON in 1.3.
        $value = version_compare(Common::VERSION, '1.3.0', '<') ? serialize($settings) : json_encode($settings);
        if ($value === false) {
            throw new Exception(\Typembed_Messages::text('save_error', self::locale()));
        }
        $db->query($db->update('table.options')->rows(array('value' => $value))->where('name = ?', $name)->where('user = ?', 0));
    }

    /**
     * 个人用户的配置面板
     *
     * @access public
     * @param Form $form
     * @return void
     */
    public static function personalConfig(Form $form){}
}
