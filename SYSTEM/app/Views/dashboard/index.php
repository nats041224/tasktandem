<?php
$content = view('dashboard/_content', [
    'project' => $project,
    'totalTasks' => $totalTasks,
    'completedTasks' => $completedTasks,
    'progress' => $progress,
    'members' => $members,
    'upcoming' => $upcoming,
    'myTasks' => $myTasks,
    'activity' => $activity,
    'statusCounts' => $statusCounts,
]);
echo view('layouts/main', ['title' => 'Dashboard', 'active' => 'dashboard', 'content' => $content]);
?>
