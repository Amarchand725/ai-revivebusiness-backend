<?php

namespace App\Exports;

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class ReportExport implements FromCollection, WithHeadings, ShouldAutoSize
{
    protected $filters;

    public function __construct($filters = [])
    {
        $this->filters = $filters;
    }

    public function collection()
    {
        $query = DB::table('leads as l')
            ->leftJoin('sources as src', 'src.id', '=', 'l.source_id')
            ->leftJoin('users as u', 'u.id', '=', 'l.author_id')

            ->leftJoin('statuses as st', function ($join) {
                $join->where('st.model', 'Lead')->where('st.name', 'Sale Generated');
            })
            ->leftJoin('log_entity_statuses as les', function ($join) {
                $join->on('les.model_id', '=', 'l.id')
                    ->on('les.status_id', '=', 'st.id')
                    ->where('les.model_type', 'Lead')
                    ->whereRaw("les.id = (
                        SELECT MAX(id)
                        FROM log_entity_statuses
                        WHERE model_id = l.id AND model_type = 'Lead' AND status_id = st.id
                    )");
            })

            ->leftJoin('invoices as i', function ($join) {
                $join->whereRaw('i.id = (
                    SELECT MAX(i2.id)
                    FROM invoices i2
                    JOIN orders o2 ON o2.id = i2.order_id
                    WHERE o2.lead_id = l.id
                )');
            })
            ->leftJoin('order_services as os', 'os.order_id', '=', 'i.order_id')
            ->leftJoin('services as s', 's.id', '=', 'os.service_id')
            ->leftJoin('payment_accounts as pa', 'pa.id', '=', 'i.account_id')

            ->whereNotNull('les.id');

        // 🔍 Filters (Optional)
        if (!empty($this->filters['agent_id'])) {
            $query->where('l.author_id', $this->filters['agent_id']);
        }

        if (!empty($this->filters['campaign_id'])) {
            $query->where('l.source_id', $this->filters['campaign_id']);
        }

        if (!empty($this->filters['month'])) {
            $query->whereRaw("DATE_FORMAT(les.created_at, '%Y-%m') = ?", [$this->filters['month']]);
        }

        return $query->select([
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
    }

    public function headings(): array
    {
        return [
            'Client Name',
            'Service',
            'Lead Month',
            'Closing Month',
            'Amount Payment Received',
            'Revenue',
            'Upsell/Sale',
            'Priority',
            'Sales Date',
            'Campaign',
            'Status',
            'Mode of Payment',
            'Agent',
            'Date',
        ];
    }
}