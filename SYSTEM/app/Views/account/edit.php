<?php
$content = view('account/_edit_content', ['user' => $user]);
echo view('layouts/main', ['title' => 'My account', 'active' => 'account', 'content' => $content, 'eyebrow' => 'YOUR PERSONAL DETAILS']);
?>
