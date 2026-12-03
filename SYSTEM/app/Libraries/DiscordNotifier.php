<?php

namespace App\Libraries;

class DiscordNotifier
{
    public function notifyCompletion($webhookUrl, array $task, array $user)
    {
        if (!function_exists('curl_init')) {
            log_message('error', 'Discord notification failed: PHP cURL extension is unavailable.');
            return false;
        }

        $parts = parse_url((string) $webhookUrl);
        if (
            !$parts
            || !isset($parts['scheme'], $parts['host'], $parts['path'])
            || $parts['scheme'] !== 'https'
            || !in_array(strtolower($parts['host']), ['discord.com', 'discordapp.com'], true)
            || strpos($parts['path'], '/api/webhooks/') !== 0
        ) {
            log_message('error', 'Discord notification failed: configured URL is not a valid HTTPS Discord webhook URL.');
            return false;
        }

        $completedAt = date(DATE_ATOM);
        $payload = [
            'embeds' => [[
                'title' => 'Task completed',
                'color' => 0x16A34A,
                'fields' => [
                    ['name' => 'Task', 'value' => (string) $task['title'], 'inline' => false],
                    ['name' => 'Completed by', 'value' => $user['full_name'] . ' (' . $user['id_number'] . ')', 'inline' => false],
                    ['name' => 'Completed at', 'value' => $completedAt, 'inline' => false],
                ],
            ]],
        ];

        $handle = curl_init($webhookUrl);
        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
        ]);
        $body = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $error = curl_error($handle);
        curl_close($handle);

        if ($body === false || $status !== 204) {
            log_message('error', 'Discord notification failed. HTTP status: {status}; cURL error: {error}', [
                'status' => $status,
                'error' => $error ?: 'none',
            ]);
            return false;
        }

        log_message('info', 'Discord task completion notification delivered for task {taskId}.', [
            'taskId' => $task['id'],
        ]);
        return true;
    }
}
