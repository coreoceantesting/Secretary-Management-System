<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;


class DefaultLoginUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        // Super Admin Seeder ##
        $superAdminRole = Role::updateOrCreate(['name' => 'Super Admin']);
        $permissions = Permission::pluck('id', 'id')->all();
        $superAdminRole->syncPermissions($permissions);

        $user = User::updateOrCreate([
            'email' => 'superadmin@gmail.com'
        ], [
            'fname' => 'Super Admin',
            'lname' => 'Super Admin',
            'mname' => 'Super Admin',
            'email' => 'superadmin@gmail.com',
            'username' => 'superadmin',
            'contact' => '9999999991',
            'password' => Hash::make('12345678'),
        ]);
        $user->assignRole([$superAdminRole->id]);



        // Admin Seeder ##
        $adminRole = Role::updateOrCreate(['name' => 'Admin']);
        // $permissions = Permission::pluck('id', 'id')->all();
        // $adminRole->syncPermissions($permissions);

        $user = User::updateOrCreate([
            'email' => 'admin@gmail.com'
        ], [
            'fname' => 'Admin',
            'lname' => 'Admin',
            'mname' => 'Admin',
            'email' => 'admin@gmail.com',
            'username' => 'admin',
            'contact' => '9999999992',
            'password' => Hash::make('12345678')
        ]);
        $user->assignRole([$adminRole->id]);


        Role::updateOrCreate(['name' => 'DMC']);
        Role::updateOrCreate(['name' => 'Department']);
        Role::updateOrCreate(['name' => 'Home Department']);

        // Create separate users for each role with all permissions
        $allPermissions = Permission::pluck('id', 'id')->all();
        $rolesData = [
            ['name' => 'Department Clerk', 'email' => 'deptclerk@gmail.com', 'username' => 'deptclerk', 'contact' => '9999999993'],
            ['name' => 'Secretary Clerk', 'email' => 'secclerk@gmail.com', 'username' => 'secclerk', 'contact' => '9999999994'],
            ['name' => 'Head Clerk', 'email' => 'headclerk@gmail.com', 'username' => 'headclerk', 'contact' => '9999999995'],
            ['name' => 'Office Superintendent', 'email' => 'officesup@gmail.com', 'username' => 'officesup', 'contact' => '9999999996'],
            ['name' => 'Deputy Secretary', 'email' => 'depsecretary@gmail.com', 'username' => 'depsecretary', 'contact' => '9999999997'],
            ['name' => 'Secretary', 'email' => 'secretary@gmail.com', 'username' => 'secretary', 'contact' => '9999999998'],
            ['name' => 'Mayor', 'email' => 'mayor@gmail.com', 'username' => 'mayor', 'contact' => '9999999999'],
        ];
        
        foreach ($rolesData as $roleData) {
            $role = Role::updateOrCreate(['name' => $roleData['name']]);
            $role->syncPermissions($allPermissions);
            
            $user = User::updateOrCreate([
                'email' => $roleData['email']
            ], [
                'fname' => $roleData['name'],
                'lname' => 'User',
                'mname' => 'User',
                'email' => $roleData['email'],
                'username' => $roleData['username'],
                'contact' => $roleData['contact'],
                'password' => Hash::make('12345678')
            ]);
            $user->assignRole([$role->id]);
        }
    }
}
