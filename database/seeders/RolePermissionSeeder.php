<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Start a transaction to ensure all operations succeed or fail together
        DB::transaction(function () {

            $roles = [
                //GeneralRoles
                [ 'name' => 'Admin', 'guard_name' => 'user'],
            ];
            collect($roles)->each(function ($role) {
                if($role['name'] == "Customer"){
                    Role::firstOrCreate(['name' => 'Customer'],['guard_name' => 'customer']);
                }else{
                    Role::firstOrCreate($role);
                }
            });

            $adminRole = Role::where('name','Admin')->first();

            // Define permissions by module
            $userPermissions = $this->getPermissions('user');

            // Create permissions if they don't exist

            foreach ($userPermissions as $permission) {
                Permission::firstOrCreate([
                    'name' => $permission,
                    'guard_name' => 'user'
                ]);
            }

            $adminRole->syncPermissions(Permission::where('guard_name', 'user')->get());

            $this->command->info('admin role created and permissions assigned successfully!');
        });
    }

    /**
     * Get all permissions for the system
     *
     * @return array
     */
    private function getPermissions($guard = 'user'): array
    {
        $generalPermissions = [
            // Dashboard composition (data visibility is resolved separately)
            'dashboard-view-team-sales',
            'dashboard-view-personal-sales',
            'dashboard-view-personal-closer',
            'dashboard-view-dba',

            // Role management
            'role-list',
            'role-create',
            'role-view',
            'role-edit',
            'role-delete',
            'role-bulk-delete',
            'role-permanent-delete',
            'role-restore',
            'role-export',

            // User management
            'user-list',
            "user-list-front", // for sidebar
            'user-create',
            'user-view',
            'user-edit',
            'user-delete',
            'user-bulk-delete',
            'user-restore',
            'user-export',
            'user-status',
            'user-direct-permission',
            "user-direct-login",

            // Customer management
            'customer-list',
            'customer-create',
            'customer-view',
            'customer-edit',
            'customer-delete',
            'customer-bulk-delete',
            'customer-restore',
            'customer-export',
            'customer-status',
            'customer-direct-permission',
            "customer-direct-login",

            // Customer management
            'customer-list',
            'customer-create',
            'customer-view',
            'customer-edit',
            'customer-delete',
            'customer-bulk-delete',
            'customer-restore',
            'customer-export',
            'customer-status',
            'customer-direct-permission',

            // Permission management
            'permission-list',
            'permission-view',
            'permission-delete',
            'permission-bulk-delete',
            'permission-permanent-delete',
            'permission-restore',
            'permission-export',

            // Status management
            'status-list',
            'status-create',
            'status-view',
            'status-edit',
            'status-delete',
            'status-bulk-delete',
            'status-permanent-delete',
            'status-restore',
            'status-export',

            // Country management
            'country-list',
            'country-view',
            'country-delete',
            'country-permanent-delete',
            'country-restore',
            'country-export',

            // State management
            'state-list',
            'state-view',
            'state-delete',
            'state-permanent-delete',
            'state-restore',
            'state-export',

            // Lead management
            'lead-list',
            'lead-view',
            'lead-create',
            'lead-edit',
            'lead-delete',
            'lead-bulk-delete',
            'lead-permanent-delete',
            'lead-restore',
            'lead-export',
            'lead-status',
            'lead-assign-user',
            'lead-assigned-users-list',
            'lead-download',
            'lead-import',

            // Source management
            'source-list',
            'source-create',
            'source-view',
            'source-edit',
            'source-delete',
            'source-permanent-delete',
            'source-restore',
            'source-export',

            // Brand management
            'brand-list',
            'brand-view',
            'brand-create',
            'brand-edit',
            'brand-delete',
            'brand-permanent-delete',
            'brand-restore',
            'brand-export',

            // `Shareable` Link Management
            'shareable-link-list',
            'shareable-link-create',
            'shareable-link-view',
            'shareable-link-edit',
            'shareable-link-delete',
            'shareable-link-permanent-delete',
            'shareable-link-restore',

            // Meeting management
            'meeting-list',
            'meeting-create',
            'meeting-view',
            'meeting-edit',
            'meeting-delete',
            'meeting-bulk-delete',
            'meeting-permanent-delete',
            'meeting-restore',
            'meeting-status',

            // Team management
            'team-list',
            'team-create',
            'team-view',
            'team-edit',
            'team-delete',
            'team-bulk-delete',
            'team-permanent-delete',
            'team-restore',
            'team-status',
            'team-assign-user',
            'team-remove-user',

            // Equipment Type management
            'equipment-type-list',
            'equipment-type-create',
            'equipment-type-view',
            'equipment-type-edit',
            'equipment-type-delete',
            'equipment-type-bulk-delete',
            'equipment-type-permanent-delete',
            'equipment-type-restore',

            // Equipment Model management
            'equipment-model-list',
            'equipment-model-create',
            'equipment-model-view',
            'equipment-model-edit',
            'equipment-model-delete',
            'equipment-model-bulk-delete',
            'equipment-model-permanent-delete',
            'equipment-model-restore',

            // Manufacturer management
            'manufacturer-list',
            'manufacturer-create',
            'manufacturer-view',
            'manufacturer-edit',
            'manufacturer-delete',
            'manufacturer-bulk-delete',
            'manufacturer-permanent-delete',
            'manufacturer-restore',

            // Equipment management
            'equipment-list',
            'equipment-create',
            'equipment-view',
            'equipment-edit',
            'equipment-delete',
            'equipment-bulk-delete',
            'equipment-permanent-delete',
            'equipment-restore',
            'equipment-status',

            // Attribute Type management
            'attribute-type-list',
            'attribute-type-create',
            'attribute-type-view',
            'attribute-type-edit',
            'attribute-type-delete',
            'attribute-type-bulk-delete',
            'attribute-type-permanent-delete',
            'attribute-type-restore',

            // Dba management
            'dba-list',
            'dba-pending-list',
            'dba-completed-list',
            'dba-sales-list',
            'dba-create',
            'dba-view',
            'dba-edit',
            'dba-delete',
            'dba-bulk-delete',
            'dba-permanent-delete',
            'dba-restore',
            'dba-export',
            'dba-process-status',
            'dba-status',
            'dba-reassign',

            // Log Activity management
            'log-activity-list',
            'log-activity-create',
            'log-activity-view',
            'log-activity-edit',
            'log-activity-delete',
            'log-activity-bulk-delete',
            'log-activity-permanent-delete',
            'log-activity-restore',

            // Attachment management
            'attachment-list',
            'attachment-create',
            'attachment-view',
            'attachment-edit',
            'attachment-delete',
            'attachment-bulk-delete',
            'attachment-permanent-delete',
            'attachment-restore',
            'attachment-download',

            // Issue management
            'issue-list',
            'issue-create',
            'issue-view',
            'issue-edit',
            'issue-delete',
            'issue-bulk-delete',
            'issue-permanent-delete',
            'issue-restore',
            'issue-export',
            'issue-status',
            'issue-assign-user',
            'issue-assigned-users-list',

            // E-Sign Template management
            'e-sign-template-list',
            'e-sign-template-view',

            // E-Sign Contract management
            'eSignContract-list',
            'eSignContract-create',
            'eSignContract-view',
            'eSignContract-resend',
            'eSignContract-view-pdf',

            // Agent Call Report management
            'agentCallReport-list',
            'agentCallReport-view',
            'agentCallReport-create',
            'agentCallReport-edit',
            'agentCallReport-delete',
            'agentCallReport-permanent-delete',
            'agentCallReport-restore',
            'agentCallReport-import',

            //Report
            'report-calls-counter-summary',
            'report-calls-counter-export',
            'report-leads-comments',
            'report-leads-comments-export',

            // Vendor management
            'vendor-list',
            'vendor-create',
            'vendor-view',
            'vendor-edit',
            'vendor-delete',
            'vendor-bulk-delete',
            'vendor-restore',
            'vendor-export',

            // Call Record Management
            'call-record-list',
            'call-record-create',
            'call-record-view',
            'call-record-edit',
            'call-record-delete',
            'call-record-bulk-delete',
            'call-record-restore',

            // Payment Gateway management
            'payment-gateway-list',
            'payment-gateway-create',
            'payment-gateway-view',
            'payment-gateway-edit',
            'payment-gateway-delete',
            'payment-gateway-bulk-delete',
            'payment-gateway-permanent-delete',
            'payment-gateway-restore',
            'payment-gateway-download',

            // Payment Type management
            'payment-type-list',
            'payment-type-create',
            'payment-type-view',
            'payment-type-edit',
            'payment-type-delete',
            'payment-type-bulk-delete',
            'payment-type-permanent-delete',
            'payment-type-restore',
            'payment-type-download',

            // Payment management
            'payment-list',
            'payment-create',
            'payment-edit',
            'payment-view',
            'payment-delete',
            'payment-status',

            // Payment Error management
            'payment-error-list',
            'payment-error-view',

            // Invoice management
            'invoice-list',
            'invoice-create',
            'invoice-view',
            'invoice-edit',
            'invoice-delete',
            'invoice-bulk-delete',
            'invoice-permanent-delete',
            'invoice-restore',
            'invoice-download',
            'invoice-recreate-installment-token',
            'invoice-generate-pdf',

            // Service category management
            'service-category-list',
            'service-category-list-front',
            'service-category-is_approved',
            'service-category-create',
            'service-category-view',
            'service-category-edit',
            'service-category-delete',
            'service-category-permanent-delete',
            'service-category-restore',

            // Service management
            'service-list',
            'service-list-front',
            'service-is_approved',
            'service-create',
            'service-view',
            'service-edit',
            'service-delete',
            'service-permanent-delete',
            'service-restore',

            // Service form management
            'service-form-list',
            'service-form-list-front',
            'service-form-is_approved',
            'service-form-create',
            'service-form-view',
            'service-form-edit',
            'service-form-delete',
            'service-form-permanent-delete',
            'service-form-restore',

            // LeadQuiz management
            'lead-quiz-list',
            'lead-quiz-create',
            'lead-quiz-view',
            'lead-quiz-edit',
            'lead-quiz-delete',
            'lead-quiz-permanent-delete',
            'lead-quiz-restore',

            // Company management
            'company-list',
            "company-list-front", //for sidebar
            'company-create',
            'company-view',
            'company-edit',
            'company-delete',
            'company-permanent-delete',
            'company-restore',

            // Task Type management
            'task-type-list',
            'task-type-create',
            'task-type-view',
            'task-type-edit',
            'task-type-delete',
            'task-type-permanent-delete',
            'task-type-restore',

            // Task Category management
            'task-category-list',
            'task-category-create',
            'task-category-view',
            'task-category-edit',
            'task-category-delete',
            'task-category-permanent-delete',
            'task-category-restore',

            // Task Category management
            'task-list',
            'task-create',
            'task-view',
            'task-edit',
            'task-delete',
            'task-permanent-delete',
            'task-restore',

            // Task comment management
            'task-comment-list',
            'task-comment-create',
            'task-comment-view',
            'task-comment-edit',
            'task-comment-delete',
            'task-comment-permanent-delete',
            'task-comment-restore',

            // Task template management
            'task-template-list',
            'task-template-create',
            'task-template-view',
            'task-template-edit',
            'task-template-delete',
            'task-template-permanent-delete',
            'task-template-restore',

            // Business-Form management
            'business-form-list',
            'business-form-create',
            'business-form-view',
            'business-form-edit',
            'business-form-delete',
            'business-form-permanent-delete',
            'business-form-restore',

            // Payment Account management
            'payment-account-list',
            'payment-account-list-front',
            'payment-account-create',
            'payment-account-view',
            'payment-account-edit',
            'payment-account-delete',
            'payment-account-restore',

            // Order management
            'order-list',
            'order-create',
            'order-view',
            'order-edit',
            'order-delete',
            'order-permanent-delete',
            'order-restore',

            // service-state-price management
            'service-state-price-list',
            'service-state-price-create',
            'service-state-price-view',
            'service-state-price-edit',
            'service-state-price-delete',
            'service-state-price-permanent-delete',
            'service-state-price-restore',

            // service-plan management
            'service-plan-list',
            'service-plan-create',
            'service-plan-view',
            'service-plan-edit',
            'service-plan-delete',
            'service-plan-permanent-delete',
            'service-plan-restore',

            // Data visibility: holders see every record, not only their own
            'full-access',
        ];

        return $generalPermissions;
    }
}
