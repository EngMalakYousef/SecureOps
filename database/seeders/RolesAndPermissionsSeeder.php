<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create Roles
        $adminRole = Role::firstOrCreate(
            ['slug' => 'admin'],
            [
                'name' => 'Administrator',
                'description' => 'Full administrative access to all system modules and security configurations.',
                'is_system' => true,
            ]
        );

        $managerRole = Role::firstOrCreate(
            ['slug' => 'manager'],
            [
                'name' => 'Department Manager',
                'description' => 'Supervises department members, assigns tasks, and handles department tickets.',
                'is_system' => true,
            ]
        );

        $employeeRole = Role::firstOrCreate(
            ['slug' => 'employee'],
            [
                'name' => 'Employee',
                'description' => 'Standard organization member with access to assigned tasks and personal tickets.',
                'is_system' => true,
            ]
        );

        // 2. Define Permissions
        $permissions = [
            // User Management
            ['slug' => 'users.view', 'name' => 'View Users', 'module' => 'users', 'description' => 'View organization user profiles and directory'],
            ['slug' => 'users.create', 'name' => 'Create Users', 'module' => 'users', 'description' => 'Create new organization users'],
            ['slug' => 'users.edit', 'name' => 'Edit Users', 'module' => 'users', 'description' => 'Edit user profiles, roles, and departments'],
            ['slug' => 'users.delete', 'name' => 'Delete Users', 'module' => 'users', 'description' => 'Deactivate or soft-delete user accounts'],
            ['slug' => 'users.manage_roles', 'name' => 'Manage Roles & Permissions', 'module' => 'users', 'description' => 'Assign and configure security roles'],

            // Department Management
            ['slug' => 'departments.view', 'name' => 'View Departments', 'module' => 'departments', 'description' => 'View department listings and details'],
            ['slug' => 'departments.create', 'name' => 'Create Departments', 'module' => 'departments', 'description' => 'Create new organization departments'],
            ['slug' => 'departments.edit', 'name' => 'Edit Departments', 'module' => 'departments', 'description' => 'Update department details and manager'],
            ['slug' => 'departments.delete', 'name' => 'Delete Departments', 'module' => 'departments', 'description' => 'Remove or deactivate departments'],

            // Task Management
            ['slug' => 'tasks.view', 'name' => 'View Tasks', 'module' => 'tasks', 'description' => 'View assigned or department tasks'],
            ['slug' => 'tasks.create', 'name' => 'Create Tasks', 'module' => 'tasks', 'description' => 'Create new work tasks'],
            ['slug' => 'tasks.edit', 'name' => 'Edit Tasks', 'module' => 'tasks', 'description' => 'Edit task description, priority, and due dates'],
            ['slug' => 'tasks.delete', 'name' => 'Delete Tasks', 'module' => 'tasks', 'description' => 'Cancel or delete tasks'],
            ['slug' => 'tasks.update_status', 'name' => 'Update Task Status', 'module' => 'tasks', 'description' => 'Update progress status of tasks'],
            ['slug' => 'tasks.assign', 'name' => 'Assign Tasks', 'module' => 'tasks', 'description' => 'Assign tasks to team members'],

            // Ticket / Support System
            ['slug' => 'tickets.view', 'name' => 'View Tickets', 'module' => 'tickets', 'description' => 'View own or departmental support tickets'],
            ['slug' => 'tickets.create', 'name' => 'Create Tickets', 'module' => 'tickets', 'description' => 'Create new support tickets'],
            ['slug' => 'tickets.reply', 'name' => 'Reply to Tickets', 'module' => 'tickets', 'description' => 'Post replies and updates on tickets'],
            ['slug' => 'tickets.manage', 'name' => 'Manage Tickets', 'module' => 'tickets', 'description' => 'Assign, re-prioritize, and close tickets'],
            ['slug' => 'tickets.internal_notes', 'name' => 'Post Internal Notes', 'module' => 'tickets', 'description' => 'Create staff-only internal ticket notes'],

            // File Management
            ['slug' => 'files.upload', 'name' => 'Upload Files', 'module' => 'files', 'description' => 'Upload secure task/ticket attachments'],
            ['slug' => 'files.download', 'name' => 'Download Files', 'module' => 'files', 'description' => 'Download authorized attachments'],
            ['slug' => 'files.delete', 'name' => 'Delete Files', 'module' => 'files', 'description' => 'Delete uploaded attachments'],

            // Audit Logs
            ['slug' => 'audit.view', 'name' => 'View Audit Logs', 'module' => 'audit', 'description' => 'Inspect security events and audit trails'],
        ];

        $permissionModels = [];
        foreach ($permissions as $p) {
            $permissionModels[$p['slug']] = Permission::firstOrCreate(['slug' => $p['slug']], $p);
        }

        // 3. Assign permissions to roles
        // Admin gets all permissions
        $adminRole->permissions()->sync(collect($permissionModels)->pluck('id'));

        // Manager permissions
        $managerPermissions = [
            'users.view',
            'departments.view',
            'tasks.view', 'tasks.create', 'tasks.edit', 'tasks.delete', 'tasks.update_status', 'tasks.assign',
            'tickets.view', 'tickets.create', 'tickets.reply', 'tickets.manage', 'tickets.internal_notes',
            'files.upload', 'files.download', 'files.delete',
            'audit.view',
        ];
        $managerRole->permissions()->sync(
            collect($managerPermissions)->map(fn($slug) => $permissionModels[$slug]->id)
        );

        // Employee permissions
        $employeePermissions = [
            'departments.view',
            'tasks.view', 'tasks.update_status',
            'tickets.view', 'tickets.create', 'tickets.reply',
            'files.upload', 'files.download',
        ];
        $employeeRole->permissions()->sync(
            collect($employeePermissions)->map(fn($slug) => $permissionModels[$slug]->id)
        );
    }
}
