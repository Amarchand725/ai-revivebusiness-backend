<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register()
    {
        // Individual repository bindings generated automatically
        $this->app->bind(\App\Repositories\Contracts\AttachmentRepositoryContract::class, \App\Repositories\Eloquents\AttachmentRepository::class);
        $this->app->bind(\App\Repositories\Contracts\Auth\UserRepositoryContract::class, \App\Repositories\Eloquents\Auth\UserRepository::class);
        $this->app->bind(\App\Repositories\Contracts\CurrencyRepositoryContract::class, \App\Repositories\Eloquents\CurrencyRepository::class);
        $this->app->bind(\App\Repositories\Contracts\CountryRepositoryContract::class, \App\Repositories\Eloquents\CountryRepository::class);
        $this->app->bind(\App\Repositories\Contracts\PermissionRepositoryContract::class, \App\Repositories\Eloquents\PermissionRepository::class);
        $this->app->bind(\App\Repositories\Contracts\RoleRepositoryContract::class, \App\Repositories\Eloquents\RoleRepository::class);
        $this->app->bind(\App\Repositories\Contracts\StateRepositoryContract::class, \App\Repositories\Eloquents\StateRepository::class);
        $this->app->bind(\App\Repositories\Contracts\StatusRepositoryContract::class, \App\Repositories\Eloquents\StatusRepository::class);
        $this->app->bind(\App\Repositories\Contracts\UserRepositoryContract::class, \App\Repositories\Eloquents\UserRepository::class);
        $this->app->bind(\App\Repositories\Contracts\DbaRepositoryContract::class, \App\Repositories\Eloquents\DbaRepository::class);
        $this->app->bind(\App\Repositories\Contracts\ActivityLogRepositoryContract::class, \App\Repositories\Eloquents\ActivityLogRepository::class);
        $this->app->bind(\App\Repositories\Contracts\EquipmentTypeRepositoryContract::class, \App\Repositories\Eloquents\EquipmentTypeRepository::class);
        $this->app->bind(\App\Repositories\Contracts\ManufacturerRepositoryContract::class, \App\Repositories\Eloquents\ManufacturerRepository::class);
        $this->app->bind(\App\Repositories\Contracts\EquipmentModelRepositoryContract::class, \App\Repositories\Eloquents\EquipmentModelRepository::class);
        $this->app->bind(\App\Repositories\Contracts\EquipmentRepositoryContract::class, \App\Repositories\Eloquents\EquipmentRepository::class);
        $this->app->bind(\App\Repositories\Contracts\AttributeTypeRepositoryContract::class, \App\Repositories\Eloquents\AttributeTypeRepository::class);
        $this->app->bind(\App\Repositories\Contracts\TeamRepositoryContract::class, \App\Repositories\Eloquents\TeamRepository::class);
        $this->app->bind(\App\Repositories\Contracts\LeadRepositoryContract::class, \App\Repositories\Eloquents\LeadRepository::class);
        $this->app->bind(\App\Repositories\Contracts\BrandRepositoryContract::class, \App\Repositories\Eloquents\BrandRepository::class);
        $this->app->bind(\App\Repositories\Contracts\SourceRepositoryContract::class, \App\Repositories\Eloquents\SourceRepository::class);
        $this->app->bind(\App\Repositories\Contracts\ShareableLinkRepositoryContract::class, \App\Repositories\Eloquents\ShareableLinkRepository::class);
        $this->app->bind(\App\Repositories\Contracts\MeetingRepositoryContract::class, \App\Repositories\Eloquents\MeetingRepository::class);
        $this->app->bind(\App\Repositories\Contracts\IssueRepositoryContract::class, \App\Repositories\Eloquents\IssueRepository::class);
        $this->app->bind(\App\Repositories\Contracts\ESignContractRepositoryContract::class, \App\Repositories\Eloquents\ESignContractRepository::class);
        $this->app->bind(\App\Repositories\Contracts\ESignTemplateRepositoryContract::class, \App\Repositories\Eloquents\ESignTemplateRepository::class);
        $this->app->bind(\App\Repositories\Contracts\AgentCallReportRepositoryContract::class, \App\Repositories\Eloquents\AgentCallReportRepository::class);
        $this->app->bind(\App\Repositories\Contracts\NotificationRepositoryContract::class, \App\Repositories\Eloquents\NotificationRepository::class);
        $this->app->bind(\App\Repositories\Contracts\VendorRepositoryContract::class, \App\Repositories\Eloquents\VendorRepository::class);
        $this->app->bind(\App\Repositories\Contracts\CallRecordRepositoryContract::class, \App\Repositories\Eloquents\CallRecordRepository::class);
        $this->app->bind(\App\Repositories\Contracts\PaymentGatewayRepositoryContract::class, \App\Repositories\Eloquents\PaymentGatewayRepository::class);
        $this->app->bind(\App\Repositories\Contracts\PaymentRepositoryContract::class, \App\Repositories\Eloquents\PaymentRepository::class);
        $this->app->bind(\App\Repositories\Contracts\PaymentErrorRepositoryContract::class, \App\Repositories\Eloquents\PaymentErrorRepository::class);
        $this->app->bind(\App\Repositories\Contracts\InvoiceRepositoryContract::class, \App\Repositories\Eloquents\InvoiceRepository::class);
        $this->app->bind(\App\Repositories\Contracts\CardRepositoryContract::class, \App\Repositories\Eloquents\CardRepository::class);
        $this->app->bind(\App\Repositories\Contracts\PaymentAccountRepositoryContract::class, \App\Repositories\Eloquents\PaymentAccountRepository::class);
        $this->app->bind(\App\Repositories\Contracts\PaymentTypeRepositoryContract::class, \App\Repositories\Eloquents\PaymentTypeRepository::class);
        $this->app->bind(\App\Repositories\Contracts\BrandPaymentAccountRepositoryContract::class, \App\Repositories\Eloquents\BrandPaymentAccountRepository::class);
        $this->app->bind(\App\Repositories\Contracts\BrandCategoryRepositoryContract::class, \App\Repositories\Eloquents\BrandCategoryRepository::class);
        $this->app->bind(\App\Repositories\Contracts\ServiceRepositoryContract::class, \App\Repositories\Eloquents\ServiceRepository::class);
        $this->app->bind(\App\Repositories\Contracts\LeadQuizRepositoryContract::class, \App\Repositories\Eloquents\LeadQuizRepository::class);
        $this->app->bind(\App\Repositories\Contracts\CompanyRepositoryContract::class, \App\Repositories\Eloquents\CompanyRepository::class);
        $this->app->bind(\App\Repositories\Contracts\TaskTypeRepositoryContract::class, \App\Repositories\Eloquents\TaskTypeRepository::class);
        $this->app->bind(\App\Repositories\Contracts\TaskCategoryRepositoryContract::class, \App\Repositories\Eloquents\TaskCategoryRepository::class);
        $this->app->bind(\App\Repositories\Contracts\TaskRepositoryContract::class, \App\Repositories\Eloquents\TaskRepository::class);
        $this->app->bind(\App\Repositories\Contracts\TaskCommentRepositoryContract::class, \App\Repositories\Eloquents\TaskCommentRepository::class);
        $this->app->bind(\App\Repositories\Contracts\TaskTemplateRepositoryContract::class, \App\Repositories\Eloquents\TaskTemplateRepository::class);
        $this->app->bind(\App\Repositories\Contracts\BusinessFormRepositoryContract::class, \App\Repositories\Eloquents\BusinessFormRepository::class);
        $this->app->bind(\App\Repositories\Contracts\QuickNoteRepositoryContract::class, \App\Repositories\Eloquents\QuickNoteRepository::class);
        $this->app->bind(\App\Repositories\Contracts\ServiceCategoryRepositoryContract::class, \App\Repositories\Eloquents\ServiceCategoryRepository::class);
        $this->app->bind(\App\Repositories\Contracts\OrderRepositoryContract::class, \App\Repositories\Eloquents\OrderRepository::class);
        $this->app->bind(\App\Repositories\Contracts\SubscriptionRepositoryContract::class, \App\Repositories\Eloquents\SubscriptionRepository::class);
        $this->app->bind(\App\Repositories\Contracts\CustomerRepositoryContract::class, \App\Repositories\Eloquents\CustomerRepository::class);
        $this->app->bind(\App\Repositories\Contracts\ServiceFormRepositoryContract::class, \App\Repositories\Eloquents\ServiceFormRepository::class);
        $this->app->bind(\App\Repositories\Contracts\ServiceStatePriceRepositoryContract::class, \App\Repositories\Eloquents\ServiceStatePriceRepository::class);
        $this->app->bind(\App\Repositories\Contracts\ServicePlanRepositoryContract::class, \App\Repositories\Eloquents\ServicePlanRepository::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}