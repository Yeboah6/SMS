<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignTeacherToSectionRequest;
use App\Http\Requests\AssignTeacherToSubjectRequest;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Subject;
use App\Models\TeacherClassAssignment;
use App\Models\TeacherSubjectAssignment;
use App\Services\AcademicStructureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TeacherAssignmentController extends Controller
{
    public function storeSection(
        AssignTeacherToSectionRequest $request,
        Section $section,
        AcademicStructureService $service,
    ): RedirectResponse {
        $staff = Staff::query()->findOrFail($request->validated('staff_id'));
        $service->assignTeacherToSection($staff, $section);

        return back()->with('status', 'Teacher assigned to section.');
    }

    public function storeSubject(
        AssignTeacherToSubjectRequest $request,
        Section $section,
        AcademicStructureService $service,
    ): RedirectResponse {
        $data = $request->validated();
        $staff = Staff::query()->findOrFail($data['staff_id']);
        $subject = Subject::query()->findOrFail($data['subject_id']);
        $service->assignTeacherToSubject($staff, $section, $subject);

        return back()->with('status', 'Teacher assigned to subject.');
    }

    public function destroySection(
        Request $request,
        Section $section,
        TeacherClassAssignment $assignment,
        AcademicStructureService $service,
    ): RedirectResponse {
        abort_unless($request->user()->can('teacher_assignments.manage'), 403);
        abort_unless($assignment->section_id === $section->id, 404);

        $subjectsRemoved = $service->unassignTeacherFromSection($assignment);

        return back()->with('status', $subjectsRemoved > 0
            ? "Teacher removed from section and {$subjectsRemoved} subject ".($subjectsRemoved === 1 ? 'assignment' : 'assignments').'.'
            : 'Teacher removed from section.');
    }

    public function destroySubject(
        Request $request,
        Section $section,
        TeacherSubjectAssignment $assignment,
        AcademicStructureService $service,
    ): RedirectResponse {
        abort_unless($request->user()->can('teacher_assignments.manage'), 403);
        abort_unless($assignment->section_id === $section->id, 404);

        $service->unassignTeacherFromSubject($assignment);

        return back()->with('status', 'Teacher removed from subject.');
    }
}
