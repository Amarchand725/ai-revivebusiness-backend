<?php

namespace App\Http\Controllers\Api\Customer;

use Illuminate\Http\Request;
use App\Helpers\FileUploader;
use App\Http\Controllers\Controller;
use App\Http\Resources\CustomerAuthResource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use App\Http\Requests\Auth\CustomerAuthLoginRequest;
use App\Repositories\Contracts\CustomerRepositoryContract;
use Throwable;

class CustomerAuthController extends Controller
{
    public function __construct(
        private readonly CustomerRepositoryContract $repo
    ) {}

    public function login(CustomerAuthLoginRequest $request)
    {
        $credentials = $request->validated();

        if (!Auth::guard('customer')->attempt($this->credentials($credentials))) {
            return errorResponse(trans('auth.failed'));
        }

        $customer = Auth::guard('customer')->user();

        if ($customer->status->name !== 'active') {
            Auth::guard('customer')->logout();

            return errorResponse('You are not allowed to login. Contact support.');
        }

        // First load permissions and roles with their permissions
        $customer->load(['roles.permissions', 'permissions']);

        $permissions = Cache::remember("user_permissions_{$customer->id}", 60, function () use ($customer) {
                $directPermissions = $customer->permissions;
                $rolePermissions = $customer->roles->flatMap->permissions;
                return $directPermissions->concat($rolePermissions)->unique('id')->values();
            });

        $token = $customer->createToken('customer-token')->plainTextToken;

        $response['access_token'] = $token;

        $response['user'] = (new CustomerAuthResource($customer))
            ->additional([
                'permissions' => $permissions
            ]);

        return successResponse($response, trans('auth.loggedin'));
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return successResponse([], trans('auth.logout'));
    }

    public function profile(Request $request)
    {
        $customer = $request->user();
        $customer->load(['roles.permissions', 'permissions', 'avatar', 'status', 'lead']);

        $response = $this->repo->showModel($customer);
        if ($customer->is_first_login) {
            $customer->update([
                'is_first_login' => false,
            ]);
        }

        return successResponse($response, trans('auth.profile_fetch'));
    }

    public function updateProfile(Request $request)
    {
        $customer = $request->user();

        $payload = $request->all();

        $customer->fill($payload);
        $customer->save();

        //uploading avatar image
        if (isset($payload['avatar_id']) && $payload['avatar_id'] instanceof \Illuminate\Http\UploadedFile) {
            $customer->avatar_id = FileUploader::uploadFile($payload['avatar_id'], $customer, 'avatars', size: 64)?->id;
            $customer->save();
        }

        return successResponse($customer, trans('auth.profile_updated'));
    }

    protected function credentials(array $payload)
    {
        $username = $payload['username'] ?? '';
        $password = $payload['password'] ?? '';

        // Check if the input is an email or a username
        if (filter_var($username, FILTER_VALIDATE_EMAIL)) {
            return ['email' => $username, 'password' => $password];
        } else {
            return ['username' => $username, 'password' => $password];
        }
    }

    public function forgotPassword(Request $request)
    {
        $payload = $request->validate([
            'type' => 'required|in:email,phone',
            'value' => 'required|string'
        ]);

        $this->repo->forgotPassword($payload);

        $message = "Check your " . ucfirst($payload['type']) . ". We sent a message if it was found.";
        return successResponse([], $message, 200);
    }

    public function resetPassword(Request $request)
    {
        $payload = $request->validate([
            'type' => 'required|in:email,phone',
            'value' => 'required|string',
            'password' => 'required|string|min:6|confirmed',
            'otp' => 'required|string'
        ]);
        try {
            $this->repo->resetPassword($payload);
        } catch (Throwable $e) {
            return errorResponse($e->getMessage(), 500);
        }
        return successResponse([], trans('auth.password_reset'), 200);
    }
}
