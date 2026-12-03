<div class="form-page">
    <div class="form-page-heading">
        <div>
            <span class="eyebrow">KEEP YOUR DETAILS UP TO DATE</span>
            <h2>Edit your account</h2>
            <p>Changes here apply only to your account.</p>
        </div>
    </div>
    <?php if ($errors = session()->getFlashdata('errors')): ?><div class="alert alert-danger"><?php foreach ($errors as $message): ?><div><?= esc($message) ?></div><?php endforeach ?></div><?php endif ?>
    <section class="panel task-form-panel">
        <form action="<?= site_url('account') ?>" method="post">
            <?= csrf_field() ?>
            <div class="row g-4">
                <div class="col-md-6">
                    <label class="form-label" for="full_name">FULL NAME</label>
                    <input class="form-control" id="full_name" name="full_name" value="<?= esc(old('full_name', $user['full_name'])) ?>" autocomplete="name" maxlength="150" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="id_number">ID NUMBER</label>
                    <input class="form-control" id="id_number" name="id_number" value="<?= esc(old('id_number', $user['id_number'])) ?>" maxlength="50" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="year_level">YEAR LEVEL</label>
                    <input class="form-control" id="year_level" name="year_level" value="<?= esc(old('year_level', $user['year_level'])) ?>" maxlength="50" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="email">EMAIL ADDRESS</label>
                    <input class="form-control" id="email" type="email" name="email" value="<?= esc(old('email', $user['email'])) ?>" autocomplete="email" maxlength="150" required>
                </div>
            </div>
            <hr class="my-4">
            <h3 class="h6 fw-bold">Change password <span class="text-muted fw-normal">(optional)</span></h3>
            <p class="form-hint mb-3">Enter your current password to set a new one.</p>
            <div class="row g-4">
                <div class="col-md-4">
                    <label class="form-label" for="current_password">CURRENT PASSWORD</label>
                    <input class="form-control" id="current_password" type="password" name="current_password" autocomplete="current-password">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="new_password">NEW PASSWORD</label>
                    <input class="form-control" id="new_password" type="password" name="new_password" autocomplete="new-password" minlength="8">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="confirm_password">CONFIRM NEW PASSWORD</label>
                    <input class="form-control" id="confirm_password" type="password" name="confirm_password" autocomplete="new-password">
                </div>
            </div>
            <div class="d-flex justify-content-end mt-4">
                <button class="btn btn-success px-4" type="submit"><i class="bi bi-check2"></i> Save changes</button>
            </div>
        </form>
    </section>
</div>
