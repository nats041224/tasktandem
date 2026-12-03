<?php
$content = view('tasks/_show_content', ['task' => $task]);
echo view('layouts/main', ['title' => 'Task details', 'active' => 'tasks', 'content' => $content, 'eyebrow' => 'ONE STEP CLOSER']);
?>
