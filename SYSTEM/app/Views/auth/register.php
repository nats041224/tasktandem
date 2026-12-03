<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Create account · TaskTandem</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet"></head>
<body class="auth-page auth-screen"><a class="auth-brand brand" href="<?= site_url('/') ?>"><span class="brand-mark"><i class="bi bi-check2-all"></i></span>TASK<span class="brand-light"> TANDEM</span></a><div class="auth-scene" aria-hidden="true"><div class="scene-orb"></div><div class="scene-book"></div><div class="scene-pencil"></div></div>
<main class="auth-card">
    <a href="<?= site_url('/') ?>" class="back-link"><i class="bi bi-arrow-left"></i> Back home</a>
    <span class="eyebrow">LET’S GET STARTED</span><h1>CREATE ACCOUNT</h1><p class="auth-intro">Make a space for your team to do great work.</p>
    <?php if ($error = session()->getFlashdata('error')): ?><div class="alert alert-danger"><?= esc($error) ?></div><?php endif ?>
    <?php if ($errors = session()->getFlashdata('errors')): ?><div class="alert alert-danger"><?php foreach ($errors as $message): ?><div><?= esc($message) ?></div><?php endforeach ?></div><?php endif ?>
    <form action="<?= site_url('register') ?>" method="post">
        <?= csrf_field() ?>
        <label class="form-label">FULL NAME</label><input class="form-control" name="full_name" value="<?= esc(old('full_name')) ?>" autocomplete="name" required>
        <div class="row"><div class="col-sm-6"><label class="form-label">ID NUMBER</label><input class="form-control" name="id_number" value="<?= esc(old('id_number')) ?>" required></div><div class="col-sm-6"><label class="form-label">YEAR LEVEL</label><input class="form-control" name="year_level" value="<?= esc(old('year_level')) ?>" placeholder="e.g. 3rd Year" required></div></div>
        <label class="form-label">EMAIL ADDRESS</label><input class="form-control" type="email" name="email" value="<?= esc(old('email')) ?>" autocomplete="email" required>
        <div class="row"><div class="col-sm-6"><label class="form-label">PASSWORD</label><input class="form-control" type="password" name="password" autocomplete="new-password" minlength="8" required></div><div class="col-sm-6"><label class="form-label">CONFIRM PASSWORD</label><input class="form-control" type="password" name="confirm_password" autocomplete="new-password" required></div></div>
        <button class="pill-button pill-green w-100 mt-3" type="submit">SUBMIT <i class="bi bi-arrow-right"></i></button>
    </form><div class="auth-switch">Already have an account? <a href="<?= site_url('login') ?>">Sign in</a></div>
</main></body></html>
