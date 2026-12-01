<?php

use App\Http\Controllers\AcademicResultsReportController;
use App\Http\Controllers\AcademicYearController;
use App\Http\Controllers\AdmissionController;
use App\Http\Controllers\AdmissionDocumentController;
use App\Http\Controllers\AdmissionFollowUpController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceReportController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BookCopyController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DesignationController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\ExamMarkController;
use App\Http\Controllers\FeeController;
use App\Http\Controllers\FeeHeadController;
use App\Http\Controllers\FeeStructureController;
use App\Http\Controllers\FinancialReportController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\GuardianAccountController;
use App\Http\Controllers\HomeworkController;
use App\Http\Controllers\InternalStaffAccounts\AccountSlipController;
use App\Http\Controllers\InternalStaffAccounts\AccountStatusController;
use App\Http\Controllers\InternalStaffAccounts\BulkAccountController;
use App\Http\Controllers\InternalStaffAccounts\InternalStaffAccountController;
use App\Http\Controllers\InventoryItemController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\LibraryLoanController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\PublicEnquiryController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportCardController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RequirementController;
use App\Http\Controllers\ResultController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SchoolClassController;
use App\Http\Controllers\SchoolSettingsController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentDocumentController;
use App\Http\Controllers\StudentIdCardController;
use App\Http\Controllers\StudentImportController;
use App\Http\Controllers\StudentNoteController;
use App\Http\Controllers\StudentSupplyController;
use App\Http\Controllers\StudentTransferController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SuppliesDashboardController;
use App\Http\Controllers\TeacherAssignmentController;
use App\Http\Controllers\TimetableController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');
Route::get('/enquiry', [PublicEnquiryController::class, 'create'])->name('public-enquiry.create');
Route::post('/enquiry', [PublicEnquiryController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('public-enquiry.store');

Route::middleware('can:settings.view')->group(function (): void {
    Route::get('/settings', [SchoolSettingsController::class, 'index'])->name('settings.index');
    Route::get('/settings/school', [SchoolSettingsController::class, 'school'])->name('settings.school');
    Route::get('/settings/grading', [SchoolSettingsController::class, 'grading'])->name('settings.grading');
    Route::get('/settings/fees', [SchoolSettingsController::class, 'fees'])->name('settings.fees');
    Route::get('/settings/notifications', [SchoolSettingsController::class, 'notifications'])->name('settings.notifications');
});

Route::put('/settings/school', [SchoolSettingsController::class, 'updateSchool'])->name('settings.school.update');
Route::put('/settings/grading', [SchoolSettingsController::class, 'updateGrading'])->name('settings.grading.update');
Route::put('/settings/fees', [SchoolSettingsController::class, 'updateFees'])->name('settings.fees.update');
Route::put('/settings/notifications', [SchoolSettingsController::class, 'updateNotifications'])->name('settings.notifications.update');

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/global-search', GlobalSearchController::class)->name('global-search');
    Route::get('/academic-years', [AcademicYearController::class, 'index'])->name('academic-years.index');
    Route::get('/academic-years/create', [AcademicYearController::class, 'create'])->name('academic-years.create');
    Route::post('/academic-years', [AcademicYearController::class, 'store'])->name('academic-years.store');
    Route::get('/academic-years/{academicYear}', [AcademicYearController::class, 'show'])->name('academic-years.show');
    Route::get('/academic-years/{academicYear}/edit', [AcademicYearController::class, 'edit'])->name('academic-years.edit');
    Route::patch('/academic-years/{academicYear}', [AcademicYearController::class, 'update'])->name('academic-years.update');
    Route::delete('/academic-years/{academicYear}', [AcademicYearController::class, 'destroy'])->name('academic-years.destroy');
    Route::post('/academic-years/{academicYear}/activate', [AcademicYearController::class, 'activate'])->name('academic-years.activate');
    Route::post('/academic-years/{academicYear}/complete', [AcademicYearController::class, 'complete'])->name('academic-years.complete');
    Route::post('/academic-years/{academicYear}/lock', [AcademicYearController::class, 'lock'])->name('academic-years.lock');
    Route::post('/academic-years/{academicYear}/terms', [AcademicYearController::class, 'storeTerm'])->name('academic-years.terms.store');
    Route::patch('/academic-years/{academicYear}/terms/{term}', [AcademicYearController::class, 'updateTerm'])
        ->scopeBindings()->name('academic-years.terms.update');
    Route::delete('/academic-years/{academicYear}/terms/{term}', [AcademicYearController::class, 'destroyTerm'])
        ->scopeBindings()->name('academic-years.terms.destroy');

    Route::resource('classes', SchoolClassController::class)
        ->parameters(['classes' => 'schoolClass']);
    Route::put('/classes/{schoolClass}/subjects', [SchoolClassController::class, 'syncSubjects'])
        ->name('classes.subjects.sync');
    Route::resource('classes.sections', SectionController::class)
        ->shallow()
        ->except(['index'])
        ->parameters(['classes' => 'schoolClass', 'sections' => 'section']);

    Route::post('/sections/{section}/teacher-assignments', [TeacherAssignmentController::class, 'storeSection'])->name('sections.teacher-assignments.store');
    Route::post('/sections/{section}/subject-assignments', [TeacherAssignmentController::class, 'storeSubject'])->name('sections.subject-assignments.store');
    Route::delete('/sections/{section}/teacher-assignments/{assignment}', [TeacherAssignmentController::class, 'destroySection'])
        ->name('sections.teacher-assignments.destroy');
    Route::delete('/sections/{section}/subject-assignments/{assignment}', [TeacherAssignmentController::class, 'destroySubject'])
        ->name('sections.subject-assignments.destroy');

    Route::resource('attendance', AttendanceController::class)->except(['update']);

    Route::get('/reports/attendance', [AttendanceReportController::class, 'index'])->middleware('can:reports.view')->name('reports.attendance.index');
    Route::get('/reports/attendance/export', [AttendanceReportController::class, 'export'])->middleware('can:reports.export')->name('reports.attendance.export');
    Route::get('/reports/academic', [AcademicResultsReportController::class, 'index'])->middleware('can:results.view')->name('reports.academic.index');
    Route::get('/reports/academic/export', [AcademicResultsReportController::class, 'export'])->middleware('can:results.view')->name('reports.academic.export');
    Route::get('/reports/financial', [FinancialReportController::class, 'index'])->middleware('can:reports.financial.view')->name('reports.financial.index');
    Route::get('/reports/financial/export', [FinancialReportController::class, 'export'])->middleware('can:reports.financial.export')->name('reports.financial.export');
    Route::get('/reports/financial/outstanding', [FinancialReportController::class, 'outstanding'])->middleware('can:reports.financial.view')->name('reports.financial.outstanding');
    Route::get('/reports/financial/outstanding/export', [FinancialReportController::class, 'exportOutstanding'])->middleware('can:reports.financial.export')->name('reports.financial.outstanding.export');

    Route::resource('certificates', CertificateController::class)
        ->parameters(['certificates' => 'certificateRequest']);
    Route::post('/certificates/issue', [CertificateController::class, 'issue'])->name('certificates.issue');
    Route::post('/certificates/{certificateRequest}/review', [CertificateController::class, 'review'])->name('certificates.review');
    Route::post('/certificates/{certificateRequest}/cancel', [CertificateController::class, 'cancel'])->name('certificates.cancel');
    Route::post('/certificates/{certificateRequest}/revoke', [CertificateController::class, 'revoke'])->name('certificates.revoke');

    Route::resource('timetable', TimetableController::class)
        ->parameters(['timetable' => 'timetableSlot']);

    Route::get('/leave-requests', [LeaveRequestController::class, 'index'])->name('leave-requests.index');
    Route::post('/leave-requests', [LeaveRequestController::class, 'store'])->name('leave-requests.store');
    Route::post('/leave-requests/{leaveRequest}/review', [LeaveRequestController::class, 'review'])->name('leave-requests.review');
    Route::post('/leave-requests/{leaveRequest}/cancel', [LeaveRequestController::class, 'cancel'])->name('leave-requests.cancel');

    Route::resource('homework', HomeworkController::class)->parameters(['homework' => 'homeworkAssignment']);
    Route::post('/homework/{homeworkAssignment}/submissions', [HomeworkController::class, 'submit'])->name('homework.submissions.store');
    Route::patch('/homework/{homeworkAssignment}/submissions/{homeworkSubmission}/grade', [HomeworkController::class, 'grade'])->name('homework.submissions.grade');

    Route::resource('exams', ExamController::class);
    Route::post('/exams/{exam}/publish', [ExamController::class, 'publish'])->name('exams.publish');
    Route::post('/exams/{exam}/reopen', [ExamController::class, 'reopen'])->name('exams.reopen');
    Route::get('/exams/{exam}/report-cards', [ReportCardController::class, 'index'])->name('exams.report-cards.index');
    Route::get('/exams/{exam}/report-cards/{student}', [ReportCardController::class, 'show'])->name('exams.report-cards.show');
    Route::post('/exams/{exam}/report-cards/class-scores', [ReportCardController::class, 'saveClassScores'])->name('exams.report-cards.class-scores');
    Route::post('/exams/{exam}/report-cards/save', [ReportCardController::class, 'save'])->name('exams.report-cards.save');
    // Mark entry for one exam subject
    Route::get('/exams/{exam}/subjects/{examSubject}/marks', [ExamMarkController::class, 'edit'])->name('exams.marks.edit');
    Route::post('/exams/{exam}/subjects/{examSubject}/marks', [ExamMarkController::class, 'store'])->name('exams.marks.store');
    // Published results (students and parents)
    Route::get('/results', [ResultController::class, 'index'])->name('results.index');
    Route::get('/results/students/{student}/book-requirements/download', [ResultController::class, 'downloadBookRequirements'])->name('results.book-requirements.download');
    Route::get('/results/{exam}', [ResultController::class, 'show'])->name('results.show');
    // Parents / students (portal) — next to the other /results routes
    Route::get('/results/{exam}/report-card', [ResultController::class, 'reportCard'])->name('results.report-card.show');
    Route::get('/results/{exam}/report-card/download', [ResultController::class, 'downloadReportCard'])->name('results.report-card.download');

    Route::get('/fees', [FeeController::class, 'index'])->name('fees.index');

    Route::get('/fee-heads/export', [FeeHeadController::class, 'export'])->name('fee-heads.export');
    Route::post('/fee-heads/import', [FeeHeadController::class, 'import'])->name('fee-heads.import');
    Route::resource('fee-heads', FeeHeadController::class)->parameters(['fee-heads' => 'feeHead']);

    Route::resource('fee-structures', FeeStructureController::class)->except('show')->parameters(['fee-structures' => 'feeStructure']);
    Route::get('/invoices/generate', [InvoiceController::class, 'generateForm'])->name('invoices.generate.form');
    Route::post('/invoices/generate', [InvoiceController::class, 'generate'])->name('invoices.generate');
    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::post('/invoices/{invoice}/payments', [PaymentController::class, 'store'])->name('invoices.payments.store');
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');

    Route::get('/library', [LibraryController::class, 'index'])->name('library.index');
    Route::resource('library/books', BookController::class)
        ->names('library.books')
        ->parameters(['books' => 'book']);
    Route::post('/library/books/{book}/copies', [BookController::class, 'addCopies'])->name('library.books.copies.store');
    Route::patch('/library/copies/{bookCopy}', [BookCopyController::class, 'update'])->name('library.copies.update');
    Route::delete('/library/copies/{bookCopy}', [BookCopyController::class, 'destroy'])->name('library.copies.destroy');
    Route::post('/library/copies/{bookCopy}/issue', [BookCopyController::class, 'issue'])->name('library.copies.issue');
    Route::get('/library/students', [LibraryLoanController::class, 'students'])->name('library.students.search');
    Route::get('/library/loans', [LibraryLoanController::class, 'index'])->name('library.loans.index');
    Route::post('/library/loans/{libraryLoan}/return', [LibraryLoanController::class, 'recordReturn'])->name('library.loans.return');
    Route::post('/library/loans/{libraryLoan}/renew', [LibraryLoanController::class, 'renew'])->name('library.loans.renew');

    Route::resource('notices', NoticeController::class);
    Route::post('/notices/{notice}/publish', [NoticeController::class, 'publish'])->name('notices.publish');
    Route::post('/notices/{notice}/withdraw', [NoticeController::class, 'withdraw'])->name('notices.withdraw');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notificationId}/open', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{notificationId}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    Route::resource('subjects', SubjectController::class);

    Route::get('/staff/create', [StaffController::class, 'create'])->name('staff.create');
    Route::resource('staff', StaffController::class)->except(['create', 'edit']);
    Route::get('/staff/{staff}/edit', [StaffController::class, 'edit'])->name('staff.edit');

    Route::middleware('can:staff.internal_accounts.manage')->group(function (): void {
        Route::get('/internal-staff-accounts/create', [InternalStaffAccountController::class, 'create'])->name('internal-staff-accounts.create');
        Route::post('/internal-staff-accounts', [InternalStaffAccountController::class, 'store'])->name('internal-staff-accounts.store');
        Route::get('/internal-staff-accounts/bulk', [BulkAccountController::class, 'index'])->name('internal-staff-accounts.bulk.index');
        Route::post('/internal-staff-accounts/bulk', [BulkAccountController::class, 'store'])->name('internal-staff-accounts.bulk.store');
    });
    Route::middleware('can:staff.internal_accounts.view')->group(function (): void {
        Route::get('/internal-staff-accounts', [InternalStaffAccountController::class, 'index'])->name('internal-staff-accounts.index');
        Route::get('/internal-staff-accounts/settings', [InternalStaffAccountController::class, 'settings'])->name('internal-staff-accounts.settings');
        Route::get('/internal-staff-accounts/export', [InternalStaffAccountController::class, 'export'])
            ->middleware('can:staff.internal_accounts.export')
            ->name('internal-staff-accounts.export');
        Route::get('/internal-staff-accounts/{internalStaffAccount}', [InternalStaffAccountController::class, 'show'])->name('internal-staff-accounts.show');
        Route::get('/internal-staff-accounts/{internalStaffAccount}/slip', [AccountSlipController::class, 'show'])->name('internal-staff-accounts.slip');
    });
    Route::middleware('can:staff.internal_accounts.manage')->group(function (): void {
        Route::get('/internal-staff-accounts/{internalStaffAccount}/edit', [InternalStaffAccountController::class, 'edit'])->name('internal-staff-accounts.edit');
        Route::put('/internal-staff-accounts/{internalStaffAccount}', [InternalStaffAccountController::class, 'update'])->name('internal-staff-accounts.update');
        Route::patch('/internal-staff-accounts/{internalStaffAccount}/status', [AccountStatusController::class, 'update'])->name('internal-staff-accounts.status.update');
        Route::post('/internal-staff-accounts/{internalStaffAccount}/reset-password', [AccountStatusController::class, 'resetPassword'])
            ->middleware('throttle:5,1')
            ->name('internal-staff-accounts.reset-password');
    });

    Route::resource('departments', DepartmentController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
    Route::resource('designations', DesignationController::class)->only(['index', 'store', 'show', 'update', 'destroy']);

    Route::get('/promotions', [PromotionController::class, 'index'])->name('promotions.index');
    Route::get('/promotions/create', [PromotionController::class, 'create'])->name('promotions.create');
    Route::post('/promotions', [PromotionController::class, 'store'])->name('promotions.store');
    Route::get('/promotions/{promotion}', [PromotionController::class, 'show'])->name('promotions.show');
    Route::post('/promotions/{promotion}/reverse', [PromotionController::class, 'reverse'])->name('promotions.reverse');

    Route::get('/students/export', [StudentController::class, 'export'])->name('students.export');
    Route::get('/students/import', [StudentImportController::class, 'create'])->name('students.import.create');
    Route::get('/students/import/template', [StudentImportController::class, 'template'])->name('students.import.template');

    Route::get('/students/import/preview/{token}', [StudentImportController::class, 'preview'])->whereUuid('token')->name('students.import.preview');
    Route::post('/students/import/{token}/confirm', [StudentImportController::class, 'confirm'])->whereUuid('token')->name('students.import.confirm');
    Route::delete('/students/import/{token}', [StudentImportController::class, 'cancel'])->whereUuid('token')->name('students.import.cancel');

    Route::post('/students/import', [StudentImportController::class, 'store'])->name('students.import.store');
    Route::resource('students', StudentController::class);
    Route::post('/students/{student}/enrolments', [StudentController::class, 'storeEnrolment'])->name('students.enrolments.store');
    Route::get('/students/{student}/id-card', StudentIdCardController::class)->name('students.id-card');
    Route::post('/students/{student}/transfers', [StudentTransferController::class, 'store'])->name('students.transfers.store');
    Route::get('/students/{student}/photo', [StudentDocumentController::class, 'photo'])->name('students.photo');
    Route::post('/students/{student}/documents', [StudentDocumentController::class, 'store'])->name('students.documents.store');
    Route::get('/students/{student}/documents/{document}', [StudentDocumentController::class, 'download'])->name('students.documents.download');
    Route::post('/students/{student}/guardians/{guardian}/account', [GuardianAccountController::class, 'link'])->scopeBindings()->name('students.guardians.account.link');
    Route::delete('/students/{student}/guardians/{guardian}/account', [GuardianAccountController::class, 'unlink'])->scopeBindings()->name('students.guardians.account.unlink');
    Route::post('/students/{student}/guardians/{guardian}/account/invite', [GuardianAccountController::class, 'invite'])->scopeBindings()->name('students.guardians.account.invite');
    Route::get('/students/{student}/notes/{note}/attachment', [StudentNoteController::class, 'download'])->name('students.notes.attachment');
    Route::resource('students.notes', StudentNoteController::class)->scoped();
    Route::post('/students/{student}/guardians/{guardian}/account/resend', [GuardianAccountController::class, 'resend'])
        ->scopeBindings()
        ->name('students.guardians.account.resend');

    Route::resource('admissions', AdmissionController::class);
    Route::patch('/admissions/{admission}/status', [AdmissionController::class, 'transition'])->name('admissions.transition');
    Route::post('/admissions/{admission}/documents', [AdmissionDocumentController::class, 'store'])->name('admissions.documents.store');
    Route::get('/admissions/{admission}/documents/{document}', [AdmissionDocumentController::class, 'download'])->name('admissions.documents.download');
    Route::post('/admissions/{admission}/follow-ups', [AdmissionFollowUpController::class, 'store'])->name('admissions.follow-ups.store');
    Route::patch('/admission-follow-ups/{followUp}/complete', [AdmissionFollowUpController::class, 'complete'])->name('admissions.follow-ups.complete');

    Route::resource('users', UserController::class)->only(['index', 'show', 'edit', 'update', 'destroy']);

    Route::get('/roles', [RoleController::class, 'index'])->middleware('can:roles.view')->name('roles.index');
    Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
    Route::put('/roles/{role}/permissions', [RoleController::class, 'update'])->name('roles.permissions.update');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->middleware('can:roles.delete')->name('roles.destroy');
    Route::get('/permissions', [PermissionController::class, 'index'])->middleware('can:permissions.view')->name('permissions.index');
    Route::post('/permissions', [PermissionController::class, 'store'])->name('permissions.store');
    Route::delete('/permissions/{permission}', [PermissionController::class, 'destroy'])->middleware('can:permissions.delete')->name('permissions.destroy');
    Route::get('/audit-logs', [AuditLogController::class, 'index'])
        ->middleware('can:audit_logs.view')
        ->name('audit-logs.index');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::get('/profile/password', [PasswordController::class, 'edit'])->name('profile.password.edit');
    Route::put('/profile/password', [PasswordController::class, 'update'])->name('profile.password.update');
    Route::post('/students/{student}/reset-password', [StudentController::class, 'resetPassword'])->name('students.reset-password');
});

Route::prefix('supplies')->name('supplies.')->group(function (): void {
    Route::get('/', [SuppliesDashboardController::class, 'index'])->name('dashboard');

    // Inventory items and their stock
    Route::resource('items', InventoryItemController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update'])->parameters(['items' => 'item']);
    Route::get('items/{item}/adjust', [InventoryItemController::class, 'adjust'])->name('items.adjust');
    Route::post('items/{item}/adjust', [InventoryItemController::class, 'storeAdjustment'])->name('items.adjust.store');
    Route::get('stock-movements', [StockMovementController::class, 'index'])->name('movements.index');
    Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy'])->parameters(['categories' => 'category']);

    // Suppliers and stock purchases
    Route::resource('suppliers', SupplierController::class)->except('destroy')->parameters(['suppliers' => 'supplier']);
    Route::resource('purchases', PurchaseController::class)->only(['index', 'create', 'store', 'show'])->parameters(['purchases' => 'purchase']);
    Route::post('purchases/{purchase}/reverse', [PurchaseController::class, 'reverse'])->name('purchases.reverse');

    // Student sales
    Route::get('students/search', [StudentSupplyController::class, 'search'])->name('students.search');
    Route::get('students/{student}', [StudentSupplyController::class, 'show'])->name('students.show');
    Route::resource('sales', SaleController::class)->only(['index', 'create', 'store', 'show'])->parameters(['sales' => 'sale']);
    Route::get('sales/{sale}/receipt', [SaleController::class, 'receipt'])->name('sales.receipt');
    Route::post('sales/{sale}/payments', [SaleController::class, 'storePayment'])->name('sales.payments.store');
    Route::post('sales/{sale}/return', [SaleController::class, 'returnItems'])->name('sales.return');
    Route::post('sales/{sale}/cancel', [SaleController::class, 'cancel'])->name('sales.cancel');
    Route::post('sales/{sale}/items/{saleItem}/deliver', [SaleController::class, 'deliver'])->scopeBindings()->name('sales.items.deliver');

    // Class requirements
    Route::resource('requirements', RequirementController::class)->except('show')->parameters(['requirements' => 'requirement']);
    Route::post('requirements/{requirement}/external', [RequirementController::class, 'markExternal'])->name('requirements.external');
    Route::delete('requirements/{requirement}/external', [RequirementController::class, 'unmarkExternal'])->name('requirements.external.remove');

    // Reports
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');
});
