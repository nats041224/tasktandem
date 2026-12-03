<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class TaskTandemSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');
        $members = [
            ['full_name' => 'Cyber John Dolor', 'id_number' => 'TT-2024-001', 'year_level' => '3rd Year', 'email' => 'dolor@example.com'],
            ['full_name' => 'Mika Cortejo', 'id_number' => 'TT-2024-002', 'year_level' => '3rd Year', 'email' => 'cortejo@example.com'],
            ['full_name' => 'Jessa Bagasares', 'id_number' => 'TT-2024-003', 'year_level' => '3rd Year', 'email' => 'bagasares@example.com'],
        ];

        foreach ($members as $member) {
            $existing = $this->db->table('users')->where('email', $member['email'])->get()->getRowArray();
            if (!$existing) {
                $this->db->table('users')->insert($member + [
                    'password_hash' => password_hash('password', PASSWORD_DEFAULT),
                    'avatar' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $project = $this->db->table('projects')->get()->getRowArray();
        if (!$project) {
            $this->db->table('projects')->insert([
                'project_name' => 'Website Redesign',
                'discord_webhook_url' => env('DISCORD_WEBHOOK_URL') ?: null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $projectId = $this->db->insertID();
        } else {
            $projectId = $project['id'];
        }

        $userRows = $this->db->table('users')->whereIn('email', array_column($members, 'email'))->get()->getResultArray();
        $usersByEmail = [];
        foreach ($userRows as $user) {
            $usersByEmail[$user['email']] = $user['id'];
        }
        $creatorId = $usersByEmail['dolor@example.com'];

        $examples = [
            ['Homepage Header', date('Y-m-d', strtotime('+2 days')), 'Working', ['cortejo@example.com' => 'Create hero layout and graphics', 'bagasares@example.com' => 'Write banner headline copy']],
            ['Design Homepage Banner', date('Y-m-d', strtotime('+4 days')), 'Pending', ['dolor@example.com' => 'Review colors and export assets']],
            ['Build Contact Section', date('Y-m-d', strtotime('+6 days')), 'Completed', ['cortejo@example.com' => 'Implement responsive contact form']],
        ];

        foreach ($examples as $example) {
            $task = $this->db->table('tasks')->where('project_id', $projectId)->where('title', $example[0])->get()->getRowArray();
            if ($task) {
                continue;
            }
            $this->db->table('tasks')->insert([
                'project_id' => $projectId,
                'title' => $example[0],
                'description' => 'A team task for the Website Redesign project.',
                'deadline' => $example[1],
                'status' => $example[2],
                'created_by' => $creatorId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $taskId = $this->db->insertID();
            foreach ($example[3] as $email => $work) {
                if (isset($usersByEmail[$email])) {
                    $this->db->table('task_assignments')->insert([
                        'task_id' => $taskId,
                        'user_id' => $usersByEmail[$email],
                        'assigned_work' => $work,
                    ]);
                }
            }
        }
    }
}
