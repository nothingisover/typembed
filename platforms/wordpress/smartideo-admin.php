<?php

class smartideo_admin
{
    public function __construct()
    {
        if (!current_user_can('update_core')) {
            echo '<p>没有权限！</p>';
            return;
        }

        $stored = get_option('smartideo_option');
        $stored = is_array($stored) ? $stored : array();
        $fields = Typembed_Settings::fields();
        $current = Typembed_Settings::normalize($stored, 'wordpress');
        if (isset($_POST['smartideo_submit']) && $_POST['smartideo_submit'] === '保存') {
            if (empty($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'])) {
                echo '<p>保存失败，请重试！</p>';
                return;
            }

            $changed = array();
            foreach ($fields as $key => $field) {
                if (!isset($_POST[$key]) || !is_string($_POST[$key])) {
                    continue;
                }
                $value = stripslashes($_POST[$key]);
                if ($key !== 'tips_content' && $key !== 'tips_content_mobile') {
                    $value = sanitize_text_field($value);
                }
                if ($field[2] === null || array_key_exists($value, $field[2])) {
                    $changed[$key] = $value;
                }
            }

            $current = Typembed_Settings::normalize(array_merge($current, $changed), 'wordpress');
            update_option('smartideo_option', $current);
        }

        echo '<div class="wrap"><h1>Typembed 设置</h1><form action="" method="post">'
            . '<input type="hidden" name="nonce" value="' . esc_attr(wp_create_nonce()) . '" />'
            . '<table class="form-table" role="presentation"><tbody>';
        foreach ($fields as $key => $field) {
            list($label, , $choices, $description) = $field;
            $id = 'typembed-' . $key;
            echo '<tr><th scope="row"><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label></th><td>';
            if ($choices === null) {
                echo '<input type="text" class="regular-text" id="' . esc_attr($id)
                    . '" name="' . esc_attr($key) . '" value="' . esc_attr($current[$key]) . '" />';
            } else {
                echo '<select id="' . esc_attr($id) . '" name="' . esc_attr($key) . '">';
                foreach ($choices as $value => $choice) {
                    echo '<option value="' . esc_attr($value) . '"'
                        . selected($current[$key], (string) $value, false) . '>' . esc_html($choice) . '</option>';
                }
                echo '</select>';
            }
            echo '<p class="description">' . esc_html($description) . '</p></td></tr>';
        }
        echo '</tbody></table><p class="submit"><input type="submit" name="smartideo_submit" value="保存"'
            . ' class="button button-primary" /></p></form></div>';
    }
}
