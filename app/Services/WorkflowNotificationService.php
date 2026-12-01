<?php

namespace App\Services;

use App\Models\Student;
use App\Models\User;
use App\Notifications\SchoolWorkflowNotification;
use Illuminate\Support\Collection;

class WorkflowNotificationService
{
    /**
     * @param  iterable<User>  $recipients
     */
    public function notifyUsers(iterable $recipients, string $title, string $body, string $url): void
    {
        collect($recipients)
            ->filter(fn (mixed $recipient): bool => $recipient instanceof User)
            ->unique('id')
            ->each(fn (User $recipient) => $recipient->notify(
                new SchoolWorkflowNotification($title, $body, $url),
            ));
    }

    /**
     * Notify each linked student and guardian account once.
     *
     * @param  iterable<Student>  $students
     */
    public function notifyStudents(
        iterable $students,
        string $title,
        string $body,
        string $url,
    ): void {
        $studentIds = collect($students)
            ->filter(fn (mixed $student): bool => $student instanceof Student)
            ->unique('id')
            ->pluck('id');
        $recipients = Student::query()
            ->whereKey($studentIds)
            ->with(['user', 'guardians.user'])
            ->get()
            ->flatMap(fn (Student $student): Collection => collect([$student->user])
                ->merge($student->guardians->pluck('user'))
                ->filter(fn (mixed $user): bool => $user instanceof User));

        $this->notifyUsers($recipients, $title, $body, $url);
    }
}
