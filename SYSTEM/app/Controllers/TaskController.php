<?php

namespace App\Controllers;

use App\Libraries\DiscordNotifier;
use App\Models\ActivityLogModel;
use App\Models\ProjectModel;
use App\Models\TaskAssignmentModel;
use App\Models\TaskModel;
use App\Models\TaskSubmissionModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\Files\UploadedFile;

class TaskController extends BaseController
{
    public function index()
    {
        $project = (new ProjectModel())->first();
        $tasks = $project
            ? (new TaskModel())->visibleTo($project['id'], session()->get('user_id'))->findAll()
            : [];
        $assignmentRows = [];
        if ($tasks) {
            $ids = array_column($tasks, 'id');
            $assignmentRows = \Config\Database::connect()->table('task_assignments')
                ->select('task_assignments.*, users.full_name')
                ->join('users', 'users.id = task_assignments.user_id')
                ->whereIn('task_id', $ids)->get()->getResultArray();
        }
        $assignments = [];
        foreach ($assignmentRows as $row) {
            $assignments[$row['task_id']][] = $row;
        }
        return view('tasks/index', [
            'project' => $project,
            'tasks' => $tasks,
            'assignments' => $assignments,
            'members' => (new UserModel())->orderBy('full_name')->findAll(),
        ]);
    }

    public function create()
    {
        return view('tasks/create', [
            'members' => (new UserModel())->orderBy('full_name')->findAll(),
        ]);
    }

    public function store()
    {
        if (!$this->validateTask()) {
            $errors = $this->validator->getErrors();
            return $errors
                ? redirect()->back()->withInput()->with('errors', $errors)
                : redirect()->back()->withInput()->with('error', 'Task title, deadline, or description is invalid.');
        }
        $project = (new ProjectModel())->first();
        if (!$project) {
            return redirect()->back()->withInput()->with('error', 'No project is configured yet.');
        }
        $memberIds = $this->validatedMemberIds();
        $work = $memberIds === false ? false : $this->validatedAssignmentWork($memberIds);
        if ($memberIds === false || $work === false || !$memberIds) {
            return redirect()->back()->withInput()->with('error', 'Add at least one registered group member and enter their assigned work.');
        }

        $db = \Config\Database::connect();
        $db->transStart();
        $tasks = new TaskModel();
        $tasks->insert([
            'project_id' => $project['id'],
            'title' => trim($this->request->getPost('title')),
            'description' => trim((string) $this->request->getPost('description')),
            'deadline' => $this->request->getPost('deadline'),
            'status' => 'Pending',
            'created_by' => session()->get('user_id'),
        ]);
        $taskId = $tasks->getInsertID();
        $this->replaceAssignments($taskId, $memberIds, $work);
        $db->transComplete();

        if (!$db->transStatus()) {
            log_message('error', 'Failed to create task and assignments for user {userId}.', ['userId' => session()->get('user_id')]);
            return redirect()->back()->withInput()->with('error', 'The task could not be saved. Please try again.');
        }
        $this->logActivity($taskId, 'Status Update', session()->get('user_name') . ' created "' . trim($this->request->getPost('title')) . '"');
        return redirect()->to(site_url('tasks'))->with('success', 'Task created successfully.');
    }

    public function show($id)
    {
        $task = $this->findTask((int) $id);
        if (!$task) {
            return redirect()->to(site_url('tasks'))->with('error', 'Task not found.');
        }
        $task['assignments'] = \Config\Database::connect()->table('task_assignments')
            ->select('task_assignments.user_id, task_assignments.assigned_work, users.full_name')
            ->join('users', 'users.id = task_assignments.user_id')
            ->where('task_id', $task['id'])->get()->getResultArray();
        $task['submissions'] = (new TaskSubmissionModel())
            ->select('task_submissions.*, users.full_name')
            ->join('users', 'users.id = task_submissions.user_id')
            ->where('task_submissions.task_id', $task['id'])
            ->orderBy('task_submissions.created_at', 'DESC')
            ->findAll();
        $submittedUserIds = array_values(array_unique(array_map('intval', array_column($task['submissions'], 'user_id'))));

        return view('tasks/show', [
            'task' => $task,
            'submittedUserIds' => $submittedUserIds,
            'canSubmit' => $this->canSubmitForTask($task),
            'canAccessSubmissions' => $this->canAccessSubmissions($task),
        ]);
    }

    public function submit($id)
    {
        $task = $this->findTask((int) $id);
        if (!$task) {
            return redirect()->to(site_url('tasks'))->with('error', 'Task not found.');
        }
        if (!$this->canSubmitForTask($task)) {
            return redirect()->to(site_url('tasks/' . $task['id']))->with('error', 'Only members assigned to this task can submit work.');
        }

        $files = $this->request->getFileMultiple('attachments');
        if (!$files || !is_array($files)) {
            if ($this->requestExceedsPostLimit()) {
                return redirect()->to(site_url('tasks/' . $task['id']))->with('error', $this->uploadLimitMessage());
            }
            return redirect()->to(site_url('tasks/' . $task['id']))->with('error', 'Choose at least one file to submit.');
        }

        if (count($files) > 20) {
            return redirect()->to(site_url('tasks/' . $task['id']))->with('error', 'You can submit up to 20 files at a time.');
        }

        $allowedMimes = [
            'pdf' => ['application/pdf'],
            'doc' => ['application/msword', 'application/x-ole-storage'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
            'xls' => ['application/vnd.ms-excel', 'application/x-ole-storage'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
            'ppt' => ['application/vnd.ms-powerpoint', 'application/x-ole-storage'],
            'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
            'txt' => ['text/plain'],
            'csv' => ['text/plain', 'text/csv', 'application/csv', 'application/vnd.ms-excel'],
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'gif' => ['image/gif'],
            'webp' => ['image/webp'],
            'zip' => ['application/zip', 'application/x-zip', 'application/x-zip-compressed'],
        ];
        $maxFileSize = 1024 * 1024 * 1024;
        $prepared = [];

        foreach ($files as $file) {
            if (!$file instanceof UploadedFile) {
                return redirect()->to(site_url('tasks/' . $task['id']))->with('error', 'The submitted upload was invalid.');
            }
            if ($file->getError() !== UPLOAD_ERR_OK || !$file->isValid()) {
                log_message('warning', 'Task submission upload failed with PHP upload error {error}.', [
                    'error' => $file->getError(),
                ]);
                return redirect()->to(site_url('tasks/' . $task['id']))->with(
                    'error',
                    $file->getError() === UPLOAD_ERR_INI_SIZE || $file->getError() === UPLOAD_ERR_FORM_SIZE
                        ? $this->uploadLimitMessage()
                        : 'A file could not be uploaded. Please check the file and try again.'
                );
            }
            if ($file->getSize() > $maxFileSize) {
                return redirect()->to(site_url('tasks/' . $task['id']))->with('error', 'Each file must be 1 GB or smaller.');
            }

            $extension = strtolower($file->getClientExtension());
            if (!isset($allowedMimes[$extension])) {
                return redirect()->to(site_url('tasks/' . $task['id']))->with('error', 'Unsupported file type. Use PDF, Office documents, text/CSV, images, or ZIP files.');
            }
            $temporaryPath = $file->getTempName();
            $mimeType = $temporaryPath && is_file($temporaryPath)
                ? (new \finfo(FILEINFO_MIME_TYPE))->file($temporaryPath)
                : false;
            if (!is_string($mimeType) || !in_array($mimeType, $allowedMimes[$extension], true)) {
                return redirect()->to(site_url('tasks/' . $task['id']))->with('error', 'A file’s contents do not match its allowed file type.');
            }

            $clientName = str_replace('\\', '/', $file->getClientName());
            $originalName = basename($clientName);
            $originalName = function_exists('mb_substr')
                ? mb_substr($originalName, 0, 255)
                : substr($originalName, 0, 255);
            $originalName = trim((string) preg_replace('/[\x00-\x1F\x7F]/', '', $originalName));
            if ($originalName === '') {
                $originalName = 'submission.' . $extension;
            }
            $prepared[] = [
                'file' => $file,
                'original_name' => $originalName,
                'extension' => $extension,
                'mime_type' => $mimeType,
                'file_size' => $file->getSize(),
                'stored_name' => bin2hex(random_bytes(24)) . '.' . $extension,
            ];
        }

        $directory = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'task-submissions';
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            log_message('error', 'Unable to create private task submission directory {directory}.', ['directory' => $directory]);
            return redirect()->to(site_url('tasks/' . $task['id']))->with('error', 'Uploads are temporarily unavailable. Please contact the project administrator.');
        }

        $movedPaths = [];
        $db = \Config\Database::connect();
        $db->transBegin();
        try {
            $lockedTask = $db->query('SELECT status FROM tasks WHERE id = ? FOR UPDATE', [$task['id']])->getRowArray();
            if (!$lockedTask) {
                throw new \RuntimeException('Task could not be locked for submission.');
            }

            foreach ($prepared as $item) {
                $storedPath = $directory . DIRECTORY_SEPARATOR . $item['stored_name'];
                if (!$item['file']->move($directory, $item['stored_name'])) {
                    throw new \RuntimeException('Uploaded file could not be moved to private storage.');
                }
                $movedPaths[] = $storedPath;

                if (!(new TaskSubmissionModel())->insert([
                    'task_id' => $task['id'],
                    'user_id' => session()->get('user_id'),
                    'original_name' => $item['original_name'],
                    'stored_name' => $item['stored_name'],
                    'mime_type' => $item['mime_type'],
                    'file_size' => $item['file_size'],
                    'created_at' => date('Y-m-d H:i:s'),
                ])) {
                    throw new \RuntimeException('Submission metadata could not be saved.');
                }
            }

            $names = implode(', ', array_column($prepared, 'original_name'));
            $message = session()->get('user_name') . ' submitted ' . count($prepared) . ' file(s) for "' . $task['title'] . '": ' . $names;
            $message = function_exists('mb_substr') ? mb_substr($message, 0, 255) : substr($message, 0, 255);
            if (!(new ActivityLogModel())->insert([
                'user_id' => session()->get('user_id'),
                'task_id' => $task['id'],
                'type' => 'File Added',
                'message' => $message,
                'created_at' => date('Y-m-d H:i:s'),
            ])) {
                throw new \RuntimeException('Submission activity could not be saved.');
            }

            $assignmentCount = $db->table('task_assignments')
                ->where('task_id', $task['id'])
                ->countAllResults();
            $submittedCount = $db->table('task_assignments')
                ->select('task_assignments.user_id')
                ->join(
                    'task_submissions',
                    'task_submissions.task_id = task_assignments.task_id AND task_submissions.user_id = task_assignments.user_id'
                )
                ->where('task_assignments.task_id', $task['id'])
                ->groupBy('task_assignments.user_id')
                ->get()
                ->getNumRows();
            $newStatus = $assignmentCount > 0 && $submittedCount >= $assignmentCount
                ? 'Completed'
                : 'Working';
            $statusChanged = $lockedTask['status'] !== $newStatus;

            if ($statusChanged && !(new TaskModel())->update($task['id'], ['status' => $newStatus])) {
                throw new \RuntimeException('Task status could not be updated after submission.');
            }
            if ($statusChanged) {
                $statusMessage = $newStatus === 'Completed'
                    ? 'All assigned members submitted work for "' . $task['title'] . '". Task completed.'
                    : 'Work submitted for "' . $task['title'] . '". Task is now in progress.';
                if (!(new ActivityLogModel())->insert([
                    'user_id' => session()->get('user_id'),
                    'task_id' => $task['id'],
                    'type' => $newStatus === 'Completed' ? 'Completed' : 'Status Update',
                    'message' => function_exists('mb_substr') ? mb_substr($statusMessage, 0, 255) : substr($statusMessage, 0, 255),
                    'created_at' => date('Y-m-d H:i:s'),
                ])) {
                    throw new \RuntimeException('Task status activity could not be saved.');
                }
            }

            if (!$db->transStatus()) {
                throw new \RuntimeException('Submission database transaction failed.');
            }
            $db->transCommit();
        } catch (\Throwable $exception) {
            $db->transRollback();
            foreach ($movedPaths as $movedPath) {
                if (is_file($movedPath) && !unlink($movedPath)) {
                    log_message('error', 'Unable to remove incomplete task submission file {path}.', ['path' => $movedPath]);
                }
            }
            log_message('error', 'Task submission failed for task {taskId}: {error}', [
                'taskId' => $task['id'],
                'error' => $exception->getMessage(),
            ]);
            return redirect()->to(site_url('tasks/' . $task['id']))->with('error', 'Your files could not be submitted. Please try again.');
        }

        $successMessage = count($prepared) . ' file(s) submitted to the task activity.';
        $redirect = redirect()->to(site_url('tasks/' . $task['id']));
        if ($statusChanged && $newStatus === 'Completed') {
            $completionMessage = $successMessage . ' All assigned members have submitted, so the task is Completed.';
            $user = (new UserModel())->find(session()->get('user_id'));
            $project = (new ProjectModel())->find($task['project_id']);
            if (!$user || !$project) {
                log_message('error', 'Could not load the completing user or project for task {taskId} Discord notification.', [
                    'taskId' => $task['id'],
                ]);
                return $redirect->with('warning', $completionMessage . ' Discord notification could not be sent because the user or project could not be loaded.');
            }

            $webhookUrl = $project['discord_webhook_url'] ?: env('DISCORD_WEBHOOK_URL');
            if (!is_string($webhookUrl) || trim($webhookUrl) === '') {
                log_message('info', 'Task {taskId} was completed from submissions, but no Discord webhook is configured.', [
                    'taskId' => $task['id'],
                ]);
                return $redirect->with('warning', $completionMessage . ' Discord notifications are not configured. Add a webhook URL in .env to enable them.');
            }

            if (!(new DiscordNotifier())->notifyCompletion($webhookUrl, $task, [
                'full_name' => $user['full_name'],
                'id_number' => $user['id_number'],
            ])) {
                return $redirect->with('warning', $completionMessage . ' Discord could not be notified. Check the webhook configuration and application logs.');
            }
            return $redirect->with('success', $completionMessage . ' The team was notified on Discord.');
        } elseif ($statusChanged && $newStatus === 'Working') {
            $successMessage .= ' The task status changed to Working.';
        }

        return $redirect->with('success', $successMessage);
    }

    public function downloadSubmission($taskId, $submissionId)
    {
        $task = $this->findTask((int) $taskId);
        if (!$task || !$this->canAccessSubmissions($task)) {
            return redirect()->to(site_url('tasks'))->with('error', 'You are not allowed to access this task submission.');
        }

        $submission = (new TaskSubmissionModel())
            ->where('task_id', $task['id'])
            ->find((int) $submissionId);
        if (!$submission || !preg_match('/\A[a-f0-9]{48}\.[a-z0-9]{1,10}\z/', $submission['stored_name'])) {
            return redirect()->to(site_url('tasks/' . $task['id']))->with('error', 'The submitted file could not be found.');
        }

        $path = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'task-submissions' . DIRECTORY_SEPARATOR . $submission['stored_name'];
        if (!is_file($path) || !is_readable($path)) {
            log_message('error', 'Task submission file {submissionId} is missing from private storage.', [
                'submissionId' => $submission['id'],
            ]);
            return redirect()->to(site_url('tasks/' . $task['id']))->with('error', 'The submitted file is currently unavailable.');
        }

        return $this->response->download($path, null)->setFileName($submission['original_name']);
    }

    public function update($id)
    {
        $task = $this->findTask((int) $id);
        if (!$task) {
            return redirect()->to(site_url('tasks'))->with('error', 'Task not found.');
        }
        if ((int) $task['created_by'] !== (int) session()->get('user_id')) {
            return redirect()->to(site_url('tasks'))->with('error', 'Only the task creator can edit its details or assigned members.');
        }
        if (!$this->validateTask(true)) {
            $message = implode(' ', $this->validator->getErrors());
            return redirect()->to(site_url('tasks'))->with('error', $message ?: 'Task title, deadline, description, or status is invalid.');
        }
        $memberIds = $this->validatedMemberIds();
        $work = $memberIds === false ? false : $this->validatedAssignmentWork($memberIds);
        if ($memberIds === false || $work === false || !$memberIds) {
            return redirect()->to(site_url('tasks'))->with('error', 'Keep at least one registered group member and enter their assigned work.');
        }

        $newStatus = $this->request->getPost('status');
        $db = \Config\Database::connect();
        $db->transStart();
        (new TaskModel())->update($task['id'], [
            'title' => trim($this->request->getPost('title')),
            'description' => trim((string) $this->request->getPost('description')),
            'deadline' => $this->request->getPost('deadline'),
            'status' => $newStatus,
        ]);
        $this->replaceAssignments($task['id'], $memberIds, $work);
        $db->transComplete();

        if (!$db->transStatus()) {
            log_message('error', 'Failed to update task {taskId}.', ['taskId' => $task['id']]);
            return redirect()->to(site_url('tasks'))->with('error', 'The task could not be updated. Please try again.');
        }

        $statusChanged = $task['status'] !== $newStatus;
        $logType = $newStatus === 'Completed' && $statusChanged ? 'Completed' : ($newStatus === 'Missed' && $statusChanged ? 'Missed' : 'Status Update');
        $this->logActivity($task['id'], $logType, session()->get('user_name') . ' updated "' . trim($this->request->getPost('title')) . '" status');

        if ($newStatus === 'Completed' && $statusChanged) {
            if ($project = (new ProjectModel())->find($task['project_id'])) {
                $user = (new UserModel())->find(session()->get('user_id'));
                if (!$user) {
                    log_message('error', 'Cannot send Discord notification for task {taskId}: completing user no longer exists.', ['taskId' => $task['id']]);
                    return redirect()->to(site_url('tasks'))->with('warning', 'Task marked Completed, but the completing user could not be loaded for the Discord notification.');
                }
                $webhookUrl = $project['discord_webhook_url'] ?: env('DISCORD_WEBHOOK_URL');
                if (!is_string($webhookUrl) || trim($webhookUrl) === '') {
                    log_message('info', 'Task {taskId} was marked completed, but no Discord webhook is configured.', [
                        'taskId' => $task['id'],
                    ]);
                    return redirect()->to(site_url('tasks'))->with('warning', 'Task marked Completed. Discord notifications are not configured; add a webhook URL in .env to enable them.');
                }

                $completedTask = $task;
                $completedTask['title'] = trim($this->request->getPost('title'));
                if ((new DiscordNotifier())->notifyCompletion($webhookUrl, $completedTask, [
                    'full_name' => $user['full_name'],
                    'id_number' => $user['id_number'],
                ])) {
                    return redirect()->to(site_url('tasks'))->with('success', 'Task marked as Completed and Discord team notified!');
                }
            }
            return redirect()->to(site_url('tasks'))->with('warning', 'Task marked Completed, but Discord could not be notified. Check the webhook configuration and application logs.');
        }

        return redirect()->to(site_url('tasks'))->with('success', 'Task updated successfully.');
    }

    public function delete($id)
    {
        $task = $this->findTask((int) $id);
        if (!$task) {
            return redirect()->to(site_url('tasks'))->with('error', 'Task not found.');
        }
        if ((int) $task['created_by'] !== (int) session()->get('user_id')) {
            return redirect()->to(site_url('tasks'))->with('error', 'Only the task creator can delete this task.');
        }
        $submissions = (new TaskSubmissionModel())->where('task_id', $task['id'])->findAll();
        if (!(new TaskModel())->delete($task['id'])) {
            log_message('error', 'Failed to delete task {taskId}.', ['taskId' => $task['id']]);
            return redirect()->to(site_url('tasks'))->with('error', 'The task could not be deleted.');
        }
        foreach ($submissions as $submission) {
            if (!preg_match('/\A[a-f0-9]{48}\.[a-z0-9]{1,10}\z/', $submission['stored_name'])) {
                log_message('error', 'Skipping invalid stored filename while deleting task {taskId}.', ['taskId' => $task['id']]);
                continue;
            }
            $path = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'task-submissions' . DIRECTORY_SEPARATOR . $submission['stored_name'];
            if (is_file($path) && !unlink($path)) {
                log_message('error', 'Could not remove task submission file {path} when deleting task {taskId}.', [
                    'path' => $path,
                    'taskId' => $task['id'],
                ]);
            }
        }
        return redirect()->to(site_url('tasks'))->with('success', 'Task deleted successfully.');
    }

    private function validateTask($withStatus = false)
    {
        foreach (['title', 'deadline'] as $field) {
            if (!is_string($this->request->getPost($field))) {
                return false;
            }
        }
        $description = $this->request->getPost('description');
        if ($description !== null && !is_string($description)) {
            return false;
        }
        $rules = [
            'title' => 'required|max_length[200]',
            'deadline' => 'required|valid_date[Y-m-d]',
            'description' => 'permit_empty|max_length[5000]',
        ];
        if ($withStatus) {
            if (!is_string($this->request->getPost('status'))) {
                return false;
            }
            $rules['status'] = 'required|in_list[Pending,Working,Completed,Missed]';
        }
        return $this->validate($rules);
    }

    private function validatedMemberIds()
    {
        $memberIds = $this->request->getPost('member_ids');
        if ($memberIds === null || $memberIds === []) {
            return [];
        }
        if (!is_array($memberIds)) {
            return false;
        }
        $ids = [];
        foreach ($memberIds as $memberId) {
            if (!is_scalar($memberId) || !ctype_digit((string) $memberId) || (int) $memberId < 1) {
                return false;
            }
            $ids[] = (int) $memberId;
        }
        $ids = array_values(array_unique($ids));
        if (count($ids) !== count($memberIds)) {
            return false;
        }
        $users = (new UserModel())->whereIn('id', $ids)->findAll();
        return count($users) === count($ids) ? $ids : false;
    }

    private function validatedAssignmentWork(array $memberIds)
    {
        $submitted = $this->request->getPost('assigned_work');
        if ($submitted !== null && !is_array($submitted)) {
            return false;
        }
        $work = [];
        foreach ($memberIds as $userId) {
            $value = is_array($submitted) && array_key_exists($userId, $submitted) ? $submitted[$userId] : '';
            if (!is_string($value) || strlen($value) > 5000 || trim($value) === '') {
                return false;
            }
            $work[$userId] = trim($value);
        }
        return $work;
    }

    private function replaceAssignments($taskId, array $memberIds, array $work)
    {
        $assignments = new TaskAssignmentModel();
        $assignments->where('task_id', $taskId)->delete();
        foreach ($memberIds as $userId) {
            $assignments->insert([
                'task_id' => $taskId,
                'user_id' => $userId,
                'assigned_work' => $work[$userId],
            ]);
        }
    }

    private function findTask($id)
    {
        $project = (new ProjectModel())->first();
        if (!$project) {
            return null;
        }

        return (new TaskModel())
            ->visibleTo($project['id'], session()->get('user_id'))
            ->find($id);
    }

    private function canSubmitForTask(array $task)
    {
        $userId = (int) session()->get('user_id');
        return (new TaskAssignmentModel())
            ->where('task_id', $task['id'])
            ->where('user_id', $userId)
            ->first() !== null;
    }

    private function canAccessSubmissions(array $task)
    {
        return (int) $task['created_by'] === (int) session()->get('user_id')
            || $this->canSubmitForTask($task);
    }

    private function uploadLimitMessage()
    {
        return 'The server rejected this upload size. Configure PHP upload_max_filesize to 1024M and post_max_size above the combined upload size, then restart the server.';
    }

    private function requestExceedsPostLimit()
    {
        $limit = trim((string) ini_get('post_max_size'));
        if ($limit === '' || $limit === '0') {
            return false;
        }

        $unit = strtolower(substr($limit, -1));
        $value = (float) $limit;
        $multiplier = $unit === 'g' ? 1024 ** 3 : ($unit === 'm' ? 1024 ** 2 : ($unit === 'k' ? 1024 : 1));
        $maxBytes = $value * $multiplier;
        $contentLength = (int) $this->request->getServer('CONTENT_LENGTH');

        return $contentLength > 0 && $contentLength > $maxBytes;
    }

    private function logActivity($taskId, $type, $message)
    {
        $message = function_exists('mb_substr') ? mb_substr($message, 0, 255) : substr($message, 0, 255);
        $result = (new ActivityLogModel())->insert([
            'user_id' => session()->get('user_id'),
            'task_id' => $taskId,
            'type' => $type,
            'message' => $message,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        if ($result === false) {
            log_message('error', 'Failed to create activity log for task {taskId}.', ['taskId' => $taskId]);
        }
    }
}
