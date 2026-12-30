<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\Enum\InvoiceStatusEnum;
use App\Enum\OrderStatusEnum;
use App\Enum\PaymentStatusEnum;
use App\Enum\TransactionTypeEnum;
use App\Models\User;
use App\Models\Status;
use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\Team;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request){
        $auth = auth()->user();

        $statusQuery = Status::where('model', 'Dba');

        // Admins and `full-access` holders get the all-data dashboard.
        if ($auth->hasFullAccess()) {
            $data = $this->adminDashboard($auth, $request);
        }elseif($auth->hasRole(roles: 'Sales lead')){
            $data = $this->salesLeadDashboard($auth, $request);
        }elseif($auth->hasRole(roles: 'Operations User')){
            $data = $this->operationsUserDashboard($auth, $request);
        }elseif($auth->hasRole(roles: 'Sales')){
            $data = $this->salesDashboard($auth, $request);
        }else {
            $teams = $auth->teams()->with('members')->get();
            $userIds = $teams->pluck('members.*.id')->flatten()->toArray();

            $userIds[] = $auth->id;

            // ✅ Count DBAs only assigned to visible users
            $data['status'] = $statusQuery
                ->withCount([
                    'dbas as dbas_count' => function ($query) use ($userIds) {
                        $query->whereHas('users', function ($q) use ($userIds) {
                            $q->whereIn('users.id', $userIds);
                        });
                    }
                ])
                ->get();
        }

        return successResponse($data, 'Dashboard Summary', 200);
    }

    //.... Original
    public function adminDashboard($user, $request){

        $latestStatuses = $this->latestLeadStatuses();

        [$dateFrom, $dateTo] = $this->dateRange($request);

        $teamId = null;

        if(!empty($request->team_id)){
            $teamId = Team::where("uuid", $request->team_id)->value('id');
        }

        /*
        |--------------------------------------------------------------------------
        | Lead activity base: leads whose latest status was set in the period.
        | team_user is only joined when filtering by team — joining it always
        | dropped users without a team and multiplied users in several teams.
        |--------------------------------------------------------------------------
        */

        $activityQuery = DB::table('entity_relationships as er')
            ->where('er.model_type', 'Lead')
            ->join('leads', 'er.model_id', '=', 'leads.id')
            ->whereNull('leads.deleted_at')
            ->joinSub($latestStatuses, 'latest_status', function ($join) {
                $join->on('er.model_id', '=', 'latest_status.model_id');
            })
            ->whereBetween('latest_status.created_at', [$dateFrom, $dateTo])
            ->join('statuses', 'latest_status.status_id', '=', 'statuses.id');

        /*
        |--------------------------------------------------------------------------
        | Teams Report
        |--------------------------------------------------------------------------
        */

        $teamReport = (clone $activityQuery)
            ->join('team_user as tu', 'er.user_id', '=', 'tu.user_id')
            ->join('teams as t', 'tu.team_id', '=', 't.id')
            ->when($teamId, fn ($query) => $query->where('tu.team_id', $teamId))
            ->select(
                't.id as team_id',
                't.name as team_name',
                DB::raw("COUNT(DISTINCT er.model_id) as total_leads"),
                DB::raw("COUNT(DISTINCT CASE WHEN statuses.name='Declined' THEN er.model_id END) as declined"),
                DB::raw("COUNT(DISTINCT CASE WHEN statuses.name='In Process' THEN er.model_id END) as in_process"),
                DB::raw("COUNT(DISTINCT CASE WHEN statuses.name='Not Interested' THEN er.model_id END) as not_interested"),
                DB::raw("COUNT(DISTINCT CASE WHEN statuses.name='Interested' THEN er.model_id END) as interested"),
                DB::raw("COUNT(DISTINCT CASE WHEN statuses.name='Follow Up' THEN er.model_id END) as follow_up"),
                DB::raw("COUNT(DISTINCT CASE WHEN statuses.name='Pending' THEN er.model_id END) as pending")
            )
            ->groupBy('t.id', 't.name')
            ->get();

        $teamReport = $this->mergeSales(
            $teamReport,
            'team_id',
            $this->groupedOrderSales('team', $dateFrom, $dateTo, $teamId),
            fn (array $ids) => Team::whereIn('id', $ids)->get(['id', 'name'])
                ->map(fn ($t) => ['team_id' => $t->id, 'team_name' => $t->name]),
            ['total_leads', 'declined', 'in_process', 'not_interested', 'interested', 'follow_up', 'pending']
        )->map(function ($row) {
            $row->conversion_rate = $row->total_leads > 0
                ? round(($row->sales_generated / $row->total_leads) * 100, 2)
                : 0;
            return $row;
        })->values();

        /*
        |--------------------------------------------------------------------------
        | Meetings
        |--------------------------------------------------------------------------
        */
        $meeting_stats = DB::table('meetings as m')
            ->join('meeting_users as mu', 'm.id', '=', 'mu.meeting_id')
            ->join('statuses as s', 'm.status_id', '=', 's.id')
            // join team_user to filter by team if needed
            ->when($teamId, function ($query) use ($teamId) {
                $query->join('team_user as tu', 'mu.user_id', '=', 'tu.user_id')
                    ->where('tu.team_id', $teamId);
            })
            ->whereBetween('m.created_at', [$dateFrom, $dateTo])
            ->select(
                DB::raw("COALESCE(SUM(CASE WHEN s.name='Upcoming' THEN 1 ELSE 0 END), 0) as upcoming_meetings"),
                DB::raw("COALESCE(SUM(CASE WHEN s.name='Missed' THEN 1 ELSE 0 END), 0) as missed_meetings"),
                DB::raw("COALESCE(SUM(CASE WHEN s.name='Rescheduled' THEN 1 ELSE 0 END), 0) as rescheduled_meetings"),
                DB::raw("COALESCE(SUM(CASE WHEN s.name='Completed' THEN 1 ELSE 0 END), 0) as completed_meetings")
            )
            ->first();

        $meetingStats = [
            [
                'title' => 'Upcoming Meetings',
                'sub_title' => 'Meetings scheduled for the future',
                'value' => (int) $meeting_stats->upcoming_meetings,
            ],
            [
                'title' => 'Missed Meetings',
                'sub_title' => 'Meetings that were missed',
                'value' => (int) $meeting_stats->missed_meetings,
            ],
            [
                'title' => 'Rescheduled Meetings',
                'sub_title' => 'Meetings that have been rescheduled',
                'value' => (int) $meeting_stats->rescheduled_meetings,
            ],
            [
                'title' => 'Completed Meetings',
                'sub_title' => 'Meetings successfully completed',
                'value' => (int) $meeting_stats->completed_meetings,
            ],
        ];

        // Get overdue leads for admin (all authors)
        $overdue = DB::table('log_entity_statuses as les')

        ->select('les.model_id')

        ->where('les.model_type', 'Lead')

        ->groupBy('les.model_id')

        // first log in date range (lead created in month)
        ->havingRaw('MIN(les.created_at) BETWEEN ? AND ?', [$dateFrom, $dateTo])

        // only one log exists
        ->havingRaw('COUNT(*) = 1')

        // older than 14 days
        ->havingRaw('MIN(les.created_at) <= ?', [Carbon::now()->subDays(14)])

        ->count();

        /*
        |--------------------------------------------------------------------------
        | Summary: each lead has exactly one latest status, so counting distinct
        | leads per status gives exact totals (summing the per-closer rows
        | counted a lead once per assignee and skipped unlisted statuses).
        |--------------------------------------------------------------------------
        */

        $leadsPerStatus = (clone $activityQuery)
            ->when($teamId, function ($query) use ($teamId) {
                $query->join('team_user as tu', 'er.user_id', '=', 'tu.user_id')
                    ->where('tu.team_id', $teamId);
            })
            ->select('statuses.name', DB::raw('COUNT(DISTINCT er.model_id) as total'))
            ->groupBy('statuses.name')
            ->pluck('total', 'name')
            ->mapWithKeys(fn ($total, $name) => [strtolower($name) => (int) $total]);

        $sales = $this->orderSales($dateFrom, $dateTo, teamId: $teamId);

        $leadSummary = [
            [
                'title' => 'Total Leads',
                'sub_title' => 'Total number of leads',
                'value' => (int) $leadsPerStatus->sum(),
            ],
            [
                'title' => 'Total Overdues',
                'sub_title' => 'Leads that are overdue',
                'value' => (int) $overdue,
            ],
            [
                'title' => 'Approved Leads',
                'sub_title' => 'Leads that have been approved',
                'value' => (int) $leadsPerStatus->get('approved', 0),
            ],
            [
                'title' => 'On Hold Leads',
                'sub_title' => 'Leads currently on hold',
                'value' => (int) $leadsPerStatus->get('on hold', 0),
            ],
            [
                'title' => 'Sales Generated',
                'sub_title' => 'Sales generated from paid orders',
                'value' => (float) ($sales[4]['value'] ?? 0),
            ],
            [
                'title' => 'Declined Leads',
                'sub_title' => 'Leads that have been declined',
                'value' => (int) $leadsPerStatus->get('declined', 0),
            ],
            [
                'title' => 'Not Interested Leads',
                'sub_title' => 'Leads marked as not interested',
                'value' => (int) $leadsPerStatus->get('not interested', 0),
            ],
            [
                'title' => 'Follow-up Leads',
                'sub_title' => 'Leads requiring follow-up',
                'value' => (int) $leadsPerStatus->get('follow up', 0),
            ],
            [
                'title' => 'In-Process Leads',
                'sub_title' => 'Leads currently being processed',
                'value' => (int) $leadsPerStatus->get('in process', 0),
            ],
            [
                'title' => 'Pending Leads',
                'sub_title' => 'Leads awaiting action',
                'value' => (int) $leadsPerStatus->get('pending', 0),
            ],
        ];

        $latestDbaStatuses = DB::table(DB::raw("
            (
                SELECT model_id, status_id,
                ROW_NUMBER() OVER(PARTITION BY model_id ORDER BY id DESC) as rn
                FROM log_entity_statuses
                WHERE model_type = 'Dba'
            ) as ls
            "))
            ->where('rn', 1)
            ->select('model_id','status_id');

        $dbaCounts = DB::table('dbas as d')
            ->join('leads as l', 'd.lead_id', '=', 'l.id')

            ->join('entity_relationships as er', 'l.id', '=', 'er.model_id')
            ->where('er.model_type', 'Lead')

            // Apply team filter via entity_relationships -> user_id -> team_user
            ->when($teamId, function ($query) use ($teamId) {
                $query->join('team_user as tu', 'er.user_id', '=', 'tu.user_id')
                    ->where('tu.team_id', $teamId);
            })
            ->joinSub($latestDbaStatuses, 'latest_status', function ($join) {
                $join->on('d.id', '=', 'latest_status.model_id');
            })

            ->join('statuses as s', 'latest_status.status_id', '=', 's.id')

            ->whereBetween('d.created_at', [$dateFrom, $dateTo])

            ->select(

                DB::raw("COALESCE(COUNT(DISTINCT d.id),0) as total_dbas"),

                DB::raw("COUNT(DISTINCT CASE WHEN s.name='under-writing' THEN d.id END) as under_writing"),

                DB::raw("COUNT(DISTINCT CASE WHEN s.name='pending' THEN d.id END) as pending"),

                DB::raw("COUNT(DISTINCT CASE WHEN s.name='sales-pending' THEN d.id END) as sales_pending"),

                DB::raw("COUNT(DISTINCT CASE WHEN s.name='complete' THEN d.id END) as complete"),
                DB::raw("COUNT(DISTINCT CASE WHEN s.name='in-process' THEN d.id END) as in_process"),
                DB::raw("COUNT(DISTINCT CASE WHEN s.name='declined' THEN d.id END) as declined"),
                DB::raw("COUNT(DISTINCT CASE WHEN s.name='approved' THEN d.id END) as approved")

            )
            ->first();

        $dba_counts = [
            [
                'title' => 'Total DBAs',
                'sub_title' => 'Total number of DBAs',
                'value' => (int) $dbaCounts->total_dbas,
            ],
            [
                'title' => 'Underwriting',
                'sub_title' => 'DBAs under underwriting review',
                'value' => (int) $dbaCounts->under_writing,
            ],
            [
                'title' => 'Pending',
                'sub_title' => 'DBAs awaiting action',
                'value' => (int) $dbaCounts->pending,
            ],
            [
                'title' => 'Sales Pending',
                'sub_title' => 'DBAs pending sales processing',
                'value' => (int) $dbaCounts->sales_pending,
            ],
            [
                'title' => 'Complete',
                'sub_title' => 'Completed DBAs',
                'value' => (int) $dbaCounts->complete,
            ],
            [
                'title' => 'In Process',
                'sub_title' => 'DBAs currently being processed',
                'value' => (int) $dbaCounts->in_process,
            ],
            [
                'title' => 'Declined',
                'sub_title' => 'Declined DBAs',
                'value' => (int) $dbaCounts->declined,
            ],
            [
                'title' => 'Approved',
                'sub_title' => 'Approved DBAs',
                'value' => (int) $dbaCounts->approved,
            ],
        ];

        // "Total Users" is the active headcount — not users created in the period.
        $activeStatusId = Status::where('model', 'User')->where('name', 'active')->value('id');
        $total_active_users = User::query()
                            ->when($activeStatusId, fn ($query) => $query->where('users.status_id', $activeStatusId))
                            ->when($teamId, function($query) use ($teamId) {
                                $query->whereHas('teams', fn ($q) => $q->where('teams.id', $teamId));
                            })
                            ->count();

        $monthlySales = $this->monthlySales($dateFrom, $dateTo, $teamId);

        $today = now()->toDateString();

        $counts = Task::query()
            ->leftJoin('statuses as s', 'tasks.status_id', '=', 's.id')
            ->selectRaw("
                COUNT(tasks.id) as total_tasks,

                SUM(CASE WHEN s.name = 'pending' THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN s.name = 'in_progress' THEN 1 ELSE 0 END) as in_progress_count,
                SUM(CASE WHEN s.name = 'completed' THEN 1 ELSE 0 END) as completed_count,
                SUM(CASE WHEN s.name = 'cancelled' THEN 1 ELSE 0 END) as cancelled_count,
                SUM(CASE WHEN s.name = 'closed' THEN 1 ELSE 0 END) as closed_count,

                SUM(CASE WHEN DATE(tasks.deadline) = ? THEN 1 ELSE 0 END) as today_deadline_count
            ", [$today])
            ->first();

        $taskSummary = [
            [
                'title' => 'Pending Tasks',
                'sub_title' => 'Tasks awaiting action',
                'value' => (int) $counts->pending_count,
            ],
            [
                'title' => 'Completed Tasks',
                'sub_title' => 'Tasks successfully completed',
                'value' => (int) $counts->completed_count,
            ],
            [
                'title' => 'In Progress',
                'sub_title' => 'Tasks currently being worked on',
                'value' => (int) $counts->in_progress_count,
            ],
            [
                'title' => 'Cancelled Tasks',
                'sub_title' => 'Tasks that have been cancelled',
                'value' => (int) $counts->cancelled_count,
            ],
            [
                'title' => 'Closed Tasks',
                'sub_title' => 'Tasks that have been closed',
                'value' => (int) $counts->closed_count,
            ],
            [
                'title' => "Today's Deadlines",
                'sub_title' => 'Tasks due today',
                'value' => (int) $counts->today_deadline_count,
            ],
            [
                'title' => 'Total Tasks',
                'sub_title' => 'Total number of tasks',
                'value' => (int) $counts->total_tasks,
            ],
        ];

        return [
            'total_active_users' => $total_active_users,
            'teams' => $teamReport,
            'leads_summary' => $leadSummary,
            'sales' => $sales,
            'meetings' => $meetingStats,
            'dba_counts' => $dba_counts,
            'monthlySales' => $monthlySales,
            'taskSummary' => $taskSummary
        ];
    }

    public function salesLeadDashboard($user, $request)
    {
        [$dateFrom, $dateTo] = $this->dateRange($request);

        $emptyResponse = [
            'lead_summary' => [
                [
                    'title' => 'Total Leads',
                    'sub_title' => 'Total leads created by your team',
                    'value' => 0,
                ],
                [
                    'title' => 'Overdue Leads',
                    'sub_title' => 'Leads requiring attention',
                    'value' => 0,
                ],
                [
                    'title' => 'Converted Leads',
                    'sub_title' => 'Leads successfully converted',
                    'value' => 0,
                ],
            ],

            'leads_by_status' => [],

            'meetings' => [
                [
                    'title' => 'Upcoming Meetings',
                    'sub_title' => 'Meetings scheduled for the future',
                    'value' => 0,
                ],
                [
                    'title' => 'Completed Meetings',
                    'sub_title' => 'Meetings successfully completed',
                    'value' => 0,
                ],
                [
                    'title' => 'Missed Meetings',
                    'sub_title' => 'Meetings that were missed',
                    'value' => 0,
                ],
                [
                    'title' => 'Rescheduled Meetings',
                    'sub_title' => 'Meetings that have been rescheduled',
                    'value' => 0,
                ],
            ],
        ];

        // Get all teams of this Sales Lead
        $teamIds = $user->teams()->pluck('teams.id')->toArray();

        if (empty($teamIds)) {
            return $emptyResponse;
        }

        // Get all Lead Gen users of the Sales Lead's teams
        $leadGenIds = DB::table('team_user as tu')
            ->join('users as u', 'tu.user_id', '=', 'u.id')
            ->join('model_has_roles as mhr', 'u.id', '=', 'mhr.model_id') // assuming default Laravel Spatie roles table
            ->join('roles as r', 'mhr.role_id', '=', 'r.id')
            ->whereIn('tu.team_id', $teamIds) // all teams of the Sales Lead
            ->where('r.name', 'Sales')
            ->distinct()
            ->pluck('u.id');

        if ($leadGenIds->isEmpty()) {
            return $emptyResponse;
        }

        // Aggregate leads by status for all Lead Gen users
        $leadsByStatus = Status::where('model', 'Lead')
            ->leftJoinSub($this->latestLeadStatuses(), 'latest_status', function($join) {
                $join->on('statuses.id', '=', 'latest_status.status_id');
            })
            ->leftJoin('leads as l', function($join) use ($leadGenIds, $dateFrom, $dateTo) {
                $join->on('l.id', '=', 'latest_status.model_id')
                    ->whereIn('l.author_id', $leadGenIds)
                    ->whereNull('l.deleted_at')
                    ->whereBetween('l.created_at', [$dateFrom, $dateTo]);
            })
            ->select(
                'statuses.name as status',
                DB::raw('COALESCE(COUNT(l.id),0) as total')
            )
            ->groupBy('statuses.name')
            ->orderBy('statuses.id')
            ->get();

        $leadsByStatus = $leadsByStatus->map(function ($lead) {
            return [
                'title' => $lead->status,
                'sub_title' => "Leads with {$lead->status} status",
                'value' => (int) $lead->total,
            ];
        })->values()->toArray();

        $totalLeads = DB::table('leads')
        ->whereIn('author_id', $leadGenIds)
        ->whereNull('deleted_at')
        ->whereBetween('created_at', [$dateFrom, $dateTo])
        ->count();

        // Aggregate meetings for all Lead Gen users
        $meetingCounts = DB::table('meetings as m')
            ->join('meeting_users as mu', 'm.id', '=', 'mu.meeting_id')
            ->join('statuses as s', 'm.status_id', '=', 's.id')
            ->whereIn('mu.user_id', $leadGenIds)
            ->whereBetween('m.created_at', [$dateFrom, $dateTo])
            ->select(
                DB::raw("COALESCE(SUM(CASE WHEN s.name='Upcoming' THEN 1 ELSE 0 END), 0) as upcoming"),
                DB::raw("COALESCE(SUM(CASE WHEN s.name='Completed' THEN 1 ELSE 0 END), 0) as completed"),
                DB::raw("COALESCE(SUM(CASE WHEN s.name='Missed' THEN 1 ELSE 0 END), 0) as missed"),
                DB::raw("COALESCE(SUM(CASE WHEN s.name='Rescheduled' THEN 1 ELSE 0 END), 0) as rescheduled")
            )
            ->first();

        $meetings = [
            [
                'title' => 'Upcoming Meetings',
                'sub_title' => 'Meetings scheduled for the future',
                'value' => (int) $meetingCounts->upcoming,
            ],
            [
                'title' => 'Completed Meetings',
                'sub_title' => 'Meetings successfully completed',
                'value' => (int) $meetingCounts->completed,
            ],
            [
                'title' => 'Missed Meetings',
                'sub_title' => 'Meetings that were missed',
                'value' => (int) $meetingCounts->missed,
            ],
            [
                'title' => 'Rescheduled Meetings',
                'sub_title' => 'Meetings that have been rescheduled',
                'value' => (int) $meetingCounts->rescheduled,
            ],
        ];

        // Overdue leads authored by the team's lead gens (previously filtered
        // author_id by team ids, which matched unrelated users).
        $overdue = DB::table('leads')
            ->join('log_entity_statuses as les', 'les.model_id', '=', 'leads.id')
            ->where('les.model_type', 'Lead')
            ->whereIn('leads.author_id', $leadGenIds)
            ->whereDate('les.created_at', '<=', Carbon::now()->subDays(14)->startOfDay())
            ->groupBy('leads.id')
            ->havingRaw('COUNT(les.id) = 1') // only initial log exists
            ->select('leads.id')
            ->count();

        return [
            'overdue' => $overdue,
            'total_leads' => $totalLeads,
            'converted_leads' => $this->convertedLeadsByAuthors($leadGenIds->all(), $dateFrom, $dateTo),
            'leads_by_status' => $leadsByStatus,
            'meetings' => $meetings,
        ];
    }

    public function operationsUserDashboard($user, $request){

        $latestStatuses = $this->latestLeadStatuses();

        [$dateFrom, $dateTo] = $this->dateRange($request);

        $teamId = null;

        if(!empty($request->team_id)){
            $teamId = Team::where("uuid", $request->team_id)->value('id');
        }

        /*
        |--------------------------------------------------------------------------
        | Lead activity base: leads whose latest status was set in the period.
        | team_user is only joined when filtering by team — joining it always
        | dropped users without a team and multiplied users in several teams.
        |--------------------------------------------------------------------------
        */

        $activityQuery = DB::table('entity_relationships as er')
            ->where('er.model_type', 'Lead')
            ->join('leads', 'er.model_id', '=', 'leads.id')
            ->whereNull('leads.deleted_at')
            ->joinSub($latestStatuses, 'latest_status', function ($join) {
                $join->on('er.model_id', '=', 'latest_status.model_id');
            })
            ->whereBetween('latest_status.created_at', [$dateFrom, $dateTo])
            ->join('statuses', 'latest_status.status_id', '=', 'statuses.id');

        // Get overdue leads for admin (all authors)
        $overdue = DB::table('log_entity_statuses as les')

        ->select('les.model_id')

        ->where('les.model_type', 'Lead')

        ->groupBy('les.model_id')

        // first log in date range (lead created in month)
        ->havingRaw('MIN(les.created_at) BETWEEN ? AND ?', [$dateFrom, $dateTo])

        // only one log exists
        ->havingRaw('COUNT(*) = 1')

        // older than 14 days
        ->havingRaw('MIN(les.created_at) <= ?', [Carbon::now()->subDays(14)])

        ->count();

        /*
        |--------------------------------------------------------------------------
        | Summary: each lead has exactly one latest status, so counting distinct
        | leads per status gives exact totals (summing the per-closer rows
        | counted a lead once per assignee and skipped unlisted statuses).
        |--------------------------------------------------------------------------
        */

        $leadsPerStatus = (clone $activityQuery)
            ->when($teamId, function ($query) use ($teamId) {
                $query->join('team_user as tu', 'er.user_id', '=', 'tu.user_id')
                    ->where('tu.team_id', $teamId);
            })
            ->select('statuses.name', DB::raw('COUNT(DISTINCT er.model_id) as total'))
            ->groupBy('statuses.name')
            ->pluck('total', 'name')
            ->mapWithKeys(fn ($total, $name) => [strtolower($name) => (int) $total]);

        $sales = $this->orderSales($dateFrom, $dateTo, teamId: $teamId);

        $leadSummary = [
            [
                'title' => 'Total Leads',
                'total_leads' => $leadsPerStatus->sum(),
                'sub_title' => ''
            ],
            [
                'title' => 'Total Overdues',
                'overdue_leads' => $overdue,
                'sub_title' => ''
            ],
            [
                'title' => 'Total Approved Leads',
                'approved' => $leadsPerStatus->get('approved', 0),
                'sub_title' => ''
            ],
            [
                'title' => 'On Hold Leads',
                'on_hold' => $leadsPerStatus->get('on hold', 0),
                'sub_title' => ''
            ],
            [
                'title' => 'Sales Generated (Paid Orders)',
                'sales_generated' => $sales[4]['value'] ?? 0,
                'sub_title' => ''
            ],
            [
                'title' => 'Declined Leads',
                'declined' => $leadsPerStatus->get('declined', 0),
                'sub_title' => ''
            ],
            [
                'title' => 'Not Intrested Leads',
                'not_interested' => $leadsPerStatus->get('not interested', 0),
                'sub_title' => ''
            ],
            [
                'title' => 'Follow up Leads',
                'follow_up' => $leadsPerStatus->get('follow up', 0),
                'sub_title' => ''
            ],
            [
                'title' => 'In process Leads',
                'in_process' => $leadsPerStatus->get('in process', 0),
                'sub_title' => ''
            ],
            [
                'title' => 'Pending Leads',
                'pending' => $leadsPerStatus->get('pending', 0),
                'sub_title' => ''
            ],
        ];

        $today = now()->toDateString();

        $counts = Task::query()
            ->leftJoin('statuses as s', 'tasks.status_id', '=', 's.id')
            ->selectRaw("
                COUNT(tasks.id) as total_tasks,

                SUM(CASE WHEN s.name = 'pending' THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN s.name = 'in_progress' THEN 1 ELSE 0 END) as in_progress_count,
                SUM(CASE WHEN s.name = 'completed' THEN 1 ELSE 0 END) as completed_count,
                SUM(CASE WHEN s.name = 'cancelled' THEN 1 ELSE 0 END) as cancelled_count,
                SUM(CASE WHEN s.name = 'closed' THEN 1 ELSE 0 END) as closed_count,

                SUM(CASE WHEN DATE(tasks.deadline) = ? THEN 1 ELSE 0 END) as today_deadline_count
            ", [$today])
            ->first();

        $taskSummary = [
            [
                'title' => 'Pending Tasks',
                'sub_title' => 'Tasks awaiting action',
                'value' => (int) $counts->pending_count,
            ],
            [
                'title' => 'Completed Tasks',
                'sub_title' => 'Tasks successfully completed',
                'value' => (int) $counts->completed_count,
            ],
            [
                'title' => 'In Progress',
                'sub_title' => 'Tasks currently being worked on',
                'value' => (int) $counts->in_progress_count,
            ],
            [
                'title' => 'Cancelled Tasks',
                'sub_title' => 'Tasks that have been cancelled',
                'value' => (int) $counts->cancelled_count,
            ],
            [
                'title' => 'Closed Tasks',
                'sub_title' => 'Tasks that have been closed',
                'value' => (int) $counts->closed_count,
            ],
            [
                'title' => "Today's Deadlines",
                'sub_title' => 'Tasks due today',
                'value' => (int) $counts->today_deadline_count,
            ],
            [
                'title' => 'Total Tasks',
                'sub_title' => 'Total number of tasks',
                'value' => (int) $counts->total_tasks,
            ],
        ];

        return [
            'leads_summary' => $leadSummary,
            'taskSummary' => $taskSummary
        ];
    }

    public function salesDashboard($user, $request){

        $latestStatuses = $this->latestLeadStatuses();

        [$dateFrom, $dateTo] = $this->dateRange($request);

        /*
        |--------------------------------------------------------------------------
        | Lead activity base: leads whose latest status was set in the period.
        | team_user is only joined when filtering by team — joining it always
        | dropped users without a team and multiplied users in several teams.
        |--------------------------------------------------------------------------
        */

        $activityQuery = DB::table('entity_relationships as er')
            ->where('er.model_type', 'Lead')
            ->join('leads', 'er.model_id', '=', 'leads.id')
            ->whereNull('leads.deleted_at')
            ->joinSub($latestStatuses, 'latest_status', function ($join) {
                $join->on('er.model_id', '=', 'latest_status.model_id');
            })
            ->whereBetween('latest_status.created_at', [$dateFrom, $dateTo])
            ->join('statuses', 'latest_status.status_id', '=', 'statuses.id')
            ->where(function ($query) use ($user) {
                $query->where('leads.author_id', $user->id);
            });

        // Get overdue leads for admin (all authors)
        $overdue = DB::table('log_entity_statuses as les')
            ->join('leads', 'les.model_id', '=', 'leads.id')
            ->where('les.model_type', 'Lead')
            ->whereNull('leads.deleted_at')
            ->where(function ($query) use ($user) {
                $query->where('leads.author_id', $user->id);
            })
            ->groupBy('les.model_id')
            ->havingRaw('MIN(les.created_at) BETWEEN ? AND ?', [
                $dateFrom,
                $dateTo,
            ])
            ->havingRaw('COUNT(*) = 1')
            ->havingRaw('MIN(les.created_at) <= ?', [
                Carbon::now()->subDays(14),
            ])
            ->get()
            ->count();

        /*
        |--------------------------------------------------------------------------
        | Summary: each lead has exactly one latest status, so counting distinct
        | leads per status gives exact totals (summing the per-closer rows
        | counted a lead once per assignee and skipped unlisted statuses).
        |--------------------------------------------------------------------------
        */

        $leadsPerStatus = (clone $activityQuery)
            ->select('statuses.name', DB::raw('COUNT(DISTINCT er.model_id) as total'))
            ->groupBy('statuses.name')
            ->pluck('total', 'name')
            ->mapWithKeys(fn ($total, $name) => [strtolower($name) => (int) $total]);

        $sales = $this->orderSales($dateFrom, $dateTo);

        $leadSummary = [
            [
                'title' => 'Total Leads',
                'sub_title' => 'Total number of leads',
                'value' => (int) $leadsPerStatus->sum(),
            ],
            [
                'title' => 'Total Overdues',
                'sub_title' => 'Leads that are overdue',
                'value' => (int) $overdue,
            ],
            [
                'title' => 'Approved Leads',
                'sub_title' => 'Leads that have been approved',
                'value' => (int) $leadsPerStatus->get('approved', 0),
            ],
            [
                'title' => 'On Hold Leads',
                'sub_title' => 'Leads currently on hold',
                'value' => (int) $leadsPerStatus->get('on hold', 0),
            ],
            [
                'title' => 'Sales Generated',
                'sub_title' => 'Sales generated from paid orders',
                'value' => (float) ($sales[4]['value'] ?? 0),
            ],
            [
                'title' => 'Declined Leads',
                'sub_title' => 'Leads that have been declined',
                'value' => (int) $leadsPerStatus->get('declined', 0),
            ],
            [
                'title' => 'Not Interested Leads',
                'sub_title' => 'Leads marked as not interested',
                'value' => (int) $leadsPerStatus->get('not interested', 0),
            ],
            [
                'title' => 'Follow-up Leads',
                'sub_title' => 'Leads requiring follow-up',
                'value' => (int) $leadsPerStatus->get('follow up', 0),
            ],
            [
                'title' => 'In-Process Leads',
                'sub_title' => 'Leads currently being processed',
                'value' => (int) $leadsPerStatus->get('in process', 0),
            ],
            [
                'title' => 'Pending Leads',
                'sub_title' => 'Leads awaiting action',
                'value' => (int) $leadsPerStatus->get('pending', 0),
            ],
        ];

        $orderStatuses = DB::table('orders')
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->select(
                'status',
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('status')
            ->pluck('total', 'status');

        $orderSummary = [
            [
                'title' => 'Total Orders',
                'sub_title' => 'Total number of orders',
                'value' => (int) $orderStatuses->sum(),
            ],
            [
                'title' => 'Unpaid Orders',
                'sub_title' => 'Orders awaiting payment',
                'value' => (int) $orderStatuses->get('unpaid', 0),
            ],
            [
                'title' => 'Partially Paid Orders',
                'sub_title' => 'Orders with partial payments',
                'value' => (int) $orderStatuses->get('partial', 0),
            ],
            [
                'title' => 'Cancelled Orders',
                'sub_title' => 'Orders that have been cancelled',
                'value' => (int) $orderStatuses->get('cancelled', 0),
            ],
            [
                'title' => 'Paid Orders',
                'sub_title' => 'Orders fully paid',
                'value' => (int) $orderStatuses->get('paid', 0),
            ],
            [
                'title' => 'Refunded Orders',
                'sub_title' => 'Orders that have been refunded',
                'value' => (int) $orderStatuses->get('refunded', 0),
            ],
            [
                'title' => 'Chargeback Orders',
                'sub_title' => 'Orders disputed through chargebacks',
                'value' => (int) $orderStatuses->get('chargeback', 0),
            ],
            [
                'title' => 'Voided Orders',
                'sub_title' => 'Orders that have been voided',
                'value' => (int) $orderStatuses->get('voided', 0),
            ],
        ];

        return [
            'leads_summary' => $leadSummary,
            'order_summary' => $orderSummary
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * Requested period as datetime strings; defaults to the current month.
     */
    protected function dateRange(Request $request): array
    {
        $dateFrom = $request->date_from
            ? Carbon::parse($request->date_from)->startOfDay()
            : Carbon::now()->startOfMonth()->startOfDay();

        $dateTo = $request->date_to
            ? Carbon::parse($request->date_to)->endOfDay()
            : Carbon::now()->endOfMonth()->endOfDay();

        return [$dateFrom->toDateTimeString(), $dateTo->toDateTimeString()];
    }

    /**
     * Latest status log (model_id, status_id, created_at) for every lead.
     */
    protected function latestLeadStatuses(): Builder
    {
        return DB::table(DB::raw("
            (
                SELECT model_id, status_id, created_at,
                ROW_NUMBER() OVER(PARTITION BY model_id ORDER BY id DESC) as rn
                FROM log_entity_statuses
                WHERE model_type = 'Lead'
            ) as ls
        "))
        ->where('rn', 1)
        ->select('model_id', 'status_id', 'created_at');
    }

    /** Order statuses that mean money was received (the lead converted). */
    protected function convertedOrderStatuses(): array
    {
        return [OrderStatusEnum::PAID->value, OrderStatusEnum::PARTIAL->value];
    }

    /**
     * SQL for money kept from a payment row. A refund / chargeback flips the
     * row's type to debit (PaymentController::updateStatus), so a paid,
     * non-debit row is money received and still held.
     */
    protected function revenueSql(string $alias = 'p'): string
    {
        $paid = implode("','", [PaymentStatusEnum::PAID->value, PaymentStatusEnum::PARTIAL->value]);
        $debit = TransactionTypeEnum::DEBIT->value;

        return "CASE WHEN {$alias}.status IN ('{$paid}') AND COALESCE({$alias}.type, '') <> '{$debit}' THEN {$alias}.amount ELSE 0 END";
    }

    protected function refundSql(string $alias = 'p'): string
    {
        $debit = TransactionTypeEnum::DEBIT->value;

        return "CASE WHEN {$alias}.type = '{$debit}' THEN {$alias}.amount ELSE 0 END";
    }

    /**
     * Limit an `orders as o` query to live orders whose lead is assigned to the
     * given user and/or a member of the given team. whereExists keeps one row
     * per order, so sums are never multiplied by the number of assignees.
     */
    protected function scopeOrders(Builder $query, ?int $teamId = null, ?int $userId = null): Builder
    {
        return $query
            ->whereNull('o.deleted_at')
            ->when($teamId || $userId, function ($q) use ($teamId, $userId) {
                $q->whereExists(function ($sub) use ($teamId, $userId) {
                    $sub->selectRaw('1')
                        ->from('entity_relationships as er')
                        ->whereColumn('er.model_id', 'o.lead_id')
                        ->where('er.model_type', 'Lead')
                        ->when($userId, fn ($s) => $s->where('er.user_id', $userId))
                        ->when($teamId, fn ($s) => $s
                            ->join('team_user as tu', 'tu.user_id', '=', 'er.user_id')
                            ->where('tu.team_id', $teamId));
                });
            });
    }

    /**
     * Order → invoice → payment figures for the period.
     * Orders / invoiced / outstanding are for orders placed in the period;
     * revenue / refunds are for payments made in the period.
     */
    protected function orderSales(string $dateFrom, string $dateTo, ?int $teamId = null, ?int $userId = null): array
    {
        $converted = $this->convertedOrderStatuses();

        $orders = $this->scopeOrders(DB::table('orders as o'), $teamId, $userId)
            ->whereBetween('o.created_at', [$dateFrom, $dateTo])
            ->selectRaw("
                COUNT(*) as orders_total,
                COALESCE(SUM(o.status = ?), 0) as orders_paid,
                COALESCE(SUM(o.status = ?), 0) as orders_partial,
                COALESCE(SUM(o.status = ?), 0) as orders_unpaid,
                COUNT(DISTINCT CASE WHEN o.status IN (?, ?) THEN o.lead_id END) as converted_leads
            ", [
                OrderStatusEnum::PAID->value,
                OrderStatusEnum::PARTIAL->value,
                OrderStatusEnum::UNPAID->value,
                ...$converted,
            ])
            ->first();

        // Money already received per invoice (any date) to derive the balance.
        $paidPerInvoice = DB::table('payments as p')
            ->whereNull('p.deleted_at')
            ->selectRaw("p.invoice_id, SUM({$this->revenueSql()}) as paid_amount")
            ->groupBy('p.invoice_id');

        $void = [InvoiceStatusEnum::CANCELLED->value, InvoiceStatusEnum::VOIDED->value];
        $closed = [
            InvoiceStatusEnum::PAID->value,
            InvoiceStatusEnum::REFUNDED->value,
            InvoiceStatusEnum::CHARGEBACK->value,
        ];

        $invoices = $this->scopeOrders(
            DB::table('invoices as i')->join('orders as o', 'o.id', '=', 'i.order_id'),
            $teamId,
            $userId
        )
            ->leftJoinSub($paidPerInvoice, 'pm', 'pm.invoice_id', '=', 'i.id')
            ->whereNull('i.deleted_at')
            ->whereNotIn('i.status', $void)
            ->whereBetween('o.created_at', [$dateFrom, $dateTo])
            ->selectRaw("
                COALESCE(SUM(i.amount), 0) as invoiced_amount,
                COALESCE(SUM(CASE WHEN i.status IN (?, ?, ?) THEN 0
                    ELSE GREATEST(i.amount - COALESCE(pm.paid_amount, 0), 0) END), 0) as outstanding_amount
            ", $closed)
            ->first();

        $payments = $this->scopeOrders(
            DB::table('payments as p')
                ->join('invoices as i', 'i.id', '=', 'p.invoice_id')
                ->join('orders as o', 'o.id', '=', 'i.order_id'),
            $teamId,
            $userId
        )
            ->whereNull('p.deleted_at')
            ->whereBetween('p.transaction_time', [$dateFrom, $dateTo])
            ->selectRaw("
                COALESCE(SUM({$this->revenueSql()}), 0) as revenue,
                COALESCE(SUM({$this->refundSql()}), 0) as refunds,
                COUNT(CASE WHEN ({$this->revenueSql()}) > 0 THEN 1 END) as payments_count
            ")
            ->first();

        $ordersTotal = (int) $orders->orders_total;
        $invoiced = round((float) $invoices->invoiced_amount, 2);

        // return [
        //     'orders_total'        => $ordersTotal,
        //     'orders_paid'         => (int) $orders->orders_paid,
        //     'orders_partial'      => (int) $orders->orders_partial,
        //     'orders_unpaid'       => (int) $orders->orders_unpaid,
        //     'converted_leads'     => (int) $orders->converted_leads,
        //     'invoiced_amount'     => $invoiced,
        //     'outstanding_amount'  => round((float) $invoices->outstanding_amount, 2),
        //     'revenue'             => round((float) $payments->revenue, 2),
        //     'refunds'             => round((float) $payments->refunds, 2),
        //     'payments_count'      => (int) $payments->payments_count,
        //     'average_order_value' => $ordersTotal > 0 ? round($invoiced / $ordersTotal, 2) : 0,
        // ];

        return [
            [
                'title' => 'Orders Placed',
                'sub_title' => 'Total orders placed',
                'value' => $ordersTotal,
            ],
            [
                'title' => 'Paid Orders',
                'sub_title' => 'Orders fully paid',
                'value' => (int) $orders->orders_paid,
            ],
            [
                'title' => 'Partial Orders',
                'sub_title' => 'Orders partially paid',
                'value' => (int) $orders->orders_partial,
            ],
            [
                'title' => 'Unpaid Orders',
                'sub_title' => 'Orders awaiting payment',
                'value' => (int) $orders->orders_unpaid,
            ],
            [
                'title' => 'Converted Leads',
                'sub_title' => 'Leads converted into orders',
                'value' => (int) $orders->converted_leads,
            ],
            [
                'title' => 'Invoiced Amount',
                'sub_title' => 'Total amount invoiced',
                'value' => round((float) $invoiced, 2),
            ],
            [
                'title' => 'Outstanding Amount',
                'sub_title' => 'Amount pending collection',
                'value' => round((float) $invoices->outstanding_amount, 2),
            ],
            [
                'title' => 'Revenue',
                'sub_title' => 'Total revenue received',
                'value' => round((float) $payments->revenue, 2),
            ],
            [
                'title' => 'Refunds',
                'sub_title' => 'Total amount refunded',
                'value' => round((float) $payments->refunds, 2),
            ],
            [
                'title' => 'Payments Count',
                'sub_title' => 'Total payments processed',
                'value' => (int) $payments->payments_count,
            ],
            [
                'title' => 'Average Order Value',
                'sub_title' => 'Average invoiced amount per order',
                'value' => $ordersTotal > 0
                    ? round($invoiced / $ordersTotal, 2)
                    : 0,
            ],
        ];
    }

    /**
     * Orders / converted leads / revenue per team or per assigned user, keyed
     * by group id. Distinct (group, order) pairs first, so a lead with two
     * assignees in one team is not counted twice for that team.
     */
    protected function groupedOrderSales(string $groupBy, string $dateFrom, string $dateTo, ?int $teamId = null): Collection
    {
        $pairs = DB::table('entity_relationships as er')
            ->join('orders as o', 'o.lead_id', '=', 'er.model_id')
            ->where('er.model_type', 'Lead')
            ->whereNull('o.deleted_at')
            ->when($groupBy === 'team' || $teamId, fn ($q) => $q->join('team_user as tu', 'tu.user_id', '=', 'er.user_id'))
            ->when($teamId, fn ($q) => $q->where('tu.team_id', $teamId))
            ->select($groupBy === 'team' ? 'tu.team_id as group_id' : 'er.user_id as group_id', 'o.id as order_id')
            ->distinct();

        $orders = DB::query()->fromSub($pairs, 'g')
            ->join('orders as o', 'o.id', '=', 'g.order_id')
            ->whereBetween('o.created_at', [$dateFrom, $dateTo])
            ->groupBy('g.group_id')
            ->selectRaw('
                g.group_id,
                COUNT(*) as orders_total,
                COUNT(DISTINCT CASE WHEN o.status IN (?, ?) THEN o.lead_id END) as sales_generated
            ', $this->convertedOrderStatuses())
            ->get()
            ->keyBy('group_id');

        $revenue = DB::query()->fromSub($pairs, 'g')
            ->join('invoices as i', 'i.order_id', '=', 'g.order_id')
            ->join('payments as p', 'p.invoice_id', '=', 'i.id')
            ->whereNull('p.deleted_at')
            ->whereBetween('p.transaction_time', [$dateFrom, $dateTo])
            ->groupBy('g.group_id')
            ->selectRaw("g.group_id, SUM({$this->revenueSql()}) as revenue")
            ->pluck('revenue', 'group_id');

        return $orders->keys()->merge($revenue->keys())->unique()->mapWithKeys(fn ($id) => [$id => [
            'orders_total'    => (int) ($orders[$id]->orders_total ?? 0),
            'sales_generated' => (int) ($orders[$id]->sales_generated ?? 0),
            'revenue'         => round((float) ($revenue[$id] ?? 0), 2),
        ]]);
    }

    /**
     * Attach order sales to report rows (by $key), adding rows for groups that
     * sold in the period without any lead status activity.
     */
    protected function mergeSales(Collection $rows, string $key, Collection $sales, callable $describeMissing, array $zeroFields): Collection
    {
        $known = $rows->pluck($key)->all();
        $missing = $sales->keys()->reject(fn ($id) => in_array($id, $known))->values()->all();

        $extra = $missing
            ? collect($describeMissing($missing))->map(fn ($attrs) => (object) array_merge(array_fill_keys($zeroFields, 0), $attrs))
            : collect();

        return $rows->concat($extra)->map(function ($row) use ($key, $sales) {
            $stats = $sales->get($row->{$key}, ['orders_total' => 0, 'sales_generated' => 0, 'revenue' => 0]);
            foreach ($stats as $field => $value) {
                $row->{$field} = $value;
            }
            return $row;
        });
    }

    /**
     * Month-by-month orders placed, leads converted and revenue collected.
     */
    protected function monthlySales(string $dateFrom, string $dateTo, ?int $teamId = null): Collection
    {
        $orders = $this->scopeOrders(DB::table('orders as o'), $teamId)
            ->whereBetween('o.created_at', [$dateFrom, $dateTo])
            ->selectRaw("
                DATE_FORMAT(o.created_at, '%Y-%m') as month_key,
                COUNT(*) as orders,
                COUNT(DISTINCT CASE WHEN o.status IN (?, ?) THEN o.lead_id END) as total_sales
            ", $this->convertedOrderStatuses())
            ->groupBy('month_key')
            ->get()
            ->keyBy('month_key');

        $revenue = $this->scopeOrders(
            DB::table('payments as p')
                ->join('invoices as i', 'i.id', '=', 'p.invoice_id')
                ->join('orders as o', 'o.id', '=', 'i.order_id'),
            $teamId
        )
            ->whereNull('p.deleted_at')
            ->whereBetween('p.transaction_time', [$dateFrom, $dateTo])
            ->selectRaw("DATE_FORMAT(p.transaction_time, '%Y-%m') as month_key, SUM({$this->revenueSql()}) as revenue")
            ->groupBy('month_key')
            ->pluck('revenue', 'month_key');

        return $orders->keys()->merge($revenue->keys())->unique()->sort()->values()
            ->map(fn ($key) => [
                'month'       => Carbon::createFromFormat('Y-m', $key)->format('M Y'),
                'month_key'   => $key,
                'orders'      => (int) ($orders[$key]->orders ?? 0),
                'total_sales' => (int) ($orders[$key]->total_sales ?? 0),
                'revenue'     => round((float) ($revenue[$key] ?? 0), 2),
            ]);
    }

    /**
     * Leads created by the given authors that have a paid / partial order
     * placed in the period.
     */
    protected function convertedLeadsByAuthors(array $authorIds, string $dateFrom, string $dateTo): int
    {
        return DB::table('orders as o')
            ->join('leads as l', 'l.id', '=', 'o.lead_id')
            ->whereNull('o.deleted_at')
            ->whereNull('l.deleted_at')
            ->whereIn('l.author_id', $authorIds)
            ->whereIn('o.status', $this->convertedOrderStatuses())
            ->whereBetween('o.created_at', [$dateFrom, $dateTo])
            ->distinct()
            ->count('o.lead_id');
    }
}
