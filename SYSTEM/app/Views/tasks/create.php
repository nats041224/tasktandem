<?php
$content = view('tasks/_create_content', ['members' => $members]);
echo view('layouts/main', ['title' => 'Create task', 'active' => 'create', 'content' => $content, 'eyebrow' => 'GIVE YOUR TEAM A CLEAR NEXT STEP']);
?>
