<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * Define your route model bindings, pattern filters, etc.
     */
    public function boot(): void
    {
        parent::boot();
    }

    /**
     * Define the routes for the application.
     */
    public function map(): void
    {
        $this->mapApiRoutes();
        $this->mapWebRoutes();
    }

    /**
     * Define the "web" routes for the application.
     */
    protected function mapWebRoutes(): void
    {
        Route::middleware('web')
            ->group(base_path('routes/web.php'));
    }

    /**
     * Define the "api" routes for the application.
     */
    protected function mapApiRoutes(): void
    {
        Route::middleware('api')
            ->group(function () {
                $this->mapBackOfficeRoutes();
                $this->mapFrontOfficeRoutes();
                $this->mapCustomerRoutes();
            });
    }

    /**
     * Map back office routes - Individual route registrations generated automatically
     */
    protected function mapBackOfficeRoutes(): void
    {
        Route::as('api.back-offices.')
            ->prefix('api/back-offices')
            ->group(function () {
                Route::as('auth.')->prefix('auth')->group(base_path('routes/api/back-office/auth.php'));
                // Route::as('customer-auth.')->prefix('customer-auth')->group(base_path('routes/api/back-office/customer-auth.php'));
                Route::as('currencies.')->prefix('currencies')->group(base_path('routes/api/back-office/currency.php'));
                Route::as('countries.')->prefix('countries')->group(base_path('routes/api/back-office/country.php'));
                Route::as('permissions.')->prefix('permissions')->group(base_path('routes/api/back-office/permission.php'));
                Route::as('roles.')->prefix('roles')->group(base_path('routes/api/back-office/role.php'));
                Route::as('states.')->prefix('states')->group(base_path('routes/api/back-office/state.php'));
                Route::as('statuses.')->prefix('statuses')->group(base_path('routes/api/back-office/status.php'));
                Route::as('users.')->prefix('users')->group(base_path('routes/api/back-office/user.php'));
                Route::as('dbas.')->prefix('dbas')->group(base_path('routes/api/back-office/dba.php'));
                Route::as('dashboards.')->prefix('dashboards')->group(base_path('routes/api/back-office/dashboard.php'));
                Route::as('activity-logs.')->prefix('activity-logs')->group(base_path('routes/api/back-office/activity-log.php'));
                Route::as('reports.')->prefix('reports')->group(base_path('routes/api/back-office/report.php'));
                Route::as('equipment-types.')->prefix('equipment-types')->group(base_path('routes/api/back-office/equipment-type.php'));
                Route::as('manufacturers.')->prefix('manufacturers')->group(base_path('routes/api/back-office/manufacturer.php'));
                Route::as('equipment-models.')->prefix('equipment-models')->group(base_path('routes/api/back-office/equipment-model.php'));
                Route::as('equipments.')->prefix('equipments')->group(base_path('routes/api/back-office/equipment.php'));
                Route::as('attribute-types.')->prefix('attribute-types')->group(base_path('routes/api/back-office/attribute-type.php'));
                Route::as('attachments.')->prefix('attachments')->group(base_path('routes/api/back-office/attachment.php'));
                Route::as('teams.')->prefix('teams')->group(base_path('routes/api/back-office/team.php'));
                Route::as('leads.')->prefix('leads')->group(base_path('routes/api/back-office/lead.php'));
                Route::as('brands.')->prefix('brands')->group(base_path('routes/api/back-office/brand.php'));
                Route::as('sources.')->prefix('sources')->group(base_path('routes/api/back-office/source.php'));
                Route::as('shareable-links.')->prefix('shareable-links')->group(base_path('routes/api/back-office/shareable-link.php'));
                Route::as('meetings.')->prefix('meetings')->group(base_path('routes/api/back-office/meeting.php'));
                Route::as('notifications.')->prefix('notifications')->group(base_path('routes/api/back-office/notification.php'));
                Route::as('issues.')->prefix('issues')->group(base_path('routes/api/back-office/issue.php'));
                Route::as('e-sign-contracts.')->prefix('e-sign-contracts')->group(base_path('routes/api/back-office/e-sign-contract.php'));
                Route::as('e-sign-templates.')->prefix('e-sign-templates')->group(base_path('routes/api/back-office/e-sign-template.php'));
                Route::as('agent-call-reports.')->prefix('agent-call-reports')->group(base_path('routes/api/back-office/agent-call-report.php'));
                Route::as('vendors.')->prefix('vendors')->group(base_path('routes/api/back-office/vendor.php'));
                Route::as('call-records.')->prefix('call-records')->group(base_path('routes/api/back-office/call-record.php'));
                Route::as('payment-gateways.')->prefix('payment-gateways')->group(base_path('routes/api/back-office/payment-gateway.php'));
                Route::as('payments.')->prefix('payments')->group(base_path('routes/api/back-office/payment.php'));
                Route::as('payment-errors.')->prefix('payment-errors')->group(base_path('routes/api/back-office/payment-error.php'));
                Route::as('invoices.')->prefix('invoices')->group(base_path('routes/api/back-office/invoice.php'));
                Route::as('cards.')->prefix('cards')->group(base_path('routes/api/back-office/card.php'));
                Route::as('payment-accounts.')->prefix('payment-accounts')->group(base_path('routes/api/back-office/payment-account.php'));
                Route::as('payment-types.')->prefix('payment-types')->group(base_path('routes/api/back-office/payment-type.php'));
                Route::as('brand-payment-accounts.')->prefix('brand-payment-accounts')->group(base_path('routes/api/back-office/brand-payment-account.php'));
                Route::as('brand-categories.')->prefix('brand-categories')->group(base_path('routes/api/back-office/brand-category.php'));
                Route::as('webhooks.')->prefix('webhooks')->group(base_path('routes/api/back-office/webhook.php'));
                Route::as('services.')->prefix('services')->group(base_path('routes/api/back-office/service.php'));
                Route::as('lead-quizzes.')->prefix('lead-quizzes')->group(base_path('routes/api/back-office/lead-quiz.php'));
                Route::as('lead-reports.')->prefix('lead-reports')->group(base_path('routes/api/back-office/lead-report.php'));
                Route::as('companies.')->prefix('companies')->group(base_path('routes/api/back-office/company.php'));
                Route::as('task-types.')->prefix('task-types')->group(base_path('routes/api/back-office/task-type.php'));
                Route::as('task-categories.')->prefix('task-categories')->group(base_path('routes/api/back-office/task-category.php'));
                Route::as('tasks.')->prefix('tasks')->group(base_path('routes/api/back-office/task.php'));
                Route::as('task-comments.')->prefix('task-comments')->group(base_path('routes/api/back-office/task-comment.php'));
                Route::as('task-templates.')->prefix('task-templates')->group(base_path('routes/api/back-office/task-template.php'));
                Route::as('business-forms.')->prefix('business-forms')->group(base_path('routes/api/back-office/business-form.php'));
                Route::as('quick-notes.')->prefix('quick-notes')->group(base_path('routes/api/back-office/quick-note.php'));
                Route::as('service-categories.')->prefix('service-categories')->group(base_path('routes/api/back-office/service-category.php'));
                Route::as('orders.')->prefix('orders')->group(base_path('routes/api/back-office/order.php'));
                Route::as('subscriptions.')->prefix('subscriptions')->group(base_path('routes/api/back-office/subscription.php'));
                Route::as('customers.')->prefix('customers')->group(base_path('routes/api/back-office/customer.php'));
                Route::as('service-forms.')->prefix('service-forms')->group(base_path('routes/api/back-office/service-form.php'));
                Route::as('service-state-prices.')->prefix('service-state-prices')->group(base_path('routes/api/back-office/service-state-price.php'));
                Route::as('service-plans.')->prefix('service-plans')->group(base_path('routes/api/back-office/service-plan.php'));
            });
    }

    /**
     * Map front office routes - Individual route registrations generated automatically
     */
    protected function mapFrontOfficeRoutes(): void
    {
        Route::as('api.front-offices.')
            ->prefix('api/front-offices')
            ->group(function () {
                Route::as('auth.')->prefix('auth')->group(base_path('routes/api/front-office/auth.php'));
                Route::as('guest.')->prefix('guest')->group(base_path('routes/api/front-office/guest.php'));
            });
    }

    /**
     * Map front office routes - Individual route registrations generated automatically
     */
    protected function mapCustomerRoutes(): void
    {
        Route::as('api.customers.')
            ->prefix('api/customers')
            ->group(function () {
                Route::as('auth.')->prefix('auth')->group(base_path('routes/api/customer/auth.php'));
                Route::as('dbas.')->prefix('dbas')->group(base_path('routes/api/customer/dba.php'));
                Route::as('service-categories.')->prefix('service-categories')->group(base_path('routes/api/customer/service-category.php'));
                Route::as('service-state-prices.')->prefix('service-state-prices')->group(base_path('routes/api/customer/service-state-price.php'));
                Route::as('services.')->prefix('services')->group(base_path('routes/api/customer/service.php'));
                Route::as('orders.')->prefix('orders')->group(base_path('routes/api/customer/order.php'));
                Route::as('attachments.')->prefix('attachments')->group(base_path('routes/api/customer/attachment.php'));
                Route::as('service-forms.')->prefix('service-forms')->group(base_path('routes/api/customer/service-form.php'));
                Route::as('countries.')->prefix('countries')->group(base_path('routes/api/customer/country.php'));
                Route::as('states.')->prefix('states')->group(base_path('routes/api/customer/state.php'));
                Route::as('leads.')->prefix('leads')->group(base_path('routes/api/customer/brand.php'));
            });
    }
}
