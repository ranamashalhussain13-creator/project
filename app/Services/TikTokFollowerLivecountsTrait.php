<?php

namespace App\\Services;

use RuntimeException;
use Symfony\\Component\\Process\\Process;

trait TikTokFollowerLivecountsTrait
{
    /**
     * Run the public Livecounts browser helper and normalize its real counters.
     * The helper owns the browser-side provider flow; no TikTok API key is used.
     */
    private function fetchViaLivecountsFollowerRenderedPage(string $username): array
    {
        $script = base_path('scripts/livecounts_follower_browser_fetch.py');

        if (!is_file($script)) {
            throw new RuntimeException('scripts/livecounts_follower_browser_fetch.py ontbreekt op Railway.');
        }

        $projectPython = base_path('.venv/bin/python');
        $python = (string) env(
            'TIKTOK_PYTHON',
            is_file($projectPython) ? $projectPython : '/opt/tiktok-venv/bin/python'
        );

        if (!is_file($python) && $python !== 'python3') {
            $python = 'python3';
        }

        $process = new Process([$python, $script, $username]);
        $process->setTimeout(50);
        $process->setIdleTimeout(40);
        $process->run();

        $stdout = trim($process->getOutput());
        $stderr = trim($process->getErrorOutput());
        $payload = json_decode($stdout, true);

        if (!$process->isSuccessful()) {
            $message = is_array($payload)
                ? (string) ($payload['message'] ?? 'Livecounts follower browser-helper faalde.')
                : 'Livecounts follower browser-helper faalde.';

            throw new RuntimeException(
                $message
                .' exit='.(string) $process->getExitCode()
                .' stderr='.mb_substr($stderr, 0, 900)
            );
        }

        if (!is_array($payload) || ($payload['success'] ?? false) !== true) {
            $message = is_array($payload)
                ? (string) ($payload['message'] ?? 'Livecounts gaf geen geldige followerdata terug.')
                : 'Livecounts gaf geen geldige JSON terug.';

            throw new RuntimeException($message);
        }

        $rawStats = $payload['stats'] ?? null;
        if (!is_array($rawStats)) {
            throw new RuntimeException('Livecounts follower-response bevat geen stats-object.');
        }

        $stats = [];
        foreach (['followers', 'likes', 'following', 'videos'] as $key) {
            $value = $rawStats[$key] ?? null;

            if (!is_int($value) && !(is_string($value) && ctype_digit($value))) {
                throw new RuntimeException('Livecounts follower-response mist een geldige teller: '.$key);
            }

            $stats[$key] = (int) $value;
        }

        return array_merge($stats, [
            'display_name' => isset($payload['display_name'])
                ? (string) $payload['display_name']
                : null,
            'avatar_url' => isset($payload['avatar_url'])
                ? (string) $payload['avatar_url']
                : null,
            'source' => (string) ($payload['source'] ?? 'livecounts-follower-browser-network'),
            'precision' => (string) ($payload['precision'] ?? 'raw_integer'),
        ]);
    }
}
