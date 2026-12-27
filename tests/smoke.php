<?php
/**
 * Smoke checks that do not need a WordPress install.
 */

define('ABSPATH', __DIR__);

function untrailingslashit($value)
{
    return rtrim((string) $value, '/\\');
}

function wp_strip_all_tags($text)
{
    return trim(strip_tags((string) $text));
}

require dirname(__DIR__) . '/includes/class-megao-license.php';
require dirname(__DIR__) . '/includes/class-megao-settings.php';
require dirname(__DIR__) . '/includes/class-megao-redirects.php';

$fail = 0;
function megao_assert($ok, $message)
{
    global $fail;
    if ($ok) {
        echo "ok  {$message}\n";
        return;
    }
    $fail++;
    echo "fail  {$message}\n";
}

megao_assert(MegaO_License::PRICE_USD === 100, 'annual price is 100');
megao_assert(MegaO_License::WALLET === 'TMqUY6x1kUetS8BvH7WApNWG3uZhvNLW36', 'usdt wallet');
megao_assert(MegaO_License::DOGE_WALLET === '0x7f77f7c060f74f8977aff5e3f0ca481c807342ac', 'doge wallet');
megao_assert(MegaO_License::is_valid_tron_address(MegaO_License::WALLET), 'tron checksum');
megao_assert(MegaO_License::is_valid_evm_address(MegaO_License::DOGE_WALLET), 'evm address');
megao_assert(MegaO_License::normalize_txid('0x' . str_repeat('ab', 32)) === str_repeat('ab', 32), 'txid');
megao_assert(MegaO_Settings::render_template('%%title%% %%sep%% %%sitename%%', [
    'title' => 'Kettle',
    'sep' => '|',
    'sitename' => 'North Shop',
]) === 'Kettle | North Shop', 'title template');
megao_assert(MegaO_Settings::clip('Short description', 160) === 'Short description', 'short clip');
megao_assert(MegaO_Redirects::normalize_path('Product/Old-Name/') === '/product/old-name', 'redirect path');
megao_assert(is_readable(dirname(__DIR__) . '/languages/megao-fa_IR.mo'), 'persian translation');
megao_assert(is_readable(dirname(__DIR__) . '/languages/megao-ar.mo'), 'arabic translation');
megao_assert(is_readable(dirname(__DIR__) . '/languages/megao-hi_IN.mo'), 'hindi translation');

$robots = file_get_contents(dirname(__DIR__) . '/includes/class-megao-discovery.php');
megao_assert(strpos($robots, 'llms.txt') !== false, 'llms discovery');
megao_assert(strpos(file_get_contents(dirname(__DIR__) . '/includes/class-megao-schema.php'), '%site_url%') === false, 'schema has no unresolved placeholders');

exit($fail === 0 ? 0 : 1);
