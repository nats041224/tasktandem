<?php

if (!function_exists('relative_time')) {
    function relative_time($datetime)
    {
        $seconds = max(0, time() - strtotime($datetime));
        if ($seconds < 60) {
            return 'just now';
        }
        if ($seconds < 3600) {
            $minutes = (int) floor($seconds / 60);
            return $minutes . ' minute' . ($minutes === 1 ? '' : 's') . ' ago';
        }
        if ($seconds < 86400) {
            $hours = (int) floor($seconds / 3600);
            return $hours . ' hour' . ($hours === 1 ? '' : 's') . ' ago';
        }
        $days = (int) floor($seconds / 86400);
        return $days < 30 ? $days . ' day' . ($days === 1 ? '' : 's') . ' ago' : date('M j, Y', strtotime($datetime));
    }
}

if (!function_exists('format_file_size')) {
    function format_file_size($bytes)
    {
        $bytes = max(0, (int) $bytes);
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1024 * 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }
        if ($bytes < 1024 * 1024 * 1024) {
            return number_format($bytes / (1024 * 1024), 1) . ' MB';
        }
        return number_format($bytes / (1024 * 1024 * 1024), 2) . ' GB';
    }
}
