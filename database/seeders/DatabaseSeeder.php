<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\LivePoll;
use App\Models\LivePollOption;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $d101 = Department::query()->create(['code' => '101', 'name' => 'Departamento 101']);
        $d202 = Department::query()->create(['code' => '202', 'name' => 'Departamento 202']);
        $d303 = Department::query()->create(['code' => '303', 'name' => 'Departamento 303']);
        Department::query()->create(['code' => 'CONS', 'name' => 'Conserjería']);

        User::query()->create([
            'name' => 'Administrador',
            'email' => 'admin@condo.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'department_id' => $d101->id,
            'email_verified_at' => now(),
        ]);

        User::query()->create([
            'name' => 'Residente Demo',
            'email' => 'resident@condo.test',
            'password' => Hash::make('password'),
            'role' => 'resident',
            'department_id' => $d202->id,
            'email_verified_at' => now(),
        ]);

        $poll = LivePoll::query()->create([
            'title' => '¿Aprueba el presupuesto de mantenimiento Q2?',
            'is_active' => true,
            'created_by' => User::query()->where('email', 'admin@condo.test')->value('id'),
        ]);

        LivePollOption::query()->create([
            'live_poll_id' => $poll->id,
            'label' => 'Sí',
            'sort_order' => 0,
        ]);
        LivePollOption::query()->create([
            'live_poll_id' => $poll->id,
            'label' => 'No',
            'sort_order' => 1,
        ]);
    }
}
