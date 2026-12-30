<?php

namespace App\Http\Controllers\Api\Customer;

use App\Models\Attachment;
use App\Models\Customer;
use App\Models\Dba;
use Illuminate\Database\Eloquent\Model;
use App\Http\Controllers\Controller;
use App\Http\Requests\AttachmentRequest;
use App\Mail\DocumentRequiredMail;
use App\Models\Lead;
use App\Models\Order;
use Pion\Laravel\ChunkUpload\Receiver\FileReceiver;
use Pion\Laravel\ChunkUpload\Handler\HandlerFactory;
use App\Repositories\Contracts\AttachmentRepositoryContract;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Pion\Laravel\ChunkUpload\Exceptions\UploadMissingFileException;
use Illuminate\Support\Facades\Storage;
use Throwable;

class AttachmentController extends Controller
{
    public function __construct(
        protected AttachmentRepositoryContract $repo,
        protected string $model = 'Attachment'
    ) {}

    /**
     * Store a newly created resource in storage.
     */
    public function store(AttachmentRequest $request)
    {
        $this->authorizeRequestedModel($request);

        if($request->input('status')==3){ //3=required document
            try {
                $order = $this->authorizedOrder($request->input('model_id'));

                if(empty($order)){
                    return errorResponse('Order not found.', 404);
                }else{
                    $response = $order->attachments()->create([
                        'title' => $request->input('file_title'),
                        'comment'    => $request->input('comment'),
                        'status'     => $request->input('status'),
                    ]);

                    $link = rtrim(config('system.client_login_portal_base_url'), '/') . '/login';
                    $orderNo = $order->order_number ?? 'N/A';
                    $assignee = $order->customer;
                    $lead = $order->lead;

                    if(!empty($assignee) && $lead){
                        $lead->notifyUser(
                            $assignee,
                            "Document Required",
                            "A new document has been requested for order '{$orderNo}'. Please upload it at your earliest convenience.",
                            $link,
                            'document_required'
                        );

                        $customerName = $lead?->name;
                        $reason = $response->comment ?? 'An additional document is required.';

                        if($assignee->is_subscribed && $lead?->email){
                            Mail::to($lead->email)
                                ->queue(new DocumentRequiredMail($response->title, $reason, $customerName, $assignee));

                            Log::info("Customer required document order queued for {$order->order_number}");
                        }

                        if ($assignee->onesignal_player_id) {
                            sendOneSignal(
                                $assignee->onesignal_player_id,
                                "Document Required",
                                "A new document has been requested for order '{$orderNo}'. Please upload it at your earliest convenience.",
                                $link
                            );
                        }
                    }
                    return successResponse($response, trans('generic.store', ['model' => $this->model]));
                }
            } catch (Throwable $e) {
                Log::error('Customer attachment request failed', ['error' => $e->getMessage()]);

                return errorResponse('Attachment request could not be completed.', 500);
            }
        }else{
            $receiver = new FileReceiver('file', $request, HandlerFactory::classFromRequest($request));

            if ($receiver->isUploaded() === false) {
                throw new UploadMissingFileException();
            }

            $save = $receiver->receive();

            if ($save->isFinished()) {
                try {
                    $payload = [
                        'file' => $save->getFile(),
                        'model_type' => $request->input('model_type'),
                        'model_id' => $request->input('model_id'),
                        'file_title' => $request->input('file_title'),
                        'disk' => $request->input('disk') ?? null,
                        'comment' => $request->input('comment') ?? null,
                        'status' => $request->input('status') ?? null,
                        'from' => $request->input('from') ?? null,
                    ];

                    $response =  $this->repo->storeModel($payload);

                    return successResponse($response, trans('generic.store', ['model' => $this->model]));
                } catch (Throwable $e) {
                    Log::error('Attachment upload failed', [
                        'message' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                    ]);

                    return errorResponse('Attachment upload could not be completed.', 500);
                }
            }

            $handler = $save->handler();

            return response()->json([
                'done' => $handler->getPercentageDone(),
                'status' => true
            ]);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(AttachmentRequest $request, Attachment $attachment)
    {
        $this->authorizeAttachment($attachment);
        $payload = $request->validated();

        try {
            $response = $this->repo->updateModel($attachment, $payload);
            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Throwable $e) {
            Log::error('Upload Error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return errorResponse('Attachment update could not be completed.', 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Attachment $attachment)
    {
        $this->authorizeAttachment($attachment);

        try {
            $response = $this->repo->softDeleteModel($attachment);
            return successResponse($response, trans('generic.destroy', ['model' => $this->model]));
        } catch (Throwable $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    public function download(Request $request)
    {
        $validated = $request->validate(['path' => ['required', 'string']]);
        $url = $validated['path'];
        $parsedPath = parse_url($url, PHP_URL_PATH);
        $filePath = ltrim($parsedPath ?: '', '/');

        $attachment = Attachment::where('path', $url)
            ->orWhere('path', $filePath)
            ->firstOrFail();

        $this->authorizeAttachment($attachment);

        $disk = $attachment->disk ?? 's3';
        if (!Storage::disk($disk)->exists($attachment->path)) {
            return response()->json(['message' => 'File not found'], 404);
        }

        return Storage::disk($disk)->download($attachment->path);
    }

    public function attachOrder(Request $request)
    {
        $validated = $request->validate([
            'model_id' => ['required', 'uuid', 'exists:orders,uuid'],
            'model_type' => ['required', 'in:Order'],
            'status' => ['nullable', 'integer'],
            'attachments' => ['required', 'array', 'min:1'],
            'attachments.*' => ['required', 'uuid', 'exists:attachments,uuid'],
        ]);

        $order = $this->authorizedOrder($validated['model_id']);
        abort_unless($order, 403);

        $attachments = Attachment::whereIn('uuid', $validated['attachments'])->get();
        abort_unless($attachments->count() === count(array_unique($validated['attachments'])), 404);

        foreach ($attachments as $attachment) {
            $this->authorizeAttachment($attachment);
        }

        DB::transaction(function () use ($order, $attachments, $validated) {
            if (array_key_exists('status', $validated)) {
                $order->attachments()
                    ->where('status', $validated['status'])
                    ->whereNotIn('id', $attachments->pluck('id'))
                    ->delete();
            }

            Attachment::whereIn('id', $attachments->pluck('id'))->update([
                'model_id' => $order->id,
                'model_type' => $order->getMorphClass(),
            ]);
        });

        return successResponse([], trans('generic.update', ['model' => $this->model]));
    }

    protected function authorizeRequestedModel(Request $request): void
    {
        $type = $request->input('model_type');
        $id = $request->input('model_id');

        if (! $type || ! $id) {
            return;
        }

        $class = config("attachments.customer_models.{$type}");
        abort_unless($class, 403);

        $model = $class::where('uuid', $id)->first();
        abort_unless($model && $this->customerCanAccessModel($request->user(), $model), 403);
    }

    protected function authorizedOrder(string $uuid): ?Order
    {
        $order = Order::where('uuid', $uuid)->first();

        return $order && $this->customerCanAccessModel(request()->user(), $order) ? $order : null;
    }

    protected function authorizeAttachment(Attachment $attachment): void
    {
        $customer = request()->user();
        $model = $attachment->model;
        $ownsUnattachedFile = ! $model
            && $attachment->author instanceof Customer
            && (int) $attachment->author->id === (int) $customer->id;

        abort_unless($ownsUnattachedFile || ($model && $this->customerCanAccessModel($customer, $model)), 403);
    }

    protected function customerCanAccessModel(Customer $customer, Model $model): bool
    {
        return match (true) {
            $model instanceof Order => (int) $model->customer_id === (int) $customer->id
                || ((int) $model->lead_id === (int) $customer->lead_id && $customer->lead_id !== null),
            $model instanceof Lead => (int) $model->id === (int) $customer->lead_id,
            $model instanceof Dba => (int) $model->lead_id === (int) $customer->lead_id && $customer->lead_id !== null,
            default => false,
        };
    }
}
