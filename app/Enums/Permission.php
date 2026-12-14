<?php

namespace App\Enums;

/** Every permission the application checks, named `resource.ability`. */
enum Permission: string
{
    case AdminAccess = 'admin.access';
    case UsersView = 'users.view';
    case UsersCreate = 'users.create';
    case UsersUpdate = 'users.update';
    case RolesView = 'roles.view';
    case RolesCreate = 'roles.create';
    case RolesUpdate = 'roles.update';
    case RolesDelete = 'roles.delete';
    case SettingsView = 'settings.view';
    case SettingsUpdate = 'settings.update';
    case AuditView = 'audit.view';
    case ContentView = 'content.view';
    case ContentCreate = 'content.create';
    case ContentUpdate = 'content.update';
    case ContentPublish = 'content.publish';
    case ContentDelete = 'content.delete';
    case LeadsView = 'leads.view';
    case LeadsUpdate = 'leads.update';
    case LeadsDelete = 'leads.delete';
    case ClientsView = 'clients.view';
    case ClientsCreate = 'clients.create';
    case ClientsUpdate = 'clients.update';
    case ClientsDelete = 'clients.delete';
    case ClientsExport = 'clients.export';
    case ClientsInvite = 'clients.invite';
    case EmployeesView = 'employees.view';
    case EmployeesCreate = 'employees.create';
    case EmployeesUpdate = 'employees.update';
    case EmployeesFinancials = 'employees.financials';
    case ProjectsView = 'projects.view';
    case ProjectsViewAll = 'projects.view_all';
    case ProjectsCreate = 'projects.create';
    case ProjectsUpdate = 'projects.update';
    case ProjectsDelete = 'projects.delete';
    case ProjectsFinancials = 'projects.financials';
    case ProjectsManageProgress = 'projects.manage_progress';
    case TasksManage = 'tasks.manage';
    case InvoicesView = 'invoices.view';
    case InvoicesManage = 'invoices.manage';
    case ExpensesView = 'expenses.view';
    case ExpensesManage = 'expenses.manage';
    case QuotationsView = 'quotations.view';
    case QuotationsManage = 'quotations.manage';
    case ContractsView = 'contracts.view';
    case ContractsManage = 'contracts.manage';

    /**
     * What a person also needs before this permission can be used at all: the admin area, and
     * the screen it acts on.
     *
     * @return list<string>
     */
    public function requires(): array
    {
        if ($this === self::AdminAccess) {
            return [];
        }

        $resource = explode('.', $this->value)[0];
        $view = self::tryFrom(($resource === 'tasks' ? 'projects' : $resource).'.view');

        return $view === null || $view === $this
            ? [self::AdminAccess->value]
            : [self::AdminAccess->value, $view->value];
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
