<?php
$content = view('notifications/_content', ['notifications' => $notifications, 'filter' => $filter]);
echo view('layouts/main', ['title' => 'Notifications', 'active' => 'notifications', 'content' => $content, 'eyebrow' => 'THE TEAM’S LATEST']);
?>
