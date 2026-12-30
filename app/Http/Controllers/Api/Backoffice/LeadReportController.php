<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\Enum\SaleTypeEnum;
use App\Enum\TransactionTypeEnum;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeadReportController extends Controller
{
    /** Upper bound on the month columns clientsAsPerStatus will build. */
    private const MAX_REPORT_MONTHS = 36;

    public function index(){
        $response = DB::table('leads as l')
            ->leftJoin('sources as src', 'src.id', '=', 'l.source_id')
            ->leftJoin('users as u', 'u.id', '=', 'l.author_id')
            ->join('orders as o', 'o.lead_id', '=', 'l.id')
            ->join('invoices as i', 'i.order_id', '=', 'o.id')
            ->leftJoin('order_services as os', 'os.order_id', '=', 'o.id')
            ->leftJoin('services as s', 's.id', '=', 'os.service_id')
            ->leftJoin('payment_accounts as pa', 'pa.id', '=', 'i.account_id')
            ->join('statuses as st', function ($join) {
                $join->where('st.model', 'Lead')->where('st.name', 'Completed');
            })
            ->join('log_entity_statuses as les', function ($join) {
                $join->on('les.model_id', '=', 'l.id')
                    ->on('les.status_id', '=', 'st.id')
                    ->where('les.model_type', 'Lead');
            })
            ->whereNull('l.deleted_at')
            ->whereNull('o.deleted_at')
            ->whereNull('i.deleted_at')
            ->select([
                'l.name as client_name',
                's.name as service',
                DB::raw("DATE_FORMAT(l.created_at, '%Y-%m') as lead_month"),
                DB::raw("DATE_FORMAT(les.created_at, '%Y-%m') as closing_month"),
                'i.amount as amount_payment_received',
                'i.amount as revenue',
                DB::raw("'Sale' as upsell_sale"),
                DB::raw("'High' as priority"),
                'les.created_at as sales_date',
                'src.name as campaign',
                'st.name as status',
                'pa.name as mode_of_payment',
                'u.name as agent',
                'i.created_at as date',
            ])
            ->get();
            
            return successResponse($response, 'Sale Information Report Generated Successfully.', 200);
    }

    public function salesInformation()
    {
        $credit = TransactionTypeEnum::CREDIT->value;
        $debit  = TransactionTypeEnum::DEBIT->value;

        // Referral variants still are front / up sales, so they belong in those
        // totals — and get their own column too. Quoted here so the CASE below
        // stays readable; every value comes from the enum, never user input.
        $quote = fn (array $values) => "'".implode("','", $values)."'";

        $front    = $quote(SaleTypeEnum::frontSaleValues());
        $up       = $quote(SaleTypeEnum::upSaleValues());
        $referral = $quote(SaleTypeEnum::referralValues());
        $down     = $quote([SaleTypeEnum::DOWN_SELL->value]);

        // A refund flips the payment row's own type from credit to debit
        // (see PaymentController::updateStatus), so credit == money kept.
        $money = DB::table('payments')
            ->selectRaw("
                invoice_id,
                SUM(CASE WHEN type = '{$credit}' THEN amount ELSE 0 END) as paid_amount,
                SUM(CASE WHEN type = '{$debit}'  THEN amount ELSE 0 END) as refund_amount
            ")
            ->whereNull('deleted_at')
            ->groupBy('invoice_id');

        // Latest status log per lead, whatever that status is.
        $latestStatus = DB::table('log_entity_statuses')
            ->selectRaw('model_id, MAX(id) as max_id')
            ->where('model_type', 'Lead')
            ->groupBy('model_id');

        $response = DB::table('invoices as i')
            ->join('orders as o', 'o.id', '=', 'i.order_id')
            ->join('leads as l', 'l.id', '=', 'o.lead_id')

            // One row per invoice — cannot multiply the SUMs below.
            ->leftJoinSub($money, 'pm', 'pm.invoice_id', '=', 'i.id')

            // One row per lead — cannot multiply the SUMs below.
            ->leftJoinSub($latestStatus, 'latest_status', 'latest_status.model_id', '=', 'l.id')
            ->leftJoin('log_entity_statuses as les', 'les.id', '=', 'latest_status.max_id')
            ->leftJoin('statuses as st', 'st.id', '=', 'les.status_id')

            ->whereNull('i.deleted_at')
            ->whereNull('o.deleted_at')
            ->whereNull('l.deleted_at')

            ->select([
                'l.name as client_name',
                'st.name as status',

                DB::raw("COALESCE(SUM(i.amount), 0) as total_amount"),
                DB::raw("COALESCE(SUM(pm.paid_amount), 0) as paid_amount"),
                DB::raw("COALESCE(SUM(pm.refund_amount), 0) as refund"),
                DB::raw("GREATEST(COALESCE(SUM(i.amount), 0) - COALESCE(SUM(pm.paid_amount), 0), 0) as pending_amount"),

                DB::raw("COALESCE(SUM(CASE WHEN o.sale_type IN ({$front})    THEN i.amount ELSE 0 END), 0) as front_sale"),
                DB::raw("COALESCE(SUM(CASE WHEN o.sale_type IN ({$up})       THEN i.amount ELSE 0 END), 0) as up_sale"),
                DB::raw("COALESCE(SUM(CASE WHEN o.sale_type IN ({$referral}) THEN i.amount ELSE 0 END), 0) as referral_sale"),
                DB::raw("COALESCE(SUM(CASE WHEN o.sale_type IN ({$down})     THEN i.amount ELSE 0 END), 0) as down_sell"),
            ])
            ->groupBy('l.id')
            ->orderByRaw('SUM(i.amount) DESC')
            ->get();

        return successResponse($response, 'Sale Information Report Generated Successfully.', 200);
    }

    public function paymentSummary()
    {
        $credit = TransactionTypeEnum::CREDIT->value;
        $debit  = TransactionTypeEnum::DEBIT->value;

        // Step 1: money per invoice. A refund flips the payment row's own type
        // to debit (see PaymentController::updateStatus), so credit == kept.
        $money = Payment::selectRaw("
                invoice_id,
                SUM(CASE WHEN type = '{$credit}' THEN amount ELSE 0 END) as received,
                SUM(CASE WHEN type = '{$debit}'  THEN amount ELSE 0 END) as refund,
                SUM(CAST(COALESCE(revenue, 0) AS DECIMAL(12,2))) as revenue
            ")
            ->groupBy('invoice_id');

        // Step 2: select monthly summary
        $response = Invoice::query()
            ->leftJoinSub($money, 'pm', 'pm.invoice_id', '=', 'invoices.id')

            ->selectRaw("
                DATE_FORMAT(invoices.created_at, '%b-%Y') as month,

                SUM(invoices.amount) as amount,

                SUM(COALESCE(pm.received, 0)) as received,

                SUM(COALESCE(pm.refund, 0)) as refund,

                SUM(GREATEST(invoices.amount - COALESCE(pm.received, 0), 0)) as remaining,

                SUM(COALESCE(pm.revenue, 0)) as revenue
            ")

            ->groupByRaw("YEAR(invoices.created_at), MONTH(invoices.created_at)")
            ->orderByRaw("YEAR(invoices.created_at) DESC, MONTH(invoices.created_at) DESC")
            ->get();

        return successResponse($response, 'Payment summary generated successfully.', 200);
    }

    // public function paymentSummary(){
    //     $response = Payment::selectRaw("
    //             DATE_FORMAT(transaction_time, '%b-%Y') as month,
    //             SUM(amount) as total_payment
    //         ")
    //         ->groupByRaw("YEAR(transaction_time), MONTH(transaction_time)")
    //         ->orderByRaw("YEAR(transaction_time), MONTH(transaction_time)")
    //         ->get();

    //     return successResponse($response, 'Payment summary generated successfully.', 200);
    // }

    public function clientsAsPerStatus(Request $request){
        $payload = $request->validate([
            'from_date' => ['required', 'date'],
            'to_date'   => ['required', 'date', 'after_or_equal:from_date'],
        ]);

        $from = Carbon::parse($payload['from_date'])->startOfDay();
        $to   = Carbon::parse($payload['to_date'])->endOfDay();

        // One column per month the range touches, capped so a very wide range
        // cannot build a query with hundreds of aggregates.
        $months = collect();
        $current = $from->copy()->startOfMonth();
        $lastMonth = $to->copy()->startOfMonth();

        while ($current <= $lastMonth && $months->count() < self::MAX_REPORT_MONTHS) {
            $months->push($current->format('Y-m'));
            $current->addMonth();
        }

        // Latest status log per lead. model_type matters: log_entity_statuses
        // also holds Dba rows, and their model_id collides with lead ids —
        // without this filter a Dba status gets reported against a lead.
        $latestStatusSub = DB::table('log_entity_statuses as les1')
            ->select('les1.model_id', 'les1.status_id')
            ->where('les1.model_type', 'Lead')
            ->whereRaw("les1.id = (
                SELECT MAX(les2.id)
                FROM log_entity_statuses les2
                WHERE les2.model_id = les1.model_id
                  AND les2.model_type = 'Lead'
            )");

        $query = DB::table('leads as l')
            ->joinSub($latestStatusSub, 'les', function ($join) {
                $join->on('les.model_id', '=', 'l.id');
            })
            ->join('statuses as s', 's.id', '=', 'les.status_id')
            ->whereNull('l.deleted_at')
            ->select('s.name as status');

        foreach ($months as $month) {
            $query->selectRaw(
                "SUM(CASE WHEN DATE_FORMAT(l.created_at, '%Y-%m') = ? THEN 1 ELSE 0 END) as `{$month}`",
                [$month]
            );
        }

        $query->selectRaw("COUNT(l.id) as total");

        $data = $query
            ->whereBetween('l.created_at', [$from, $to])
            ->groupBy('s.name')
            ->orderBy('s.name')
            ->get();

        $grand = ['status' => 'Total'];

        foreach ($months as $month) {
            $grand[$month] = (int) $data->sum($month);
        }

        $grand['total'] = (int) $data->sum('total');

        $data->push((object) $grand);

        return successResponse($data, 'No of Clients As Per Status.', 200);
    }
}
