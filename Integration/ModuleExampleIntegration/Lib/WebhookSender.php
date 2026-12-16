<?php

declare(strict_types=1);

/*
 * MikoPBX - free phone system for small business
 * Copyright © 2017-2025 Alexey Portnov and Nikolay Beketov
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License along with this program.
 * If not, see <https://www.gnu.org/licenses/>.
 */

namespace Modules\ModuleExampleIntegration\Lib;

use MikoPBX\Core\System\SystemMessages;
use MikoPBX\Core\System\Util;
use Modules\ModuleExampleIntegration\Models\ModuleExampleIntegration;

/**
 * Delivers one event to the two legs: the local JSON-lines sink and the webhook.
 *
 * Three rules this class exists to show:
 *  - a hard time budget on outbound HTTP (the caller is an AMI event loop);
 *  - only http:// and https:// may leave the box — checked before curl is touched,
 *    and once more inside curl (CURLOPT_PROTOCOLS) with redirects disabled;
 *  - secrets never reach a log: the Bearer token is never logged, the query
 *    string and user:password@ of the URL are redacted.
 */
class WebhookSender
{
    public const CONNECT_TIMEOUT_SECONDS = 1;
    public const TOTAL_TIMEOUT_SECONDS   = 3;

    /** "No URL configured" is logged at most once per this interval. */
    private const NO_URL_LOG_INTERVAL = 300;

    private const LOG_IDENT = 'ModuleExampleIntegration';

    private int $lastNoUrlLogAt = 0;

    /**
     * Writes the event to the sink (if a path is set) and POSTs it to the
     * webhook (if enabled and a URL is set). Never throws.
     *
     * @return array{sink: string, http: string} Human-readable result of each leg
     */
    public function deliver(array $event, ModuleExampleIntegration $settings): array
    {
        $result = ['sink' => 'skipped: no sink path', 'http' => 'skipped: webhook disabled'];

        $sinkPath = trim((string)$settings->sink_path);
        if ($sinkPath !== '') {
            $result['sink'] = $this->writeToSink($event, $sinkPath);
        }

        if ($settings->webhook_enabled === '1') {
            $url = trim((string)$settings->webhook_url);
            if ($url === '') {
                // Empty URL is a valid configuration, not an error.
                $result['http'] = 'skipped: no webhook URL';
                if (time() - $this->lastNoUrlLogAt >= self::NO_URL_LOG_INTERVAL) {
                    $this->lastNoUrlLogAt = time();
                    SystemMessages::sysLogMsg(self::LOG_IDENT, 'Webhook URL is empty, HTTP delivery skipped', LOG_INFO);
                }
            } else {
                $result['http'] = $this->post($event, $url, (string)$settings->webhook_token);
            }
        }

        return $result;
    }

    /**
     * Appends one JSON object per line.
     */
    public function writeToSink(array $event, string $path): string
    {
        $error = self::validateSinkPath($path);
        if ($error !== null) {
            SystemMessages::sysLogMsg(self::LOG_IDENT, "Sink refused: $error", LOG_WARNING);
            return "error: $error";
        }
        Util::mwMkdir(dirname($path));
        $line = json_encode($event, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;
        if (file_put_contents($path, $line, FILE_APPEND | LOCK_EX) === false) {
            SystemMessages::sysLogMsg(self::LOG_IDENT, "Cannot write sink $path", LOG_WARNING);
            return "error: cannot write $path";
        }
        return "written to $path";
    }

    /**
     * POSTs the event as JSON within the time budget.
     */
    public function post(array $event, string $url, string $token): string
    {
        $safeUrl = self::redactUrl($url);
        $error = self::validateUrl($url);
        if ($error !== null) {
            SystemMessages::sysLogMsg(self::LOG_IDENT, "Webhook refused: $error", LOG_WARNING);
            return "error: $error";
        }

        $headers = ['Content-Type: application/json'];
        if ($token !== '') {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST            => true,
            CURLOPT_POSTFIELDS      => json_encode($event, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER      => $headers,
            CURLOPT_RETURNTRANSFER  => true,
            CURLOPT_CONNECTTIMEOUT  => self::CONNECT_TIMEOUT_SECONDS,
            CURLOPT_TIMEOUT         => self::TOTAL_TIMEOUT_SECONDS,
            // A redirect could lead to another scheme or host: do not follow.
            CURLOPT_FOLLOWLOCATION  => false,
            CURLOPT_PROTOCOLS       => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_USERAGENT       => 'MikoPBX-ModuleExampleIntegration',
        ]);
        $body  = curl_exec($ch);
        $code  = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            SystemMessages::sysLogMsg(self::LOG_IDENT, "Webhook $safeUrl failed: $error", LOG_WARNING);
            return "error: $error";
        }
        if ($code < 200 || $code >= 300) {
            SystemMessages::sysLogMsg(self::LOG_IDENT, "Webhook $safeUrl answered HTTP $code", LOG_WARNING);
            return "error: HTTP $code";
        }
        return "HTTP $code from $safeUrl";
    }

    /**
     * @return string|null Error text, or null when the URL may be used
     */
    public static function validateUrl(string $url): ?string
    {
        $parts = parse_url($url);
        if ($parts === false) {
            return 'URL is not valid';
        }
        // Scheme first, so file:///etc/passwd is reported as a scheme problem.
        $scheme = strtolower($parts['scheme'] ?? '');
        if ($scheme !== 'http' && $scheme !== 'https') {
            return "scheme '$scheme' is not allowed, use http or https";
        }
        if (empty($parts['host'])) {
            return 'URL has no host';
        }
        return null;
    }

    /**
     * The sink is written by root, so its path is restricted: absolute, a
     * .jsonl file, no `..` segments.
     *
     * @return string|null Error text, or null when the path may be used
     */
    public static function validateSinkPath(string $path): ?string
    {
        if (!str_starts_with($path, '/')) {
            return 'sink path must be absolute';
        }
        if (in_array('..', explode('/', $path), true)) {
            return 'sink path must not contain ..';
        }
        if (!str_ends_with($path, '.jsonl')) {
            return 'sink file must have the .jsonl extension';
        }
        return null;
    }

    /**
     * URL safe for logs: user:password@ and the query string are replaced.
     */
    public static function redactUrl(string $url): string
    {
        $parts = parse_url($url);
        if ($parts === false || !isset($parts['host'])) {
            return '<invalid URL>';
        }
        $safe = ($parts['scheme'] ?? '') . '://';
        if (isset($parts['user'])) {
            $safe .= '<redacted>@';
        }
        $safe .= $parts['host'];
        if (isset($parts['port'])) {
            $safe .= ':' . $parts['port'];
        }
        $safe .= $parts['path'] ?? '';
        if (isset($parts['query'])) {
            $safe .= '?<redacted>';
        }
        return $safe;
    }
}
