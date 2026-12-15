<?php

use App\Enums\Permission;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\ContractController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\EmailController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\InboxController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\LeadController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\MilestoneController;
use App\Http\Controllers\Admin\PartnerController;
use App\Http\Controllers\Admin\PayoutController;
use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Admin\QuotationController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TaskController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserEmailController;
use App\Http\Controllers\ClientPreviewController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Middleware\LogActivity;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', LogActivity::class, 'can:'.Permission::AdminAccess->value])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::post('users/{user}/impersonate', [ImpersonationController::class, 'start'])->name('users.impersonate');
        Route::resource('users', UserController::class)
            ->only(['index', 'create', 'store', 'edit', 'update'])
            ->middlewareFor('index', 'can:'.Permission::UsersView->value)
            ->middlewareFor(['create', 'store'], 'can:'.Permission::UsersCreate->value)
            ->middlewareFor(['edit', 'update'], 'can:'.Permission::UsersUpdate->value);

        Route::controller(UserEmailController::class)->middleware('can:'.Permission::UsersUpdate->value)
            ->prefix('users/{user}/email')->name('users.email.')->group(function () {
                Route::get('/', 'create')->name('create');
                Route::post('/', 'store')->middleware('throttle:20,1')->name('store');
            });

        Route::controller(InboxController::class)->middleware('can:'.Permission::UsersUpdate->value)
            ->prefix('inbox')->name('inbox.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('{uid}', 'show')->whereNumber('uid')->name('show');
                Route::get('{uid}/attachments/{position}', 'attachment')->whereNumber(['uid', 'position'])->name('attachment');
                Route::post('{uid}/reply', 'reply')->whereNumber('uid')->middleware('throttle:20,1')->name('reply');
            });

        Route::get('emails', EmailController::class)->middleware('can:'.Permission::UsersUpdate->value)->name('emails.index');

        Route::resource('roles', RoleController::class)
            ->except('show')
            ->middlewareFor('index', 'can:'.Permission::RolesView->value)
            ->middlewareFor(['create', 'store'], 'can:'.Permission::RolesCreate->value)
            ->middlewareFor(['edit', 'update'], 'can:'.Permission::RolesUpdate->value)
            ->middlewareFor('destroy', 'can:'.Permission::RolesDelete->value);

        Route::controller(ContentController::class)->prefix('content/{type}')->name('content.')->whereNumber('id')->group(function () {
            Route::get('/', 'index')->middleware('can:'.Permission::ContentView->value)->name('index');
            Route::get('create', 'create')->middleware('can:'.Permission::ContentCreate->value)->name('create');
            Route::post('/', 'store')->middleware('can:'.Permission::ContentCreate->value)->name('store');
            Route::get('{id}/edit', 'edit')->middleware('can:'.Permission::ContentUpdate->value)->name('edit');
            Route::put('{id}', 'update')->middleware('can:'.Permission::ContentUpdate->value)->name('update');
            Route::delete('{id}', 'destroy')->middleware('can:'.Permission::ContentDelete->value)->name('destroy');
        });

        Route::middleware('can:'.Permission::LeadsView->value)->group(function () {
            Route::get('leads', [LeadController::class, 'index'])->name('leads.index');
            Route::get('leads/{lead}', [LeadController::class, 'show'])->name('leads.show');
            Route::get('attachments/{attachment}', [LeadController::class, 'download'])->name('attachments.download');
            Route::get('messages', [MessageController::class, 'index'])->name('messages.index');
        });
        Route::middleware('can:'.Permission::LeadsUpdate->value)->group(function () {
            Route::put('leads/{lead}', [LeadController::class, 'update'])->name('leads.update');
            Route::put('messages/{message}', [MessageController::class, 'update'])->name('messages.update');
        });
        Route::middleware('can:'.Permission::LeadsDelete->value)->group(function () {
            Route::delete('leads/{lead}', [LeadController::class, 'destroy'])->name('leads.destroy');
            Route::delete('messages/{message}', [MessageController::class, 'destroy'])->name('messages.destroy');
        });

        Route::post('clients/{client}/portal', [ClientPreviewController::class, 'start'])
            ->middleware('can:'.Permission::ClientsView->value)->name('clients.preview');

        Route::controller(ClientController::class)->prefix('clients')->name('clients.')->group(function () {
            $can = fn (Permission $permission): string => 'can:'.$permission->value;

            Route::get('/', 'index')->middleware($can(Permission::ClientsView))->name('index');
            Route::get('export', 'export')->middleware($can(Permission::ClientsExport))->name('export');
            Route::get('create', 'create')->middleware($can(Permission::ClientsCreate))->name('create');
            Route::post('/', 'store')->middleware($can(Permission::ClientsCreate))->name('store');
            Route::get('{client}', 'show')->whereNumber('client')->middleware($can(Permission::ClientsView))->name('show');
            Route::get('{client}/avatar', 'avatar')->middleware($can(Permission::ClientsView))->name('avatar');
            Route::get('{client}/documents/{attachment}', 'downloadDocument')->middleware($can(Permission::ClientsView))->name('documents.download');
            Route::get('{client}/edit', 'edit')->middleware($can(Permission::ClientsUpdate))->name('edit');
            Route::put('{client}', 'update')->middleware($can(Permission::ClientsUpdate))->name('update');
            Route::post('{client}/communications', 'storeCommunication')->middleware($can(Permission::ClientsUpdate))->name('communications.store');
            Route::post('{client}/documents', 'storeDocument')->middleware($can(Permission::ClientsUpdate))->name('documents.store');
            Route::delete('{client}/documents/{attachment}', 'destroyDocument')->middleware($can(Permission::ClientsUpdate))->name('documents.destroy');
            Route::delete('{client}/communications/{communication}', 'destroyCommunication')->middleware($can(Permission::ClientsUpdate))->name('communications.destroy');
            Route::post('{client}/invite', 'invite')->middleware($can(Permission::ClientsInvite))->name('invite');
            Route::delete('{client}', 'destroy')->middleware($can(Permission::ClientsDelete))->name('destroy');
            Route::put('{client}/restore', 'restore')->middleware($can(Permission::ClientsDelete))->name('restore');
        });

        Route::resource('employees', EmployeeController::class)
            ->except('destroy')
            ->middlewareFor(['index', 'show'], 'can:'.Permission::EmployeesView->value)
            ->middlewareFor(['create', 'store'], 'can:'.Permission::EmployeesCreate->value)
            ->middlewareFor(['edit', 'update'], 'can:'.Permission::EmployeesUpdate->value);
        Route::get('employees/{employee}/avatar', [EmployeeController::class, 'avatar'])
            ->middleware('can:'.Permission::EmployeesView->value)->name('employees.avatar');
        Route::middleware('can:'.Permission::EmployeesUpdate->value)->group(function () {
            Route::post('departments', [DepartmentController::class, 'store'])->name('departments.store');
            Route::put('departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');
            Route::delete('departments/{department}', [DepartmentController::class, 'destroy'])->name('departments.destroy');
        });

        Route::controller(PartnerController::class)
            ->middleware(['can:'.Permission::ProjectsView->value, 'can:'.Permission::ProjectsFinancials->value])
            ->prefix('partners')->name('partners.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::put('{partner}', 'update')->name('update');
                Route::delete('{partner}', 'destroy')->name('destroy');
                Route::put('{partner}/restore', 'restore')->whereNumber('partner')->name('restore');
            });

        Route::controller(InvoiceController::class)->middleware('can:'.Permission::InvoicesView->value)
            ->prefix('invoices')->name('invoices.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::middleware('can:'.Permission::InvoicesManage->value)->group(function () {
                    Route::get('create', 'create')->name('create');
                    Route::post('/', 'store')->name('store');
                    Route::put('{invoice}/cancel', 'cancel')->name('cancel');
                    Route::put('{invoice}/publish', 'publish')->name('publish');
                    Route::get('{invoice}/design', 'design')->name('design.edit');
                    Route::put('{invoice}/design', 'saveDesign')->name('design.update');
                    Route::delete('{invoice}/design', 'resetDesign')->name('design.reset');
                    Route::post('{invoice}/payments', 'pay')->name('payments.store');
                    Route::put('{invoice}/payments/{payment}/void', 'void')->name('payments.void');
                    Route::put('{invoice}/payments/{payment}', 'updatePayment')->name('payments.update');
                });
                Route::get('{invoice}', 'show')->whereNumber('invoice')->name('show');
                Route::get('{invoice}/print', 'paper')->whereNumber('invoice')->name('print');
            });

        Route::controller(ExpenseController::class)->middleware('can:'.Permission::ExpensesView->value)
            ->prefix('expenses')->name('expenses.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('{expense}/receipt/{attachment}', 'receipt')->name('receipt');
                Route::middleware('can:'.Permission::ExpensesManage->value)->group(function () {
                    Route::post('/', 'store')->name('store');
                    // POST, not PUT: a replaced receipt is uploaded as multipart.
                    Route::post('{expense}', 'update')->name('update');
                    Route::put('{expense}/void', 'void')->name('void');
                });
            });

        Route::controller(QuotationController::class)->middleware('can:'.Permission::QuotationsView->value)
            ->prefix('quotations')->name('quotations.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::middleware('can:'.Permission::QuotationsManage->value)->group(function () {
                    Route::get('create', 'create')->name('create');
                    Route::post('/', 'store')->name('store');
                    Route::get('{quotation}/edit', 'edit')->name('edit');
                    Route::put('{quotation}', 'update')->name('update');
                    Route::put('{quotation}/send', 'send')->name('send');
                    Route::put('{quotation}/accept', 'accept')->name('accept');
                    Route::put('{quotation}/reject', 'reject')->name('reject');
                    Route::put('{quotation}/cancel', 'cancel')->name('cancel');
                    Route::post('{quotation}/project', 'convert')
                        ->middleware('can:'.Permission::ProjectsCreate->value)->name('convert');
                });
                Route::get('{quotation}', 'show')->whereNumber('quotation')->name('show');
                Route::get('{quotation}/print', 'paper')->whereNumber('quotation')->name('print');
            });

        Route::controller(ContractController::class)->middleware('can:'.Permission::ContractsView->value)
            ->prefix('contracts')->name('contracts.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::middleware('can:'.Permission::ContractsManage->value)->group(function () {
                    Route::get('create', 'create')->name('create');
                    Route::post('/', 'store')->name('store');
                    Route::get('{contract}/edit', 'edit')->name('edit');
                    Route::put('{contract}', 'update')->name('update');
                    Route::put('{contract}/send', 'send')->name('send');
                    Route::put('{contract}/accept', 'accept')->name('accept');
                    Route::put('{contract}/cancel', 'cancel')->name('cancel');
                    Route::post('{contract}/files', 'storeFile')->name('files.store');
                    Route::delete('{contract}/files/{attachment}', 'destroyFile')->name('files.destroy');
                });
                Route::get('{contract}', 'show')->whereNumber('contract')->name('show');
                Route::get('{contract}/print', 'paper')->whereNumber('contract')->name('print');
                Route::get('{contract}/files/{attachment}', 'downloadFile')->name('files.download');
                Route::get('{contract}/files/{attachment}/preview', 'previewFile')->name('files.preview');
            });

        Route::controller(PayoutController::class)
            ->middleware(['can:'.Permission::InvoicesManage->value, 'can:'.Permission::ProjectsFinancials->value])
            ->prefix('projects/{project}/payouts')->name('projects.payouts.')->group(function () {
                Route::post('/', 'store')->name('store');
                Route::put('{payout}/void', 'void')->name('void');
                Route::put('{payout}', 'update')->name('update');
            });

        // The permission opens the door; a policy then checks the particular project.
        Route::middleware('can:'.Permission::ProjectsView->value)->prefix('projects')->name('projects.')->group(function () {
            Route::controller(ProjectController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('create', 'create')->middleware('can:'.Permission::ProjectsCreate->value)->name('create');
                Route::post('/', 'store')->middleware('can:'.Permission::ProjectsCreate->value)->name('store');
                Route::get('{project}', 'show')->name('show');
                Route::get('{project}/edit', 'edit')->name('edit');
                Route::put('{project}', 'update')->name('update');
                Route::delete('{project}', 'destroy')->name('destroy');
                Route::put('{project}/progress', 'progress')->name('progress');
                Route::post('{project}/updates', 'storeUpdate')->name('updates.store');
                Route::post('{project}/files', 'storeFile')->name('files.store');
                Route::get('{project}/files/{attachment}', 'downloadFile')->name('files.download');
                Route::post('{project}/portfolio', 'publish')->name('portfolio');
                Route::put('{project}/restore', 'restore')->whereNumber('project')->name('restore');
                Route::delete('{project}/files/{attachment}', 'destroyFile')->name('files.destroy');
                Route::put('{project}/updates/{update}', 'updateUpdate')->name('updates.update');
                Route::delete('{project}/updates/{update}', 'destroyUpdate')->name('updates.destroy');
            });
            Route::controller(MilestoneController::class)->group(function () {
                Route::post('{project}/milestones', 'store')->name('milestones.store');
                Route::put('{project}/milestones/{milestone}', 'update')->name('milestones.update');
                Route::delete('{project}/milestones/{milestone}', 'destroy')->name('milestones.destroy');
            });
        });

        Route::controller(TaskController::class)->middleware('can:'.Permission::ProjectsView->value)
            ->prefix('tasks')->name('tasks.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('{task}', 'show')->name('show');
                Route::get('{task}/edit', 'edit')->name('edit');
                Route::put('{task}', 'update')->name('update');
                Route::delete('{task}', 'destroy')->name('destroy');
                Route::patch('{task}/move', 'move')->name('move');
                Route::post('{task}/comments', 'comment')->name('comments.store');
                Route::post('{task}/time', 'logTime')->name('time.store');
                Route::post('{task}/files', 'storeFile')->name('files.store');
                Route::get('{task}/files/{attachment}', 'downloadFile')->name('files.download');
                Route::delete('{task}/files/{attachment}', 'destroyFile')->name('files.destroy');
                Route::delete('{task}/time/{entry}', 'destroyTime')->name('time.destroy');
                Route::delete('{task}/comments/{comment}', 'destroyComment')->name('comments.destroy');
            });

        Route::get('settings', [SettingController::class, 'edit'])
            ->middleware('can:'.Permission::SettingsView->value)->name('settings.edit');
        Route::put('settings', [SettingController::class, 'update'])
            ->middleware('can:'.Permission::SettingsUpdate->value)->name('settings.update');

        Route::get('audit-logs', AuditLogController::class)
            ->middleware('can:'.Permission::AuditView->value)->name('audit-logs.index');
    });
