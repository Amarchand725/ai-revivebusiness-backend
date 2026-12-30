<?php

namespace App\Support;

use App\Enum\InvoiceStatusEnum;
use App\Enum\OrderStatusEnum;
use App\Enum\PaymentStatusEnum;
use App\Enum\TransactionTypeEnum;
use App\Models\Status;
use App\Models\Team;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Makes a list endpoint return exactly the rows a dashboard card counted.
 *
 * The dashboard links to a module list with these query params:
 *   dd_metric  which card was clicked (meaning depends on the module)
 *   dd_from / dd_to  the dashboard period (defaults to the current month, like the dashboard)
 *   dd_team    team uuid chosen in the admin dashboard filter
 *   dd_user    "me" when the card is scoped to the logged-in user
 *   dd_status  lead status name for lead cards
 *
 * Every method below mirrors the matching query in DashboardController, so keep
 * the two in sync when a dashboard metric changes.
 */
class DashboardDrilldown
{
    public static function active(): bool
    {
        return filled(request('dd_metric'));
    }

    public static function metric(): string
    {
        return (string) request('dd_metric');
    }

    /** @return array{0:string,1:string} */
    protected static function range(): array
    {
        $from = request('dd_from')
            ? Carbon::parse(request('dd_from'))->startOfDay()
            : Carbon::now()->startOfMonth()->startOfDay();
        $to = request('dd_to')
            ? Carbon::parse(request('dd_to'))->endOfDay()
            : Carbon::now()->endOfMonth()->endOfDay();

        return [$from->toDateTimeString(), $to->toDateTimeString()];
    }

    protected static function teamId(): ?int
    {
        $team = request('dd_team');

        return filled($team) ? Team::where('uuid', $team)->value('id') : null;
    }

    protected static function userId(): ?int
    {
        return request('dd_user') === 'me' ? Auth::id() : null;
    }

    protected static function revenueSql(string $alias = 'p'): string
    {
        $paid = implode("','", [PaymentStatusEnum::PAID->value, PaymentStatusEnum::PARTIAL->value]);
        $debit = TransactionTypeEnum::DEBIT->value;

        return "CASE WHEN {$alias}.status IN ('{$paid}') AND COALESCE({$alias}.type, '') <> '{$debit}' THEN {$alias}.amount ELSE 0 END";
    }

    /** Lead assigned to the given user and/or a member of the given team (mirrors DashboardController::scopeOrders). */
    protected static function whereLeadAssigned($query, string $leadColumn, ?int $teamId, ?int $userId): void
    {
        if (! $teamId && ! $userId) {
            return;
        }

        $query->whereExists(function ($sub) use ($leadColumn, $teamId, $userId) {
            $sub->selectRaw('1')
                ->from('entity_relationships as er')
                ->whereColumn('er.model_id', $leadColumn)
                ->where('er.model_type', 'Lead')
                ->when($userId, fn ($s) => $s->where('er.user_id', $userId))
                ->when($teamId, fn ($s) => $s
                    ->join('team_user as tu', 'tu.user_id', '=', 'er.user_id')
                    ->where('tu.team_id', $teamId));
        });
    }

    /** Live order (in the period, in scope) linked to the outer query through $orderColumn. */
    protected static function whereOrderInScope($query, string $orderColumn, string $from, string $to, ?int $teamId, ?int $userId): void
    {
        $query->whereExists(function ($sub) use ($orderColumn, $from, $to, $teamId, $userId) {
            $sub->selectRaw('1')
                ->from('orders as o')
                ->whereColumn('o.id', $orderColumn)
                ->whereNull('o.deleted_at')
                ->whereBetween('o.created_at', [$from, $to]);
            self::whereLeadAssigned($sub, 'o.lead_id', $teamId, $userId);
        });
    }

    /* ---------------------------------------------------------------------
     | Orders — metrics: total, paid, partial, unpaid, converted
     * ------------------------------------------------------------------- */

    public static function orders(Builder $query): void
    {
        [$from, $to] = self::range();
        $table = $query->getModel()->getTable();

        $query->whereBetween("{$table}.created_at", [$from, $to]);
        self::whereLeadAssigned($query, "{$table}.lead_id", self::teamId(), self::userId());

        match (self::metric()) {
            'paid' => $query->where("{$table}.status", OrderStatusEnum::PAID->value),
            'partial' => $query->where("{$table}.status", OrderStatusEnum::PARTIAL->value),
            'unpaid' => $query->where("{$table}.status", OrderStatusEnum::UNPAID->value),
            'converted' => $query->whereIn("{$table}.status", [OrderStatusEnum::PAID->value, OrderStatusEnum::PARTIAL->value]),
            default => null,
        };
    }

    /* ---------------------------------------------------------------------
     | Invoices — metrics: invoiced, outstanding, revenue, refunds
     * ------------------------------------------------------------------- */

    public static function invoices(Builder $query): void
    {
        [$from, $to] = self::range();
        $teamId = self::teamId();
        $userId = self::userId();
        $table = $query->getModel()->getTable();
        $metric = self::metric();

        $void = [InvoiceStatusEnum::CANCELLED->value, InvoiceStatusEnum::VOIDED->value];
        $closed = [InvoiceStatusEnum::PAID->value, InvoiceStatusEnum::REFUNDED->value, InvoiceStatusEnum::CHARGEBACK->value];

        if ($metric === 'invoiced' || $metric === 'outstanding') {
            $query->whereNotIn("{$table}.status", $void);
            self::whereOrderInScope($query, "{$table}.order_id", $from, $to, $teamId, $userId);
        }

        if ($metric === 'outstanding') {
            $query->whereNotIn("{$table}.status", $closed)
                ->whereRaw("GREATEST({$table}.amount - COALESCE((
                    SELECT SUM(" . self::revenueSql('pm') . ")
                    FROM payments pm
                    WHERE pm.invoice_id = {$table}.id AND pm.deleted_at IS NULL
                ), 0), 0) > 0");
        }

        if ($metric === 'revenue' || $metric === 'refunds') {
            $debit = TransactionTypeEnum::DEBIT->value;

            $query->whereExists(function ($sub) use ($table, $from, $to, $metric, $debit, $teamId, $userId) {
                // Payments only count when their order is live and in scope.
                $sub->selectRaw('1')
                    ->from('payments as p')
                    ->join('invoices as pi', 'pi.id', '=', 'p.invoice_id')
                    ->join('orders as o', 'o.id', '=', 'pi.order_id')
                    ->whereColumn('p.invoice_id', "{$table}.id")
                    ->whereNull('p.deleted_at')
                    ->whereNull('o.deleted_at')
                    ->whereBetween('p.transaction_time', [$from, $to]);

                $metric === 'revenue'
                    ? $sub->whereRaw('(' . self::revenueSql('p') . ') > 0')
                    : $sub->where('p.type', $debit);

                self::whereLeadAssigned($sub, 'o.lead_id', $teamId, $userId);
            });
        }
    }

    /* ---------------------------------------------------------------------
     | Leads — metrics: total, status (dd_status), overdue, converted, followups
     * ------------------------------------------------------------------- */

    /** Which dashboard the logged-in user sees (same order as DashboardController::index). */
    protected static function leadContext(): string
    {
        $auth = Auth::user();

        return match (true) {
            $auth->hasFullAccess() => 'admin',
            $auth->hasRole('Closer') => 'closer',
            $auth->hasRole('Lead Gen') => 'lead_gen',
            $auth->hasRole('Sales Lead') => 'sales_lead',
            default => 'other',
        };
    }

    /** Lead Gen users of the Sales Lead's teams. */
    protected static function salesLeadAuthorIds(): array
    {
        $teamIds = Auth::user()->teams()->pluck('teams.id')->toArray();

        if (empty($teamIds)) {
            return [];
        }

        return DB::table('team_user as tu')
            ->join('model_has_roles as mhr', 'tu.user_id', '=', 'mhr.model_id')
            ->join('roles as r', 'mhr.role_id', '=', 'r.id')
            ->whereIn('tu.team_id', $teamIds)
            ->where('r.name', 'Lead Gen')
            ->distinct()
            ->pluck('tu.user_id')
            ->all();
    }

    /** Lead whose latest status log (optionally created in the period, optionally named $status) matches. */
    protected static function whereLatestStatus($query, ?string $status, ?array $between = null): void
    {
        $query->whereExists(function ($sub) use ($status, $between) {
            $sub->selectRaw('1')
                ->from('log_entity_statuses as lls')
                ->join('statuses as st', 'st.id', '=', 'lls.status_id')
                ->where('lls.model_type', 'Lead')
                ->whereColumn('lls.model_id', 'leads.id')
                ->whereRaw("lls.id = (SELECT MAX(lx.id) FROM log_entity_statuses lx WHERE lx.model_type = 'Lead' AND lx.model_id = leads.id)")
                ->when($between, fn ($s) => $s->whereBetween('lls.created_at', $between))
                ->when($status, fn ($s) => $s->where('st.name', $status));
        });
    }

    /** Lead with a paid / partially paid order placed in the period. */
    protected static function whereConverted($query, string $from, string $to, ?int $teamId = null, ?int $userId = null): void
    {
        $query->whereExists(function ($sub) use ($from, $to, $teamId, $userId) {
            $sub->selectRaw('1')
                ->from('orders as o')
                ->whereColumn('o.lead_id', 'leads.id')
                ->whereNull('o.deleted_at')
                ->whereIn('o.status', [OrderStatusEnum::PAID->value, OrderStatusEnum::PARTIAL->value])
                ->whereBetween('o.created_at', [$from, $to]);
            self::whereLeadAssigned($sub, 'o.lead_id', $teamId, $userId);
        });
    }

    /** @return bool whether a dashboard scope was applied (false for roles without lead cards) */
    public static function leads(Builder $query): bool
    {
        [$from, $to] = self::range();
        $metric = self::metric();
        $status = filled(request('dd_status')) ? (string) request('dd_status') : null;
        $context = self::leadContext();
        $teamId = self::teamId();
        $auth = Auth::user();
        $overdueBefore = Carbon::now()->subDays(14)->startOfDay()->toDateString();

        // Leads whose (first) status log is older than 14 days and that never moved on.
        $overdueIds = fn () => DB::table('log_entity_statuses')
            ->where('model_type', 'Lead')
            ->whereDate('created_at', '<=', $overdueBefore)
            ->groupBy('model_id')
            ->havingRaw('COUNT(*) = 1')
            ->select('model_id');

        switch ($context) {
            case 'admin':
                if ($metric === 'overdue') {
                    $query->whereIn('leads.id', DB::table('log_entity_statuses')
                        ->where('model_type', 'Lead')
                        ->groupBy('model_id')
                        ->havingRaw('MIN(created_at) BETWEEN ? AND ?', [$from, $to])
                        ->havingRaw('COUNT(*) = 1')
                        ->havingRaw('MIN(created_at) <= ?', [Carbon::now()->subDays(14)])
                        ->select('model_id'));
                    break;
                }

                // Every lead assigned to someone (in the team, when filtered).
                $query->whereExists(function ($sub) use ($teamId) {
                    $sub->selectRaw('1')
                        ->from('entity_relationships as er')
                        ->whereColumn('er.model_id', 'leads.id')
                        ->where('er.model_type', 'Lead')
                        ->when($teamId, fn ($s) => $s
                            ->join('team_user as tu', 'tu.user_id', '=', 'er.user_id')
                            ->where('tu.team_id', $teamId));
                });

                if ($metric === 'converted') {
                    self::whereConverted($query, $from, $to, $teamId);
                } else {
                    self::whereLatestStatus($query, $status, [$from, $to]);
                }
                break;

            case 'closer':
                $query->whereExists(fn ($sub) => $sub->selectRaw('1')
                    ->from('entity_relationships as er')
                    ->whereColumn('er.model_id', 'leads.id')
                    ->where('er.model_type', 'Lead')
                    ->where('er.user_id', $auth->id));

                if ($metric === 'followups') {
                    $query->whereIn('leads.id', DB::table('log_entity_statuses')
                        ->where('model_type', 'Lead')
                        ->where('assignee_id', $auth->id)
                        ->whereDate('date', '>=', now())
                        ->select('model_id'));
                    break;
                }

                if ($metric === 'converted') {
                    self::whereConverted($query, $from, $to, null, $auth->id);
                    break;
                }

                $query->whereBetween('leads.created_at', [$from, $to]);
                if ($metric === 'overdue') {
                    $query->whereIn('leads.id', $overdueIds());
                } else {
                    self::whereLatestStatus($query, $status);
                }
                break;

            case 'lead_gen':
            case 'sales_lead':
                $authorIds = $context === 'lead_gen' ? [$auth->id] : self::salesLeadAuthorIds();
                $query->whereIn('leads.author_id', $authorIds ?: [0]);

                if ($metric === 'overdue') {
                    $query->whereIn('leads.id', $overdueIds());
                } elseif ($metric === 'converted') {
                    self::whereConverted($query, $from, $to);
                } else {
                    $query->whereBetween('leads.created_at', [$from, $to]);
                    self::whereLatestStatus($query, $status);
                }
                break;

            default:
                return false;
        }

        return true;
    }

    /* ---------------------------------------------------------------------
     | Tasks — metrics: total, task status name, today_deadline
     * ------------------------------------------------------------------- */

    public static function tasks(Builder $query): void
    {
        $metric = self::metric();

        if ($metric === 'today_deadline') {
            $query->whereDate('tasks.deadline', now()->toDateString());
        } elseif ($metric !== 'total') {
            $query->whereExists(fn ($sub) => $sub->selectRaw('1')
                ->from('statuses as ts')
                ->whereColumn('ts.id', 'tasks.status_id')
                ->where('ts.name', $metric));
        }
    }

    /* ---------------------------------------------------------------------
     | Meetings — metric: meeting status name (Upcoming, Missed, ...)
     * ------------------------------------------------------------------- */

    public static function meetings(Builder $query): void
    {
        [$from, $to] = self::range();
        $status = self::metric();
        $context = self::leadContext();

        $query->whereBetween('meetings.created_at', [$from, $to])
            ->whereExists(fn ($sub) => $sub->selectRaw('1')
                ->from('statuses as ms')
                ->whereColumn('ms.id', 'meetings.status_id')
                ->where('ms.name', $status));

        $userIds = match ($context) {
            'sales_lead' => self::salesLeadAuthorIds() ?: [0],
            default => null,
        };
        $teamId = $context === 'admin' ? self::teamId() : null;

        if ($userIds || $teamId) {
            $query->whereExists(function ($sub) use ($userIds, $teamId) {
                $sub->selectRaw('1')
                    ->from('meeting_users as mu')
                    ->whereColumn('mu.meeting_id', 'meetings.id')
                    ->when($userIds, fn ($s) => $s->whereIn('mu.user_id', $userIds))
                    ->when($teamId, fn ($s) => $s
                        ->join('team_user as tu', 'tu.user_id', '=', 'mu.user_id')
                        ->where('tu.team_id', $teamId));
            });
        }
    }

    /* ---------------------------------------------------------------------
     | Users — metric: active (the "Total Users" card)
     * ------------------------------------------------------------------- */

    public static function users(Builder $query): void
    {
        $activeStatusId = Status::where('model', 'User')->where('name', 'active')->value('id');
        $teamId = self::teamId();

        $query->when($activeStatusId, fn ($q) => $q->where('users.status_id', $activeStatusId))
            ->when($teamId, fn ($q) => $q->whereHas('teams', fn ($t) => $t->where('teams.id', $teamId)));
    }
}
