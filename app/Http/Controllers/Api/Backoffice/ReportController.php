<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\Http\Controllers\Controller;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Exports\CallsCounterExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class ReportController extends Controller
{
    public function callsCounterSummary(Request $request){
        $from = $request->date_from
            ? Carbon::parse($request->date_from)->toDateString()
            : now()->startOfMonth()->toDateString();

        $to = $request->date_to
            ? Carbon::parse($request->date_to)->toDateString()
            : now()->endOfMonth()->toDateString();

        $teamId = null;
        
        if(!empty($request->team_id)){
            $team   = Team::where("uuid", $request->team_id)->first();
            if(!empty($team)){
                $teamId = $team->id;    
            }
        }

        $summary = DB::table('agent_call_reports as acr')
            ->join('users as u', 'u.id', '=', 'acr.user_id')

            ->leftJoin('team_user as tu', 'tu.user_id', '=', 'u.id')

            ->when($teamId, function ($query) use ($teamId) {
                $query->where('tu.team_id', $teamId);
            })
            // leads created by agent
            ->leftJoin('leads as l', 'l.author_id', '=', 'u.id')

            // assigned leads
            ->leftJoin('entity_relationships as er', function ($join) {
                $join->on('er.user_id', '=', 'u.id')
                    ->where('er.model_type', 'Lead');
            })

            // status logs
            ->leftJoin('log_entity_statuses as les', function ($join) {
                $join->on('les.model_id', '=', 'er.model_id')
                    ->where('les.model_type', 'Lead');
            })

            ->leftJoin('statuses as s', 's.id', '=', 'les.status_id')

            ->select(
                'acr.user_id',
                'u.name',

                DB::raw("DATE_FORMAT(acr.report_date,'%Y-%m') as month_key"),
                DB::raw("DATE_FORMAT(acr.report_date,'%b %Y') as report_month"),

                DB::raw('SUM(acr.no_of_dials) as no_of_dials'),
                DB::raw('SUM(acr.answered_calls) as answered_calls'),

                DB::raw("TIME_FORMAT(SEC_TO_TIME(SUM(TIME_TO_SEC(acr.call_duration))), '%H:%i:%s') as call_duration"),

                DB::raw('SUM(acr.interested_leads) as interested_leads'),

                // leads created
                DB::raw('COUNT(DISTINCT l.id) as leads_gen'),

                // assigned leads
                DB::raw('COUNT(DISTINCT er.model_id) as assigned_leads'),

                // approved
                DB::raw("COUNT(DISTINCT CASE WHEN s.name='Approved' THEN les.model_id END) as approved_leads"),

                // sales
                DB::raw("COUNT(DISTINCT CASE WHEN s.name='Sale Generated' THEN les.model_id END) as sales_generated")
            )

            ->whereBetween('acr.report_date', [$from, $to])

            ->groupBy(
                'acr.user_id',
                'u.name',
                DB::raw("DATE_FORMAT(acr.report_date,'%Y-%m')")
            )

            ->orderBy('month_key')

            ->get();

            $summary = $summary->map(function ($row) {

                // Qualified Lead %
                $row->qualified_lead = $row->answered_calls > 0
                    ? round(($row->approved_leads / $row->answered_calls) * 100, 2)
                    : 0;

                // Closing %
                $row->closing_lead = $row->approved_leads > 0
                    ? round(($row->sales_generated / $row->approved_leads) * 100, 2)
                    : 0;

                return $row;
            });

        return successResponse($summary, 'Calls Counter Summary', 200);
    }
    public function leadsComments(Request $request){
        $leads = DB::table('leads as l')
            ->join('dbas as d', 'd.lead_id', '=', 'l.id')
            ->leftJoin('entity_relationships as er', function ($join) {
                $join->on('er.model_id', '=', 'l.id')
                    ->where('er.model_type', 'Lead');
            })
            ->leftJoin('users as u', 'u.id', '=', 'er.user_id')
            ->select(
                'l.id as lead_id',
                'd.created_at as date',
                'l.dba_name',
                'u.name as agent_name',
                'u.phone as number'
            )
            ->groupBy('l.id','d.created_at','l.dba_name','u.name','u.phone')
            ->get()
            ->keyBy('lead_id');

            $followups = DB::table('log_entity_statuses as les')
                ->where('les.model_type', 'Lead')
                ->whereIn('les.status_id', function ($q) {
                    $q->select('id')
                    ->from('statuses')
                    ->where('name', 'Follow Up');
                })
                ->select(
                    'les.model_id as lead_id',
                    'les.date as followup_date',
                    'les.description as remarks'
                )
                ->orderBy('les.created_at')
                ->get()
                ->groupBy('lead_id');

        $report = $leads->map(function ($lead) use ($followups) {
            $logs = $followups->get($lead->lead_id, collect());
            return [
                'lead_id' => $lead->lead_id,
                'date' => date('d-M-Y', strtotime($lead->date)),
                'dba_name' => $lead->dba_name,
                'number' => $lead->number,
                'agent_name' => $lead->agent_name,
                'followups' => $logs
                    ->sortBy('followup_date')  // sort ascending by followup date
                    ->values()                 // reset keys so index starts from 0
                    ->map(function ($log, $index) {
                        $ordinal = ['First', 'Second', 'Third', 'Fourth', 'Fifth', 'Sixth']; // Extend if needed
                        $label = $ordinal[$index] ?? ($index + 1) . 'th';
                        return [
                            'follow_up_label' => $label . ' Follow Up',
                            'follow_up_date' => date('d-M-Y', strtotime($log->followup_date)),
                            'remarks' => $log->remarks,
                        ];
                    }) 
                    ->values() // optional, if you want to reindex after mapping
            ];
        })->values();

        return successResponse($report, 'Calls Counter Summary', 200);
    }

    public function callsCounterExport(Request $request)
    {
        $from = $request->date_from
            ? Carbon::parse($request->date_from)->toDateString()
            : now()->startOfMonth()->toDateString();

        $to = $request->date_to
            ? Carbon::parse($request->date_to)->toDateString()
            : now()->endOfMonth()->toDateString();

        $teamId = null;
        
        if(!empty($request->team_id)){
            $team   = Team::where("uuid", $request->team_id)->first();
            if(!empty($team)){
                $teamId = $team->id;    
            }
        }

        $summary = DB::table('agent_call_reports as acr')
            ->join('users as u', 'u.id', '=', 'acr.user_id')

            ->leftJoin('team_user as tu', 'tu.user_id', '=', 'u.id')

            ->when($teamId, function ($query) use ($teamId) {
                $query->where('tu.team_id', $teamId);
            })
            // leads created by agent
            ->leftJoin('leads as l', 'l.author_id', '=', 'u.id')

            // assigned leads
            ->leftJoin('entity_relationships as er', function ($join) {
                $join->on('er.user_id', '=', 'u.id')
                    ->where('er.model_type', 'Lead');
            })

            // status logs
            ->leftJoin('log_entity_statuses as les', function ($join) {
                $join->on('les.model_id', '=', 'er.model_id')
                    ->where('les.model_type', 'Lead');
            })

            ->leftJoin('statuses as s', 's.id', '=', 'les.status_id')

            ->select(
                'acr.user_id',
                'u.name',

                DB::raw("DATE_FORMAT(acr.report_date,'%Y-%m') as month_key"),
                DB::raw("DATE_FORMAT(acr.report_date,'%b %Y') as report_month"),

                DB::raw('SUM(acr.no_of_dials) as no_of_dials'),
                DB::raw('SUM(acr.answered_calls) as answered_calls'),

                DB::raw("TIME_FORMAT(SEC_TO_TIME(SUM(TIME_TO_SEC(acr.call_duration))), '%H:%i:%s') as call_duration"),

                DB::raw('SUM(acr.interested_leads) as interested_leads'),

                // leads created
                DB::raw('COUNT(DISTINCT l.id) as leads_gen'),

                // assigned leads
                DB::raw('COUNT(DISTINCT er.model_id) as assigned_leads'),

                // approved
                DB::raw("COUNT(DISTINCT CASE WHEN s.name='Approved' THEN les.model_id END) as approved_leads"),

                // sales
                DB::raw("COUNT(DISTINCT CASE WHEN s.name='Sale Generated' THEN les.model_id END) as sales_generated")
            )

            ->whereBetween('acr.report_date', [$from, $to])

            ->groupBy(
                'acr.user_id',
                'u.name',
                DB::raw("DATE_FORMAT(acr.report_date,'%Y-%m')")
            )

            ->orderBy('month_key')

            ->get();

            $summary = $summary->map(function ($row) {

                // Qualified Lead %
                $row->qualified_lead = $row->answered_calls > 0
                    ? round(($row->approved_leads / $row->answered_calls) * 100, 2)
                    : 0;

                // Closing %
                $row->closing_lead = $row->approved_leads > 0
                    ? round(($row->sales_generated / $row->approved_leads) * 100, 2)
                    : 0;

                return $row;
            });

        if ($request->type == 'excel') {
            return Excel::download(new CallsCounterExport($summary), 'calls_report.xlsx');
        }

        if ($request->type == 'pdf') {
            $pdf = Pdf::loadView('reports.calls_report_pdf', [
                'data' => $summary
            ]);

            return $pdf->download('calls_report.pdf');
        }
    }
}
