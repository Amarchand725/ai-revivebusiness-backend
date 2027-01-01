<?php

namespace App\Repositories\Eloquents;

use App\Support\DashboardDrilldown;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Models\Order;
use App\Repositories\Contracts\InvoiceRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InvoiceRepository extends BaseRepository implements InvoiceRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = ['company'];

    public function __construct(Invoice $model)
    {
        parent::__construct($model, InvoiceResource::class);
    }

    /**
     * Get search callback for Invoice model.
     */
    public function getSearchCallback(): \Closure
    {
        return function ($query, $search) {
            $query->where(function ($q) use ($search) {
                $q->where('custom_invoice_id', 'like', "%{$search}%")
                    ->orWhere('amount', 'like', "%{$search}%")
                    ->orWhere('note', 'like', "%{$search}%")
                    ->orWhereHas('order.lead', function ($a) use ($search) {
                        $a->where('name', 'like', "%{$search}%");
                    });
            });
        };
    }


    /**
     * Role-based row scoping, mirroring LeadRepository: an invoice is visible when the
     * lead behind it (invoice -> order -> lead) is visible to the current user.
     * Invoices the user created themselves stay visible too, so order-less invoices
     * don't disappear from their own list.
     */
    protected function applyRoleScope($query): void
    {
        $auth = Auth::user();

        if (!$auth || $auth->hasRole('Admin')) {
            return;
        }

        $roles = $auth->getRoleNames()->toArray();

        if (in_array('Closer', $roles)) {
            // Invoices for leads assigned to this closer
            $leadScope = fn($q) => $q->whereHas('assignees', function ($a) use ($auth) {
                $a->where('users.id', $auth->id);
            });
        } elseif (in_array('Lead Gen', $roles)) {
            // Invoices for leads this user created
            $leadScope = fn($q) => $q->where('author_id', $auth->id);
        } elseif (in_array('Sales Lead', $roles)) {
            // Invoices for leads created by anyone on this user's team(s)
            // Resolve IDs directly; loading teams and every member model is unnecessary
            // for a listing scope and increases both queries and response latency.
            $teamIds = $auth->teams()->pluck('teams.id');
            $teamMemberIds = DB::table('team_user')
                ->whereIn('team_id', $teamIds)
                ->pluck('user_id')
                ->unique()
                ->values();

            $leadScope = fn($q) => $q->whereIn('author_id', $teamMemberIds);
        } else {
            // Everyone else: leads assigned to the user or to their team members
            $teamIds = $auth->teams()->pluck('teams.id');
            $userIds = DB::table('team_user')
                ->whereIn('team_id', $teamIds)
                ->pluck('user_id')
                ->push($auth->id)
                ->unique()
                ->values();

            $leadScope = fn($q) => $q->whereHas('assignees', function ($a) use ($userIds) {
                $a->whereIn('users.id', $userIds);
            });
        }

        $query->where(function ($outer) use ($leadScope, $auth) {
            $outer->whereHas('order.lead', $leadScope)
                ->orWhere('invoices.author_id', $auth->id);
        });
    }

    protected function applyCustomFilters($query): Builder
    {
        $this->applyRoleScope($query);

        if (DashboardDrilldown::active()) {
            DashboardDrilldown::invoices($query);
        }

        return $query->orderByRaw("
            CASE
                WHEN status = 'unpaid' THEN 1
                WHEN status = 'partial' THEN 2
                WHEN status = 'paid' THEN 3
                ELSE 4
            END
        ")->latest();
    }
}
