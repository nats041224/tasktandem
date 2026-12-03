<?php

namespace App\Controllers;

use App\Models\ProjectModel;
use App\Models\TaskModel;

class NotificationController extends BaseController
{
    public function index()
    {
        $filter = $this->request->getGet('filter');
        $allowed = ['Updates' => 'Status Update', 'Completed' => 'Completed', 'Missed' => 'Missed'];
        $project = (new ProjectModel())->first();
        $visibleTaskIds = $project
            ? array_map('intval', array_column(
                (new TaskModel())->visibleTo($project['id'], session()->get('user_id'))->findAll(),
                'id'
            ))
            : [];
        $notifications = [];

        if ($visibleTaskIds) {
            $builder = \Config\Database::connect()->table('activity_logs')
                ->select('activity_logs.*, users.full_name, users.avatar')
                ->join('users', 'users.id = activity_logs.user_id')
                ->whereIn('activity_logs.task_id', $visibleTaskIds);
            if (isset($allowed[$filter])) {
                $builder->where('activity_logs.type', $allowed[$filter]);
            }
            $notifications = $builder->orderBy('activity_logs.created_at', 'DESC')
                ->limit(50)->get()->getResultArray();
        }

        return view('notifications/index', [
            'notifications' => $notifications,
            'filter' => isset($allowed[$filter]) ? $filter : 'Inbox',
        ]);
    }
}
