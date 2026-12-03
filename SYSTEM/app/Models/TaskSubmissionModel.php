<?php

namespace App\Models;

use CodeIgniter\Model;

class TaskSubmissionModel extends Model
{
    protected $table = 'task_submissions';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'task_id',
        'user_id',
        'original_name',
        'stored_name',
        'mime_type',
        'file_size',
        'created_at',
    ];
    protected $useTimestamps = false;
}
