<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\Models\Attachment;
use App\Models\Order;
use App\Mail\DocumentRequiredMail;
use Illuminate\Support\Facades\Mail;
use App\DTOs\RequestParams;
use App\Http\Controllers\Controller;
use App\Http\Requests\AttachmentRequest;
use App\Http\Requests\IndexMethodRequest;
use Pion\Laravel\ChunkUpload\Receiver\FileReceiver;
use Pion\Laravel\ChunkUpload\Handler\HandlerFactory;
use App\Repositories\Contracts\AttachmentRepositoryContract;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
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
     * Display a listing of the resource.
     */
    public function index(IndexMethodRequest $request)
    {
        $validated = $request->validated();

        // You can add specific filters here if needed
        // Example: Add status filter if provided in the request
        if ($request->has('status')) {
            $validated['filters'] = $validated['filters'] ?? [];
            $validated['filters']['status'] = $request->input('status');
        }

        $params = RequestParams::fromValidatedRequest($validated);
        $response = $this->repo->getAll($params);

        return successResponse($response, trans('generic.index', ['model' => $this->model]), 200, $params->paginate);
    }

    /**
     * Store a newly created resource in storage.
     */

    public function store(AttachmentRequest $request)
    {
        if($request->input('status')==3){ //3=required document
            try {
                $model = Order::where('uuid', $request->input('model_id'))->first();

                if(empty($model)){
                    return successResponse(null, 'Order not found.');
                }else{
                    $response = $model->attachments()->create([
                        'title' => $request->input('file_title'),
                        'comment'    => $request->input('comment'),
                        'status'     => $request->input('status'),
                    ]);

                    $order = $model;
                    $link = rtrim(config('system.client_login_portal_base_url'), '/') . '/login';
                    $orderNo = $order->order_number ?? 'N/A';
                    $assignee = $order->customer;

                    if ($assignee) {
                        $response->notifyUser(
                            $assignee,
                            "Document Required",
                            "A new document has been requested for order no# '{$orderNo}'. Please upload it at your earliest convenience.",
                            $link,
                            'document_required'
                        );

                        $reason = $response->comment ?? 'An additional document is required.';
                        if ($assignee->is_subscribed && $order->lead?->email) {
                            Mail::to($order->lead->email)
                                ->queue(new DocumentRequiredMail($orderNo, $reason, $order->lead->name, $assignee));
                        }

                        if ($assignee->onesignal_player_id) {
                            sendOneSignal(
                                $assignee->onesignal_player_id,
                                "Document Required",
                                "A new document has been requested for order no# '{$orderNo}'. Please upload it at your earliest convenience.",
                                $link
                            );
                        }
                    }
                    return successResponse($response, trans('generic.store', ['model' => $this->model]));
                }
            } catch (Throwable $e) {
                Log::error('Back-office attachment request failed', ['error' => $e->getMessage()]);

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
                    $response =  $this->repo->storeModel([
                        'file' => $save->getFile(),
                        'model_type' => $request->input('model_type'),
                        'model_id' => $request->input('model_id'),
                        'file_title' => $request->input('file_title'),
                        'disk' => $request->input('disk') ?? null,
                        'comment' => $request->input('comment') ?? null,
                        'status' => $request->input('status') ?? null,
                        'from' => $request->input('from') ?? null,
                    ]);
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
     * Display the specified resource.
     */
    public function show(Attachment $attachment)
    {
        $response = $this->repo->showModel($attachment);
        return successResponse($response, trans('generic.show', ['model' => $this->model]));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(AttachmentRequest $request, Attachment $attachment)
    {
        $payload = $request->validated();
        try {
            $response = $this->repo->updateModel($attachment, $payload);
            return successResponse($response, trans('generic.update', ['model' => $this->model]));
        } catch (Throwable $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Attachment $attachment)
    {
        try {
            $response = $this->repo->softDeleteModel($attachment);
            return successResponse($response, trans('generic.destroy', ['model' => $this->model]));
        } catch (Throwable $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Restore the specified resource.
     */
    public function restore(Attachment $attachment)
    {
        try {
            $response = $this->repo->restoreModel($attachment);
            return successResponse($response, trans('generic.restore', ['model' => $this->model]));
        } catch (Throwable $e) {
            return errorResponse($e->getMessage(), 500);
        }
    }

    public function download(Request $request)
    {
        $url = $request->path;

        if (!$url) {
            return response()->json(['message' => 'No file URL provided'], 400);
        }

        $filePath = ltrim((string) parse_url($url, PHP_URL_PATH), '/');
        $attachment = Attachment::where('path', $filePath)->firstOrFail();
        $disk = $attachment->disk ?? 's3';

        if (!Storage::disk($disk)->exists($attachment->path)) {
            return response()->json(['message' => 'File not found'], 404);
        }

        return Storage::disk($disk)->download($attachment->path);
    }
}
