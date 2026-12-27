<?php
/**
 * Premium activation paid in USDT on Tron or DOGE on BNB Smart Chain.
 *
 * @package MegaO
 */

if (!defined('ABSPATH')) {
    exit;
}

class MegaO_License
{
    public const OPTION = 'megao_license';
    public const INVOICE_OPTION = 'megao_license_invoice';
    public const USED_OPTION = 'megao_license_used';
    public const WALLET = 'TMqUY6x1kUetS8BvH7WApNWG3uZhvNLW36';
    public const ASSET = 'USDT';
    public const NETWORK = 'Tron(TRC20) TRX';
    public const USDT_CONTRACT = 'TR7NHqjeKQxGTCi8q8ZY4pL8otSzgjLj6t';
    public const DOGE_WALLET = '0x7f77f7c060f74f8977aff5e3f0ca481c807342ac';
    public const DOGE_ASSET = 'DOGE';
    public const DOGE_NETWORK = 'BNB Smart Chain (BEP20) BSC';
    public const DOGE_CONTRACT = '0xbA2aE424d960c26247Dd6c32edC70B295c744C43';
    public const DOGE_DECIMALS = 8;
    public const PRICE_USD = 100;
    public const WARNING = 'Check the currency, network, and address before you send. A mismatch can permanently lose the funds.';

    private const TRANSFER_TOPIC = 'ddf252ad1be2c89b69c2b068fc378daa952ba7f163c4a11628f55a4df523b3ef';

    public static function features(): array
    {
        return [
            'titles' => __('Search titles and descriptions', 'megao'),
            'schema' => __('Product structured data', 'megao'),
            'redirects' => __('Redirects', 'megao'),
            'audit' => __('Catalog health audit', 'megao'),
            'social' => __('Social previews', 'megao'),
        ];
    }

    public static function allows(string $feature): bool
    {
        return self::is_active() && isset(self::features()[$feature]);
    }

    public static function is_active(): bool
    {
        $stored = get_option(self::OPTION, []);
        if (!is_array($stored)) {
            return false;
        }
        $txid = self::normalize_txid((string) ($stored['txid'] ?? ''));
        $asset = (string) ($stored['asset'] ?? '');
        $wallet = (string) ($stored['wallet'] ?? '');
        $wallet_ok = ($asset === self::ASSET && $wallet === self::WALLET)
            || ($asset === self::DOGE_ASSET && strtolower($wallet) === strtolower(self::DOGE_WALLET));
        return ($stored['active'] ?? '') === '1'
            && $txid !== ''
            && $wallet_ok
            && self::paid_until($stored) > time();
    }

    public static function paid_until(array $stored): int
    {
        $expires = (int) ($stored['expires_at'] ?? 0);
        if ($expires > 0) {
            return $expires;
        }
        $activated = (int) ($stored['activated_at'] ?? 0);
        $year = defined('YEAR_IN_SECONDS') ? YEAR_IN_SECONDS : 31536000;
        return $activated > 0 ? $activated + $year : 0;
    }

    public static function public_state(): array
    {
        $invoice = self::ensure_invoice();
        $stored = get_option(self::OPTION, []);
        if (!is_array($stored)) {
            $stored = [];
        }
        $active = self::is_active();
        $renewing = $active && self::invoice_open($invoice);
        $show_payment = !$active || $renewing;
        return [
            'active' => $active,
            'renewing' => $renewing,
            'annual' => true,
            'price_usd' => self::PRICE_USD,
            'asset' => $active ? (string) ($stored['asset'] ?? '') : self::ASSET,
            'network' => $active ? (string) ($stored['network'] ?? '') : self::NETWORK,
            'wallet' => $active ? (string) ($stored['wallet'] ?? '') : self::WALLET,
            'warning' => self::WARNING,
            'amount' => $show_payment ? (string) ($invoice['amount'] ?? '') : (string) ($stored['amount'] ?? ''),
            'expires_at' => (int) ($invoice['expires_at'] ?? 0),
            'paid_until' => self::paid_until($stored),
            'created_at' => (int) ($invoice['created_at'] ?? 0),
            'txid' => (string) ($stored['txid'] ?? ''),
            'activated_at' => (int) ($stored['activated_at'] ?? 0),
            'features' => self::features(),
            'methods' => self::methods($show_payment ? $invoice : []),
        ];
    }

    public static function methods(array $invoice = []): array
    {
        return [
            [
                'id' => 'usdt',
                'asset' => self::ASSET,
                'network' => self::NETWORK,
                'wallet' => self::WALLET,
                'amount' => (string) ($invoice['amount'] ?? ''),
                'unit' => self::ASSET,
                'ready' => true,
                'note' => __('Send USDT on the Tron network only.', 'megao'),
            ],
            [
                'id' => 'doge',
                'asset' => self::DOGE_ASSET,
                'network' => self::DOGE_NETWORK,
                'wallet' => self::DOGE_WALLET,
                'amount' => (string) ($invoice['doge_amount'] ?? ''),
                'rate' => (string) ($invoice['doge_rate'] ?? ''),
                'unit' => self::DOGE_ASSET,
                'ready' => (string) ($invoice['doge_amount'] ?? '') !== '',
                'note' => __('Send DOGE on BNB Smart Chain only. Native Dogecoin does not arrive at this address.', 'megao'),
            ],
        ];
    }

    public static function ensure_invoice(): array
    {
        $invoice = get_option(self::INVOICE_OPTION, []);
        if (self::is_active() && !(is_array($invoice) && self::invoice_open($invoice))) {
            return [];
        }
        if (is_array($invoice) && self::invoice_open($invoice)) {
            if ((string) ($invoice['doge_amount'] ?? '') === '') {
                $invoice = self::attach_doge_quote($invoice);
                update_option(self::INVOICE_OPTION, $invoice, false);
            }
            return $invoice;
        }
        return self::create_invoice();
    }

    public static function create_invoice(): array
    {
        $millis = function_exists('wp_rand') ? wp_rand(1, 999) : random_int(1, 999);
        $invoice = [
            'amount' => number_format(self::PRICE_USD + ($millis / 1000), 3, '.', ''),
            'created_at' => time(),
            'expires_at' => time() + (2 * DAY_IN_SECONDS),
            'doge_amount' => '',
            'doge_rate' => '',
        ];
        $invoice = self::attach_doge_quote($invoice);
        update_option(self::INVOICE_OPTION, $invoice, false);
        return $invoice;
    }

    /**
     * @return array|WP_Error
     */
    public static function check(string $txid = '', string $method = '')
    {
        $pending = get_option(self::INVOICE_OPTION, []);
        if (self::is_active() && !(is_array($pending) && self::invoice_open($pending))) {
            return self::public_state();
        }
        $invoice = self::ensure_invoice();
        if (!self::invoice_open($invoice)) {
            return new WP_Error('megao_invoice_expired', 'This payment amount has expired. Create a new amount and send again.');
        }

        $method = sanitize_key($method);
        $raw_txid = strtolower(trim($txid));
        $normalized = $raw_txid === '' ? '' : self::normalize_txid($raw_txid);
        if ($raw_txid !== '' && $normalized === '') {
            return new WP_Error('megao_txid', 'The transaction id is not valid.');
        }
        if ($method !== 'usdt' && $method !== 'doge') {
            $method = strpos($raw_txid, '0x') === 0 ? 'doge' : '';
        }

        $match = null;
        if ($method === 'doge' || ($method === '' && $normalized !== '' && strpos($raw_txid, '0x') === 0)) {
            $match = $normalized !== '' ? self::match_doge_txid($normalized, $invoice) : self::scan_doge($invoice);
        } elseif ($method === 'usdt' || $normalized !== '') {
            $match = $normalized !== '' ? self::match_txid($normalized, $invoice) : self::scan_wallet($invoice);
        } else {
            $match = self::scan_wallet($invoice);
            if ($match === null) {
                $match = self::scan_doge($invoice);
            }
        }

        if (is_wp_error($match)) {
            return $match;
        }
        if ($match === null) {
            return new WP_Error('megao_unpaid', 'The USDT or DOGE transfer for this store amount is not visible yet. Check again in a few minutes.');
        }

        $used = get_option(self::USED_OPTION, []);
        if (!is_array($used)) {
            $used = [];
        }
        if (in_array($match['txid'], $used, true)) {
            return new WP_Error('megao_used', 'This transaction was already used to activate a license.');
        }
        $used[] = $match['txid'];
        update_option(self::USED_OPTION, array_slice($used, -300), false);
        $previous = get_option(self::OPTION, []);
        if (!is_array($previous)) {
            $previous = [];
        }
        $base = max(time(), self::paid_until($previous));
        update_option(self::OPTION, [
            'active' => '1',
            'txid' => $match['txid'],
            'amount' => $match['amount'],
            'asset' => $match['asset'],
            'network' => $match['network'],
            'wallet' => $match['wallet'],
            'from' => $match['from'],
            'activated_at' => (int) ($previous['activated_at'] ?? 0) > 0 ? (int) $previous['activated_at'] : time(),
            'renewed_at' => time(),
            'expires_at' => $base + YEAR_IN_SECONDS,
        ], false);
        delete_option(self::INVOICE_OPTION);
        return self::public_state();
    }

    public static function is_valid_tron_address(string $address): bool
    {
        $decoded = self::base58_decode($address);
        if (strlen($decoded) !== 25 || ord($decoded[0]) !== 0x41) {
            return false;
        }
        $payload = substr($decoded, 0, 21);
        $checksum = substr($decoded, 21, 4);
        $hash = hash('sha256', hash('sha256', $payload, true), true);
        return hash_equals(substr($hash, 0, 4), $checksum);
    }

    public static function is_valid_evm_address(string $address): bool
    {
        return preg_match('/^0x[a-fA-F0-9]{40}$/', $address) === 1;
    }

    public static function address_hex(string $address): string
    {
        $decoded = self::base58_decode($address);
        if (strlen($decoded) < 21) {
            return '';
        }
        return bin2hex(substr($decoded, 0, 21));
    }

    public static function normalize_txid(string $txid): string
    {
        $txid = strtolower(trim($txid));
        if (strpos($txid, '0x') === 0) {
            $txid = substr($txid, 2);
        }
        return preg_match('/^[a-f0-9]{64}$/', $txid) === 1 ? $txid : '';
    }

    private static function invoice_open(array $invoice): bool
    {
        $amount = (string) ($invoice['amount'] ?? '');
        $expires = (int) ($invoice['expires_at'] ?? 0);
        return preg_match('/^100\.\d{3}$/', $amount) === 1 && $expires > time();
    }

    private static function attach_doge_quote(array $invoice): array
    {
        $quote = self::quote_doge((string) ($invoice['amount'] ?? ''));
        if (is_wp_error($quote)) {
            return $invoice;
        }
        $invoice['doge_amount'] = $quote['amount'];
        $invoice['doge_rate'] = $quote['rate'];
        return $invoice;
    }

    /**
     * @return array|WP_Error
     */
    private static function quote_doge(string $usd)
    {
        $rate = self::doge_usd_rate();
        if (is_wp_error($rate)) {
            return $rate;
        }
        $amount = ((float) $usd) / $rate;
        if ($amount <= 0) {
            return new WP_Error('megao_rate', 'The DOGE rate could not be read.');
        }
        $rounded = ceil(($amount * 1000000) - 0.0000001) / 1000000;
        return [
            'rate' => number_format($rate, 8, '.', ''),
            'amount' => number_format($rounded, 6, '.', ''),
        ];
    }

    /**
     * @return float|WP_Error
     */
    private static function doge_usd_rate()
    {
        $cached = get_transient('megao_doge_usd');
        if (is_numeric($cached) && (float) $cached > 0) {
            return (float) $cached;
        }
        $sources = [
            'https://api.coingecko.com/api/v3/simple/price?ids=dogecoin&vs_currencies=usd',
            'https://api.binance.com/api/v3/ticker/price?symbol=DOGEUSDT',
        ];
        foreach ($sources as $url) {
            $data = self::http_get($url, 'The DOGE rate could not be read.');
            if (is_wp_error($data)) {
                continue;
            }
            $rate = 0.0;
            if (isset($data['dogecoin']['usd'])) {
                $rate = (float) $data['dogecoin']['usd'];
            } elseif (isset($data['price'])) {
                $rate = (float) $data['price'];
            }
            if ($rate > 0) {
                set_transient('megao_doge_usd', $rate, 10 * MINUTE_IN_SECONDS);
                return $rate;
            }
        }
        return new WP_Error('megao_rate', 'The DOGE rate could not be read. Create a new amount shortly.');
    }

    /**
     * @return array|WP_Error|null
     */
    private static function match_txid(string $txid, array $invoice)
    {
        $info = self::tron_post('https://api.trongrid.io/wallet/gettransactioninfobyid', ['value' => $txid]);
        if (is_wp_error($info)) {
            return $info;
        }
        if (empty($info['id']) || empty($info['blockNumber'])) {
            return new WP_Error('megao_pending', 'The transaction is not confirmed on the network yet.');
        }
        if (($info['receipt']['result'] ?? '') !== 'SUCCESS') {
            return new WP_Error('megao_failed', 'This transaction failed on the network.');
        }
        $tx = self::tron_post('https://api.trongrid.io/wallet/gettransactionbyid', ['value' => $txid]);
        if (is_wp_error($tx)) {
            return $tx;
        }
        $timestamp = (int) ($tx['raw_data']['timestamp'] ?? 0);
        if ($timestamp > 0 && $timestamp < (((int) $invoice['created_at'] - 120) * 1000)) {
            return new WP_Error('megao_old', 'This transaction was recorded before the payment amount was created.');
        }
        $wallet_hex = substr(self::address_hex(self::WALLET), 2);
        $contract_hex = substr(self::address_hex(self::USDT_CONTRACT), 2);
        $expected = self::token_units((string) $invoice['amount'], 6);
        foreach ((array) ($info['log'] ?? []) as $log) {
            if (!is_array($log)) {
                continue;
            }
            $contract = strtolower((string) ($log['address'] ?? ''));
            if (strpos($contract, '41') === 0) {
                $contract = substr($contract, 2);
            }
            $topics = array_map('strtolower', (array) ($log['topics'] ?? []));
            if ($contract !== $contract_hex || ($topics[0] ?? '') !== self::TRANSFER_TOPIC || count($topics) < 3) {
                continue;
            }
            $to = substr($topics[2], -40);
            $units = self::hex_units((string) ($log['data'] ?? ''));
            if ($to === $wallet_hex && $units === $expected) {
                return self::match_row($txid, (string) $invoice['amount'], self::ASSET, self::NETWORK, self::WALLET, '');
            }
        }
        return new WP_Error('megao_mismatch', 'This transaction is not the announced USDT amount sent to the MegaO address.');
    }

    /**
     * @return array|WP_Error|null
     */
    private static function scan_wallet(array $invoice)
    {
        $url = 'https://api.trongrid.io/v1/accounts/' . rawurlencode(self::WALLET)
            . '/transactions/trc20?only_to=true&limit=200&contract_address=' . rawurlencode(self::USDT_CONTRACT);
        $response = self::tron_get($url);
        if (is_wp_error($response)) {
            return $response;
        }
        $expected = self::token_units((string) $invoice['amount'], 6);
        $min_time = ((int) $invoice['created_at'] - 120) * 1000;
        foreach ((array) ($response['data'] ?? []) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $txid = self::normalize_txid((string) ($row['transaction_id'] ?? ''));
            $to = (string) ($row['to'] ?? '');
            $contract = (string) ($row['token_info']['address'] ?? '');
            $time = (int) ($row['block_timestamp'] ?? 0);
            $units = (string) ($row['value'] ?? '');
            if ($to !== self::WALLET || $contract !== self::USDT_CONTRACT || $time < $min_time || $txid === '') {
                continue;
            }
            if ($units !== $expected) {
                continue;
            }
            $confirmed = self::match_txid($txid, $invoice);
            if (!is_wp_error($confirmed) && is_array($confirmed)) {
                $confirmed['from'] = (string) ($row['from'] ?? '');
                return $confirmed;
            }
        }
        return null;
    }

    /**
     * @return array|WP_Error|null
     */
    private static function match_doge_txid(string $txid, array $invoice)
    {
        $amount = (string) ($invoice['doge_amount'] ?? '');
        if ($amount === '') {
            return new WP_Error('megao_rate', 'The DOGE amount is not ready yet. Create a new amount.');
        }
        $receipt = self::bsc_rpc('eth_getTransactionReceipt', ['0x' . $txid]);
        if (is_wp_error($receipt)) {
            return $receipt;
        }
        if (!is_array($receipt) || empty($receipt['blockNumber'])) {
            return new WP_Error('megao_pending', 'The DOGE transaction is not confirmed on the network yet.');
        }
        if (strtolower((string) ($receipt['status'] ?? '')) !== '0x1') {
            return new WP_Error('megao_failed', 'This DOGE transaction failed on the network.');
        }
        $block = self::bsc_rpc('eth_getBlockByNumber', [(string) $receipt['blockNumber'], false]);
        if (is_wp_error($block)) {
            return $block;
        }
        $timestamp = hexdec((string) ($block['timestamp'] ?? '0'));
        if ($timestamp > 0 && $timestamp < ((int) $invoice['created_at'] - 120)) {
            return new WP_Error('megao_old', 'This transaction was recorded before the payment amount was created.');
        }
        $expected = self::token_units($amount, self::DOGE_DECIMALS);
        $wallet = strtolower(substr(self::DOGE_WALLET, 2));
        $contract = strtolower(self::DOGE_CONTRACT);
        foreach ((array) ($receipt['logs'] ?? []) as $log) {
            if (!is_array($log)) {
                continue;
            }
            $topics = array_map('strtolower', (array) ($log['topics'] ?? []));
            if (strtolower((string) ($log['address'] ?? '')) !== $contract) {
                continue;
            }
            if (($topics[0] ?? '') !== '0x' . self::TRANSFER_TOPIC || count($topics) < 3) {
                continue;
            }
            $to = substr($topics[2], -40);
            $units = self::hex_units((string) ($log['data'] ?? ''));
            if ($to === $wallet && $units === $expected) {
                return self::match_row($txid, $amount, self::DOGE_ASSET, self::DOGE_NETWORK, self::DOGE_WALLET, '');
            }
        }
        return new WP_Error('megao_mismatch', 'This transaction is not the announced DOGE amount sent to the MegaO address.');
    }

    /**
     * @return array|WP_Error|null
     */
    private static function scan_doge(array $invoice)
    {
        $amount = (string) ($invoice['doge_amount'] ?? '');
        if ($amount === '') {
            return null;
        }
        $latest_hex = self::bsc_rpc('eth_blockNumber', []);
        if (is_wp_error($latest_hex) || !is_string($latest_hex)) {
            return is_wp_error($latest_hex) ? $latest_hex : new WP_Error('megao_chain', 'The BSC block number could not be read.');
        }
        $latest = hexdec($latest_hex);
        $age = max(0, time() - ((int) $invoice['created_at'] - 120));
        $from = max(0, $latest - (int) ceil($age / 3) - 200);
        $expected = self::token_units($amount, self::DOGE_DECIMALS);
        $topic_to = '0x' . str_pad(strtolower(substr(self::DOGE_WALLET, 2)), 64, '0', STR_PAD_LEFT);
        for ($start = $from; $start <= $latest; $start += 3000) {
            $end = min($latest, $start + 2999);
            $logs = self::bsc_rpc('eth_getLogs', [[
                'fromBlock' => '0x' . dechex($start),
                'toBlock' => '0x' . dechex($end),
                'address' => self::DOGE_CONTRACT,
                'topics' => ['0x' . self::TRANSFER_TOPIC, null, $topic_to],
            ]]);
            if (is_wp_error($logs) || !is_array($logs)) {
                return is_wp_error($logs) ? $logs : null;
            }
            foreach ($logs as $log) {
                if (!is_array($log)) {
                    continue;
                }
                $txid = self::normalize_txid((string) ($log['transactionHash'] ?? ''));
                $units = self::hex_units((string) ($log['data'] ?? ''));
                if ($txid === '' || $units !== $expected) {
                    continue;
                }
                $confirmed = self::match_doge_txid($txid, $invoice);
                if (!is_wp_error($confirmed) && is_array($confirmed)) {
                    return $confirmed;
                }
            }
        }
        return null;
    }

    private static function match_row(string $txid, string $amount, string $asset, string $network, string $wallet, string $from): array
    {
        return [
            'txid' => $txid,
            'amount' => $amount,
            'asset' => $asset,
            'network' => $network,
            'wallet' => $wallet,
            'from' => $from,
        ];
    }

    private static function token_units(string $amount, int $decimals): string
    {
        $amount = trim($amount);
        if (!preg_match('/^\d+(?:\.\d+)?$/', $amount)) {
            return '0';
        }
        $parts = explode('.', $amount, 2);
        $whole = ltrim($parts[0], '0');
        $frac = isset($parts[1]) ? $parts[1] : '';
        $frac = substr(str_pad($frac, $decimals, '0'), 0, $decimals);
        $units = ltrim(($whole === '' ? '0' : $whole) . $frac, '0');
        return $units === '' ? '0' : $units;
    }

    private static function hex_units(string $hex): string
    {
        $hex = strtolower(preg_replace('/^0x/', '', $hex) ?? '');
        $hex = ltrim($hex, '0');
        if ($hex === '') {
            return '0';
        }
        $units = '0';
        $len = strlen($hex);
        for ($i = 0; $i < $len; $i++) {
            $units = self::dec_mul_add($units, 16, hexdec($hex[$i]));
        }
        return $units;
    }

    private static function dec_mul_add(string $number, int $mul, int $add): string
    {
        $carry = $add;
        $out = '';
        for ($i = strlen($number) - 1; $i >= 0; $i--) {
            $carry += ((int) $number[$i]) * $mul;
            $out = (string) ($carry % 10) . $out;
            $carry = intdiv($carry, 10);
        }
        while ($carry > 0) {
            $out = (string) ($carry % 10) . $out;
            $carry = intdiv($carry, 10);
        }
        return $out === '' ? '0' : $out;
    }

    /**
     * @return array|WP_Error
     */
    private static function tron_get(string $url)
    {
        return self::http_get($url, 'Could not reach the Tron network. Check again shortly.');
    }

    /**
     * @return array|WP_Error
     */
    private static function tron_post(string $url, array $body)
    {
        $response = wp_remote_post($url, [
            'timeout' => 20,
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ],
            'body' => wp_json_encode($body),
        ]);
        return self::decode_remote($response, 'The Tron network response could not be read. Check again shortly.');
    }

    /**
     * @return mixed|WP_Error
     */
    private static function bsc_rpc(string $method, array $params)
    {
        $endpoints = [
            'https://bsc-dataseed.binance.org',
            'https://bsc-dataseed1.binance.org',
            'https://bsc.publicnode.com',
        ];
        $last = new WP_Error('megao_chain', 'Could not reach the BSC network. Check again shortly.');
        foreach ($endpoints as $url) {
            $response = wp_remote_post($url, [
                'timeout' => 20,
                'headers' => [
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ],
                'body' => wp_json_encode([
                    'jsonrpc' => '2.0',
                    'id' => 1,
                    'method' => $method,
                    'params' => $params,
                ]),
            ]);
            $data = self::decode_remote($response, 'The BSC network response could not be read. Check again shortly.');
            if (is_wp_error($data)) {
                $last = $data;
                continue;
            }
            if (!empty($data['error'])) {
                $last = new WP_Error('megao_chain', 'The BSC network rejected this request. Check again shortly.');
                continue;
            }
            return $data['result'] ?? null;
        }
        return $last;
    }

    /**
     * @return array|WP_Error
     */
    private static function http_get(string $url, string $message)
    {
        $response = wp_remote_get($url, [
            'timeout' => 20,
            'headers' => ['Accept' => 'application/json'],
        ]);
        return self::decode_remote($response, $message);
    }

    /**
     * @param array|WP_Error $response
     * @return array|WP_Error
     */
    private static function decode_remote($response, string $message)
    {
        if (is_wp_error($response)) {
            return new WP_Error('megao_chain', $message);
        }
        $code = (int) wp_remote_retrieve_response_code($response);
        $data = json_decode((string) wp_remote_retrieve_body($response), true);
        if ($code < 200 || $code >= 300 || !is_array($data)) {
            return new WP_Error('megao_chain', $message);
        }
        return $data;
    }

    private static function base58_decode(string $input): string
    {
        $alphabet = '123456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz';
        $bytes = [0];
        $length = strlen($input);
        for ($i = 0; $i < $length; $i++) {
            $char = strpos($alphabet, $input[$i]);
            if ($char === false) {
                return '';
            }
            $carry = $char;
            $count = count($bytes);
            for ($j = 0; $j < $count; $j++) {
                $carry += $bytes[$j] * 58;
                $bytes[$j] = $carry & 0xff;
                $carry >>= 8;
            }
            while ($carry > 0) {
                $bytes[] = $carry & 0xff;
                $carry >>= 8;
            }
        }
        for ($i = 0; $i < $length && $input[$i] === '1'; $i++) {
            $bytes[] = 0;
        }
        $decoded = '';
        for ($i = count($bytes) - 1; $i >= 0; $i--) {
            $decoded .= chr($bytes[$i]);
        }
        return $decoded;
    }
}

