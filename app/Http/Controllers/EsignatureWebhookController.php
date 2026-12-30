<?php

namespace App\Http\Controllers;

use App\Models\ESignContract;
use App\Models\ESignTemplate;
use App\Models\Lead;
use App\Models\Status;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class EsignatureWebhookController extends Controller
{
    public function handle(Request $request)
    {
        Log::info('E-Sign webhook received', [
            'status' => $request->input('status'),
            'contract_id' => data_get($request->input('data'), 'contract.id'),
        ]);

        $status = $request->input('status');
        $data = $request->input('data');

        if (!$status || !is_array($data)) {
            return response()->json(['error' => 'Invalid payload'], 400);
        }

        switch ($status) {
            case 'contract-sent-to-signer':
            case 'contract-signed':
            case 'contract-declined':
            case 'contract-completed':
                $this->handleContractStatus($status, $data);
                break;

            case 'template.created':
                $this->handleTemplateCreated($data);
                break;

            default:
                Log::info('Unhandled webhook status', ['status' => $status]);
        }

        return response()->json(['success' => true]);
    }

    protected function handleContractStatus($status, array $data)
    {
        $contractData = $data['contract'] ?? [];
        $signerData   = $data['signer'] ?? [];
        
        if (empty($contractData['id'])) {
            Log::warning('Missing contract ID in webhook', ['status' => $status]);
            return;
        }   

        $contract = ESignContract::where(
            'contract_api_id',
            $contractData['id']
        )->first();

        if ($contract) {
            $contract->eSignContractLogs()->create([
                'status' => $contractData['status'] ?? $status,
                'signed_at' => $contractData['finalized_at'] ?? null,
                'contract_pdf_url' => $contractData['contract_pdf_url'] ?? null,
                'payload' => $data,
            ]);

            $lead = $contract->lead;

            // ✅ MANUAL NOTIFICATION RIGHT AFTER SAVE
            $title = 'Contract Status Updated';
            $message = "The status of contract for lead '{lead}' has been updated.";
            $type = 'contract_status_updated';
            $this->notifyAssignees($lead, $title, $message, $type);
        } else {
            $lead = !empty($signerData['email'])
                ? Lead::where('email', $signerData['email'])->first()
                : null;

            if (empty($lead)) {
                Log::warning('Lead not found for e-sign webhook signer');
                return;
            }else{
                $lead_id = $lead->id;
            }
            // ✅ Create full record
            $model = ESignContract::create([
                'lead_id' => $lead_id ?? null,
                'template_id' => null,
                'contract_api_id' => $contractData['id'],
                'title'           => $contractData['title'] ?? null,
                'signer_api_id'   => $signerData['id'] ?? null,
            ]);

            if($model){
                $model->eSignContractLogs()->create([
                    'status' => $contractData['status'] ?? $status,
                    'sign_page_url' => $signerData['sign_page_url'] ?? null,
                    'signed_at' => now(),
                    'expires_at' => $contractData['expires_at'] ?? null,
                    'payload' => $data,
                ]);
            }

            // ✅ MANUAL NOTIFICATION RIGHT AFTER SAVE
            $title = 'Contract Sent to client';
            $message = "The contract of lead '{lead}' has been sent to client.";
            $type = 'contract_sent';
            $this->notifyAssignees($lead, $title, $message, $type);
        }
    }

    public function notifyAssignees($lead, $title, $message, $type)
    {
        $assignees = $lead->assignees;

        if (!$assignees || !$assignees->count()) {
            return;
        }

        $link = rtrim(env('FULL_APP_URL'), '/') . '/leads/' . $lead->uuid;
        $leadName = $lead->name ?? 'N/A';

        foreach ($assignees as $user) {
            $lead->notifyUser(
                $user,
                $title,
                str_replace('{lead}', $leadName, $message),
                $link,
                $type
            );
        }
    }

    protected function handleTemplateCreated(array $data)
    {
        ESignTemplate::updateOrCreate(
            ['template_id' => $data['id']], // unique template ID from eSignatures
            [
                'title' => $data['name'] ?? null,
                'template_created_at' => $data['created_at'] ?? null,
                'status' => Status::where('model', 'ESignTemplate')->where('name', 'active')->value('id') ?? null,
                'payload' => $data, 
            ]
        );
    }
}
