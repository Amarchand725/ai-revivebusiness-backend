<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\Enum\GenderEnum;
use App\Enum\UserGuardEnum;
use Illuminate\Http\Request;
use App\Helpers\FileUploader;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Controller;
use App\Http\Resources\AuthResource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use App\Http\Requests\Auth\AuthLoginRequest;
use App\Repositories\Contracts\Auth\UserRepositoryContract;
use Throwable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function __construct(
        private readonly UserRepositoryContract $repo
    ) {}

    public function login(AuthLoginRequest $request)
    {
        $payload = $request->validated();

        $credentials = $this->credentials($payload);

        if (Auth::guard(UserGuardEnum::USER->value)->attempt($credentials)) {
            $user = Auth::guard(UserGuardEnum::USER->value)->user();

            // ✅ Check user status
            if ($user->status->name != 'active') {
                Auth::guard(UserGuardEnum::USER->value)->logout();

                return errorResponse('You are not allowed to login. Contact with admin.');
            }

            // First load permissions and roles with their permissions
            $user->load(['roles.permissions', 'permissions']);

            // Load all permissions (direct and via roles)

            $permissions = Cache::remember("user_permissions_{$user->id}", 60, function () use ($user) {
                $directPermissions = $user->permissions;
                $rolePermissions = $user->roles->flatMap->permissions;
                return $directPermissions->concat($rolePermissions)->unique('id')->values();
            });

            $token = $user->createToken('user-token')->plainTextToken;
            $response['access_token'] = $token;
            // $response['user'] = new AuthResource($user,  $permissions);
            $response['user'] = (new AuthResource($user))
                ->additional([
                    'permissions' => $permissions
                ]);
            return successResponse($response, trans('auth.loggedin'));
        } else {
            return errorResponse(trans('auth.failed'));
        }
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return successResponse([], trans('auth.logout'));
    }

    public function profile(Request $request)
    {
        $user = $request->user();

        // Load everything once
        $user->load(['assignedNumbers', 'roles.permissions', 'permissions', 'avatar', 'status']);

        $permissions = Cache::remember(
            "user_permissions_{$user->id}",
            60,
            function () use ($user) {

                return $user->permissions
                    ->concat($user->roles->flatMap->permissions)
                    ->unique('id')
                    ->values();
            }
        );

        $response = $this->repo->showModel(
            $user,
            [], // already loaded above
            true,
            [
                'permissions' => $permissions
            ]
        );

        return successResponse($response, trans('auth.profile_fetch'));
    }

    public function updateProfile(Request $request)
    {
        $payload = $request->validate([
            'name' => ['required', 'string'],
            'phone' => [
                'required',
                'string',
                Rule::unique('users', 'phone')->ignore($request->user()->id),
            ],
            'gender' => [
                'required',
                Rule::in(array_column(GenderEnum::cases(), 'value')),
            ],
            'dob' => ['required', 'date', 'before:today'],
            'avatar_id' => ['nullable', 'image'],
        ]);

        $user = $request->user();
        $user->toFill($payload, ['avatar_id']);
        $user->save();

        //uploading avatar image
        if (isset($payload['avatar_id']) && $payload['avatar_id'] instanceof \Illuminate\Http\UploadedFile) {
            $user->avatar_id = FileUploader::uploadFile($payload['avatar_id'], $user, 'avatars', size: 64)?->id;
            $user->save();
        }

        return successResponse($user, trans('auth.profile_updated'));
    }

    public function changePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
        ]);

        $user = $request->user();

        // check current password
        if (!Hash::check($validated['current_password'], $user->password)) {
            return errorResponse('Current password is incorrect', 422);
        }

        // update password
        $user->password = Hash::make($validated['password']);
        $user->save();

        return successResponse(null, trans('auth.password_updated'));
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

    public function meetings(Request $request){
        $user = $request->user();

        // Pass permissions to the repository's showModel method
        $response = $this->repo->getMeetings($user, ['lead', 'status'], true, []);
        return successResponse($response, trans('auth.meetings'));
    }
}
