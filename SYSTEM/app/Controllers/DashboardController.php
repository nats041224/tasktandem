<?php

namespace App\Controllers;

use App\Models\ProjectModel;
use App\Models\TaskModel;

class DashboardController extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $project = (new ProjectModel())->first();
        if (!$project) {
            return view('dashboard/index', [
                'project' => null,
                'totalTasks' => 0,
                'completedTasks' => 0,
                'progress' => 0,
                'members' => [],
                'upcoming' => [],
                'myTasks' => [],
                'activity' => [],
                'statusCounts' => ['Pending' => 0, 'Working' => 0, 'Completed' => 0, 'Missed' => 0],
            ]);
        }

        $tasks = new TaskModel();
        $userId = (int) session()->get('user_id');
        $visibleTasks = $tasks->visibleTo($project['id'], $userId)->findAll();
        $visibleTaskIds = array_map('intval', array_column($visibleTasks, 'id'));
        $totalTasks = count($visibleTasks);
        $completedTasks = 0;
        $statusCounts = ['Pending' => 0, 'Working' => 0, 'Completed' => 0, 'Missed' => 0];
        foreach ($visibleTasks as $task) {
            if ($task['status'] === 'Completed') {
                $completedTasks++;
            }
            if (isset($statusCounts[$task['status']])) {
                $statusCounts[$task['status']]++;
            }
        }

        $members = [];
        if ($visibleTaskIds) {
            $members = $db->table('users')->select('users.id, users.full_name, users.avatar')
                ->join('task_assignments', 'task_assignments.user_id = users.id')
                ->whereIn('task_assignments.task_id', $visibleTaskIds)
                ->distinct()->orderBy('users.full_name')->get()->getResultArray();
        }

        $activity = [];
        if ($visibleTaskIds) {
            $activity = $db->table('activity_logs')
                ->select('activity_logs.*, users.full_name, users.avatar')
                ->join('users', 'users.id = activity_logs.user_id')
                ->whereIn('activity_logs.task_id', $visibleTaskIds)
                ->orderBy('activity_logs.created_at', 'DESC')->limit(6)->get()->getResultArray();
        }

        $upcoming = array_values(array_filter($visibleTasks, static function ($task) {
            return $task['status'] !== 'Completed' && $task['deadline'] >= date('Y-m-d');
        }));
        usort($upcoming, static function ($first, $second) {
            return strcmp($first['deadline'], $second['deadline']);
        });

        return view('dashboard/index', [
            'project' => $project,
            'totalTasks' => $totalTasks,
            'completedTasks' => $completedTasks,
            'progress' => $totalTasks ? (int) round($completedTasks * 100 / $totalTasks) : 0,
            'members' => $members,
            'upcoming' => array_slice($upcoming, 0, 4),
            'myTasks' => $tasks->assignedTo($userId, $project['id'])
                ->where('tasks.deadline >=', date('Y-m-d'))->orderBy('tasks.deadline', 'ASC')->findAll(5),
            'activity' => $activity,
            'statusCounts' => $statusCounts,
        ]);
    }
}
