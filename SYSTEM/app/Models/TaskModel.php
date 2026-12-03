<?php

namespace App\Models;

use CodeIgniter\Model;

class TaskModel extends Model
{
    protected $table = 'tasks';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['project_id', 'title', 'description', 'deadline', 'status', 'created_by'];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    public function forProject($projectId)
    {
        return $this->select('tasks.*, users.full_name AS creator_name')
            ->join('users', 'users.id = tasks.created_by')
            ->where('tasks.project_id', $projectId)
            ->orderBy('tasks.deadline', 'ASC');
    }

    public function visibleTo($projectId, $userId)
    {
        $assignmentRows = \Config\Database::connect()->table('task_assignments')
            ->select('task_id')
            ->where('user_id', (int) $userId)
            ->get()
            ->getResultArray();
        $assignedTaskIds = array_map('intval', array_column($assignmentRows, 'task_id'));

        $builder = $this->select('tasks.*, users.full_name AS creator_name')
            ->join('users', 'users.id = tasks.created_by')
            ->where('tasks.project_id', (int) $projectId)
            ->groupStart()
            ->where('tasks.created_by', (int) $userId);

        if ($assignedTaskIds) {
            $builder->orWhereIn('tasks.id', $assignedTaskIds);
        }

        return $builder->groupEnd()->orderBy('tasks.deadline', 'ASC');
    }

    public function assignedTo($userId, $projectId)
    {
        return $this->select('tasks.*, task_assignments.assigned_work')
            ->join('task_assignments', 'task_assignments.task_id = tasks.id')
            ->where('task_assignments.user_id', $userId)
            ->where('tasks.project_id', $projectId);
    }
}
