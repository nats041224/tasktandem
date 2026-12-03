<?php
$oldMemberIds = old('member_ids');
$oldMemberIds = is_array($oldMemberIds) ? array_values(array_unique(array_map('strval', $oldMemberIds))) : [];
$oldWork = old('assigned_work');
$oldWork = is_array($oldWork) ? $oldWork : [];
$membersById = [];
foreach ($members as $member) {
    $membersById[(string) $member['id']] = $member;
}
?>
<div class="form-page">
    <div class="form-page-heading">
        <div>
            <span class="eyebrow">A LITTLE PROGRESS ADDS UP</span>
            <h2>Start with a task</h2>
            <p>Set a clear deadline, add registered teammates, and describe each person’s work.</p>
        </div>
        <a href="<?= site_url('tasks') ?>" class="back-link"><i class="bi bi-arrow-left"></i> Back to tasks</a>
    </div>
    <?php if ($errors = session()->getFlashdata('errors')): ?><div class="alert alert-danger"><?php foreach ($errors as $message): ?><div><?= esc($message) ?></div><?php endforeach ?></div><?php endif ?>
    <section class="panel task-form-panel">
        <form action="<?= site_url('tasks/create') ?>" method="post" id="createTaskForm">
            <?= csrf_field() ?>
            <div class="row g-4">
                <div class="col-md-8">
                    <label class="form-label" for="taskTitle">TASK TITLE</label>
                    <input class="form-control" id="taskTitle" name="title" value="<?= esc(old('title')) ?>" maxlength="200" placeholder="e.g. Design the homepage banner" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="taskDeadline">DEADLINE</label>
                    <input class="form-control" id="taskDeadline" type="date" name="deadline" value="<?= esc(old('deadline')) ?>" min="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label" for="taskDescription">DESCRIPTION <span class="optional-label">OPTIONAL</span></label>
                    <textarea class="form-control" id="taskDescription" name="description" rows="3" placeholder="Add helpful context for your team..."><?= esc(old('description')) ?></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label" for="memberPicker">GROUP MEMBERS</label>
                    <?php if (!$members): ?>
                        <div class="member-empty-state">There are no registered members to assign yet. Ask your teammates to create TaskTandem accounts, then reload this page.</div>
                    <?php else: ?>
                        <div class="member-picker-row">
                            <select class="form-select" id="memberPicker">
                                <option value="">Choose a registered group member</option>
                                <?php foreach ($members as $member): ?>
                                    <option value="<?= $member['id'] ?>" data-name="<?= esc($member['full_name'], 'attr') ?>"><?= esc($member['full_name']) ?> · <?= esc($member['year_level']) ?></option>
                                <?php endforeach ?>
                            </select>
                            <button class="btn btn-outline-success rounded-pill add-task-member" type="button"><i class="bi bi-plus-lg"></i> Add member</button>
                        </div>
                        <small class="form-hint">Only registered TaskTandem accounts can be assigned. Each selected member needs a specific responsibility.</small>
                    <?php endif ?>
                </div>
                <div class="col-12">
                    <div class="form-label">ASSIGNED WORK FOR GROUP MEMBERS</div>
                    <div id="assignedWorkFields" class="assigned-work-fields">
                        <?php foreach ($oldMemberIds as $memberId): ?>
                            <?php if (!isset($membersById[$memberId])): continue; endif ?>
                            <?php $member = $membersById[$memberId]; ?>
                            <div class="assigned-work-row task-assignment-row" data-task-member="<?= esc($memberId, 'attr') ?>">
                                <input type="hidden" name="member_ids[]" value="<?= esc($memberId, 'attr') ?>">
                                <span class="assigned-member-name"><?= esc($member['full_name']) ?></span>
                                <textarea class="form-control" name="assigned_work[<?= esc($memberId, 'attr') ?>]" rows="2" maxlength="5000" placeholder="What will <?= esc($member['full_name'], 'attr') ?> work on?" required><?= esc(isset($oldWork[$memberId]) && is_string($oldWork[$memberId]) ? $oldWork[$memberId] : '') ?></textarea>
                                <button class="remove-task-member" type="button" aria-label="Remove <?= esc($member['full_name'], 'attr') ?>"><i class="bi bi-x-lg"></i></button>
                            </div>
                        <?php endforeach ?>
                        <?php if (!$oldMemberIds): ?><p class="form-hint" data-member-hint>Add registered members above, then enter the work assigned to each person.</p><?php endif ?>
                    </div>
                </div>
                <div class="col-12 form-actions">
                    <a class="btn btn-light rounded-pill px-4" href="<?= site_url('tasks') ?>">Cancel</a>
                    <button type="submit" id="createTaskSubmit" class="pill-button pill-green" <?= !$members || !$oldMemberIds ? 'disabled' : '' ?>>Create task <i class="bi bi-arrow-right"></i></button>
                </div>
            </div>
        </form>
    </section>
</div>
