<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PermissionActionsMiddleware
{
    /**
     * Universal action-to-permission suffix map
     * Used by all modules (Lead, Team, DBA, etc.)
     */
    protected array $map = [
        // Standard REST actions
        'index' => 'list',
        'store' => 'create',
        'show' => 'view',
        'update' => 'edit',
        'destroy' => 'delete',

        //Dba Special Listings
        'pendingList' => 'pending-list',
        'completedList' => 'completed-list',
        'salesList' => 'sales-list',

        // Common extended CRUD actions
        'bulkDelete' => 'bulk-delete',
        'bulkDestroy' => 'bulk-delete',
        'permanentlyDestroy' => 'permanent-delete',
        'restore' => 'restore',
        'exportCsv' => 'export',
        'export' => 'export',
        'download' => 'download',

        // User-specific
        'directPermission' => 'direct-permission',
        'syncDirectPermissions' => 'direct-permission',
        'statusUpdate' => 'status',
        'status' => 'status',
        'impersonate' => 'direct-login',
        'getUsersByRole' => 'list',

        // Lead-specific
        'assignUser' => 'assign-user',
        'updateStatus' => 'status',
        'import' => 'import',
        'sampleFile' => 'import',

        // Team-specific
        'assignUsers' => 'assign-user',
        'removeUser' => 'remove-user',

        // DBA-specific
        'processStatus' => 'process-status',
        'changeStatus' => 'status',
        'reassign' => 'reassign',

        // Meeting-specific
        'updateMeetingStatus' => 'status',
        'regenerateGoogleEvent' => 'edit',

        // Order invoices
        'orderInvoices' => 'view',
        'storeOrderInvoice' => 'create',

        // Shared record actions
        'countryStates' => 'view',
        'equipmentLogs' => 'view',
        'merchantEquipments' => 'list',
        'allEquipments' => 'list',
        'approve' => 'is_approved',
        'generatePDF' => 'generate-pdf',

        // Equipment / Attribute / Manufacturer types
        'restoreModel' => 'restore',
        'is_approved' => 'is_approved',
        'recreateInstallmentToken' => 'recreate-installment-token',

        //E-Sign Contract
        'reSendSignRequest' => 'resend',
        'generatePdfPreview' => 'view-pdf',

        //Report 
        'callsCounterSummary' => 'calls-counter-summary',
        'callsCounterExport' => 'calls-counter-export',
        'leadsComments' => 'leads-comments',
        'leadsCommentsExport' => 'leads-comments-export',
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $prefix): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $action = $request->route()->getActionMethod();
        $prefixMap = [
            'team' => ['assignUsers' => 'assign-user'],
            'lead' => ['assignUsers' => 'assigned-users-list'],
            'issue' => ['assignUsers' => 'assigned-users-list'],
        ];
        $suffix = $prefixMap[$prefix][$action] ?? $this->map[$action] ?? null;

        if (! $suffix) {
            return response()->json([
                'success' => false,
                'status_code' => 403,
                'message' => "No permission is configured for action: {$action}.",
            ], 403);
        }

        $permission = "{$prefix}-{$suffix}";

        if (!$user->can($permission)) {
            return response()->json([
                'success' => false,
                "status_code" => 403,
                'message' => "You do not have required authorization: {$permission}.",
            ], 403);
        }

        return $next($request);
    }
}
