<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\DTOs\RequestParams;
use App\Http\Controllers\Controller;
use App\Http\Requests\InvoiceRequest;
use App\Http\Requests\IndexMethodRequest;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Models\Order;
use App\Repositories\Contracts\InvoiceRepositoryContract;
use App\Repositories\Contracts\OrderRepositoryContract;
use Exception;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class InvoiceController extends Controller
{
    public function __construct(
        protected InvoiceRepositoryContract $repo,
        protected OrderRepositoryContract $orderRepo,
        protected string $model = 'Invoice'
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(IndexMethodRequest $request)
    {
        $validated = $request->validated();

        $params = RequestParams::fromValidatedRequest($validated);
        $response = $this->repo->getAll($params);

        return successResponse($response, trans('generic.index', ['model' => $this->model]), 200, $params->paginate);
    }

    /**
     * List invoices created against an order.
     */
    public function orderInvoices(Order $order)
    {
        $invoices = $order->invoices()->with(['account', 'paymentType', 'currency', 'company'])->latest()->get();

        return successResponse(InvoiceResource::collection($invoices), trans('generic.index', ['model' => $this->model]));
    }

    /**
     * Create an invoice against an order (supports multiple/partial invoices).
     */
    public function store(InvoiceRequest $request)
    {
        $payload = $request->validated();

        try {
            $response = DB::transaction(fn () => $this->repo->storeModel($payload));

            return successResponse($response, trans('generic.store', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    public function storeOrderInvoice(InvoiceRequest $request, Order $order)
    {
        try {
            $response = DB::transaction(
                fn () => $this->orderRepo->storeOrderInvoiceModel($order, $request->validated())
            );

            return successResponse($response, trans('generic.store', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Invoice $invoice)
    {
        $response = $this->repo->showModel($invoice, [
            'author', 'order.lead', 'order.customer', 'order.orderServices', 'brand', 'company', 'currency', 'account', 'paymentType', 'hasPayments', 'allocations.payment',
        ]);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(InvoiceRequest $request, Invoice $invoice)
    {
        $payload = $request->validated();

        try {
            $response = null;
            DB::transaction(function () use (&$response, $payload, $invoice) {
                $response = $this->repo->updateModel($invoice, $payload);
            });
            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Invoice $invoice)
    {
        try {
            $response = $this->repo->softDeleteModel($invoice);
            return successResponse($response, trans('generic.destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Restore the specified resource.
     */
    public function restore(Invoice $invoice)
    {
        try {
            $response = $this->repo->restoreModel($invoice);
            return successResponse($response, trans('generic.restore', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource permanently.
     */
    public function permanentlyDestroy(Invoice $invoice)
    {
        try {
            $response = $this->repo->permanentlyDeleteModel($invoice);
            return successResponse($response,  trans('generic.permanently_destroy', ['model' => $this->model]));
        } catch (Exception $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    public function generatePDF(Invoice $invoice)
    {
        $invoice->loadMissing([
            'brand',
            'account',
            'currency',
            'order.lead',
            'order.orderServices.service',
        ]);

        $lead = $invoice?->order?->lead;

        $data = array(
            'invoice' => $invoice,
            'order' => $invoice?->order ?? '',
            'name' => $lead?->name,
            'email' => $lead?->email,
            'phonenumber' => $lead?->phone,
            'address' => $lead?->address,
            'id' => $invoice?->order?->order_number,
            'amount' => $invoice->amount,
            'brand' => $invoice?->brand,
            'currency' => $invoice?->currency?->symbol,
            'payment_account' => $invoice?->account,
        );

        $paidAmount = (float) $invoice->allocations()
            ->whereHas('payment', fn ($query) => $query->where('status', \App\Enum\PaymentStatusEnum::PAID->value))
            ->sum('amount_applied');

        $pdf = Pdf::loadView('invoices.pdf-invoice', [
                'data' => $data,
                'paidAmount' => $paidAmount,
        ])->setPaper('a4', 'portrait');

        return $pdf->download("invoice-{$invoice->id}.pdf");
    }
}
