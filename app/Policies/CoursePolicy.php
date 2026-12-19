<?php
namespace App\Policies;
use App\Models\Course;
use App\Models\User;
class CoursePolicy
{
    public function view(User $user, Course $course): bool
    {
        return $user->isAdmin() || $course->isTaughtBy($user) || $course->hasStudent($user);
    }
    public function manage(User $user, Course $course): bool
    {
        return $user->isAdmin() || $course->isTaughtBy($user);
    }
}
