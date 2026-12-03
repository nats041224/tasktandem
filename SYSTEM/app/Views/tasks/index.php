<?php
$content = view('tasks/_index_content', ['tasks' => $tasks, 'assignments' => $assignments, 'members' => $members]);
echo view('layouts/main', ['title' => 'Task menu', 'active' => 'tasks', 'content' => $content, 'eyebrow' => 'EVERY PIECE OF THE PROJECT, AT A GLANCE']);
?>
