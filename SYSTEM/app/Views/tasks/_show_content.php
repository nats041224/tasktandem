<a href="<?= site_url('tasks') ?>" class="back-link mb-3 d-inline-flex"><i class="bi bi-arrow-left"></i> Back to tasks</a>
<section class="panel detail-panel">
    <div class="detail-heading">
        <div><span class="eyebrow">TASK DETAILS</span><h2><?= esc($task['title']) ?></h2></div>
        <span class="status-badge status-<?= strtolower($task['status']) ?>"><?= esc($task['status']) ?></span>
    </div>
    <div class="detail-meta">
        <span><i class="bi bi-calendar3"></i> Due <?= date('F j, Y', strtotime($task['deadline'])) ?></span>
        <span><i class="bi bi-clock-history"></i> Created <?= date('M j, Y', strtotime($task['created_at'])) ?></span>
        <?php if ($task['assignments']): ?><span><i class="bi bi-check2-circle"></i> <?= count(array_intersect($submittedUserIds, array_map('intval', array_column($task['assignments'], 'user_id')))) ?> of <?= count($task['assignments']) ?> members submitted</span><?php endif ?>
    </div>
    <?php if ($task['description']): ?><p class="detail-description"><?= nl2br(esc($task['description'])) ?></p><?php endif ?>
    <hr>
    <h3 class="section-title">Assigned work</h3>
    <?php if (!$task['assignments']): ?>
        <p class="form-hint">No members assigned yet.</p>
    <?php else: ?>
        <div class="detail-assignees">
            <?php foreach ($task['assignments'] as $member): ?>
                <div class="detail-assignee">
                    <span class="avatar"><?= esc(strtoupper(substr($member['full_name'], 0, 1))) ?></span>
                    <div class="detail-assignee-info">
                        <strong><?= esc($member['full_name']) ?></strong>
                        <span class="member-submission-status <?= in_array((int) $member['user_id'], $submittedUserIds, true) ? 'is-submitted' : 'is-pending' ?>">
                            <i class="bi <?= in_array((int) $member['user_id'], $submittedUserIds, true) ? 'bi-check-circle-fill' : 'bi-hourglass-split' ?>"></i>
                            <?= in_array((int) $member['user_id'], $submittedUserIds, true) ? 'Work submitted' : 'Waiting for submission' ?>
                        </span>
                        <p><?= esc($member['assigned_work']) ?: 'No individual work details provided.' ?></p>
                    </div>
                </div>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</section>

<?php if ($canSubmit): ?>
    <section class="panel submission-form-panel">
        <div class="panel-heading">
            <div><span class="eyebrow">SHARE YOUR PROGRESS</span><h2>Submit your work</h2></div>
            <i class="bi bi-cloud-arrow-up panel-icon"></i>
        </div>
        <p class="submission-help">Upload up to 20 files for this task. PDF, Office documents, text/CSV, images, and ZIP files are accepted (up to 1 GB per file). The combined upload must fit the server’s request-size limit.</p>
        <form action="<?= site_url('tasks/submit/' . $task['id']) ?>" method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <label class="form-label" for="submissionFiles">YOUR FILES</label>
            <input class="form-control submission-file-input" id="submissionFiles" type="file" name="attachments[]" multiple required accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.jpg,.jpeg,.png,.gif,.webp,.zip">
            <div id="submissionFileList" class="submission-file-list" aria-live="polite"></div>
            <div class="submission-form-footer">
                <small class="form-hint">Only members assigned to this task can submit work. Your upload will appear in task activity.</small>
                <button class="pill-button pill-green" type="submit"><i class="bi bi-cloud-arrow-up"></i> Submit work</button>
            </div>
        </form>
    </section>
<?php endif ?>

<section class="panel task-submissions-panel">
    <div class="panel-heading">
        <div><span class="eyebrow">DELIVERABLES</span><h2>Submitted work</h2></div>
        <span class="submission-count"><?= count($task['submissions']) ?> file<?= count($task['submissions']) === 1 ? '' : 's' ?></span>
    </div>
    <?php if (!$task['submissions']): ?>
        <div class="empty-state">No work has been submitted for this task yet.</div>
    <?php else: ?>
        <div class="submission-list">
            <?php foreach ($task['submissions'] as $submission): ?>
                <article class="submission-item">
                    <span class="submission-file-icon"><i class="bi bi-file-earmark-arrow-up"></i></span>
                    <div class="submission-file-info">
                        <strong><?= esc($submission['original_name']) ?></strong>
                        <small><?= esc($submission['full_name']) ?> · <?= esc(relative_time($submission['created_at'])) ?> · <?= esc(format_file_size($submission['file_size'])) ?></small>
                    </div>
                    <?php if ($canAccessSubmissions): ?>
                        <a class="icon-action" href="<?= site_url('tasks/submissions/' . $task['id'] . '/download/' . $submission['id']) ?>" aria-label="Download <?= esc($submission['original_name'], 'attr') ?>"><i class="bi bi-download"></i></a>
                    <?php else: ?>
                        <span class="submission-restricted" title="Downloads are available to the task creator and assigned members"><i class="bi bi-lock"></i></span>
                    <?php endif ?>
                </article>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</section>
