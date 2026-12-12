<?php
namespace App\Core;

use App\Models\Admin;
use App\Models\Student;
use App\Models\User;

/**
 * «factory» Builds the right User subclass from a users row.
 */
class UserFactory
{
    public static function create(array $row): User
    {
        $user = ($row['role'] ?? 'student') === 'admin' ? new Admin() : new Student();
        $user->fill($row);
        return $user;
    }
}
