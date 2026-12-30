<?php

namespace Tests\Unit;

use App\Http\Middleware\PermissionActionsMiddleware;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Mockery;
use Tests\TestCase;

class PermissionActionsMiddlewareTest extends TestCase
{
    public function test_unmapped_action_is_denied(): void
    {
        $request = $this->requestForAction('unknownAction');

        $response = (new PermissionActionsMiddleware())->handle(
            $request,
            fn () => response()->json(['accepted' => true]),
            'lead'
        );

        $this->assertSame(403, $response->getStatusCode());
    }

    public function test_bulk_destroy_requires_bulk_delete_permission(): void
    {
        $request = $this->requestForAction('bulkDestroy');
        $user = Mockery::mock(User::class);
        $user->shouldReceive('can')->once()->with('lead-bulk-delete')->andReturn(false);
        $request->setUserResolver(fn () => $user);

        $response = (new PermissionActionsMiddleware())->handle(
            $request,
            fn () => response()->json(['accepted' => true]),
            'lead'
        );

        $this->assertSame(403, $response->getStatusCode());
    }

    private function requestForAction(string $action): Request
    {
        $request = Request::create('/leads', 'POST');
        $route = new Route(['POST'], '/leads', ['uses' => "Controller@{$action}"]);
        $request->setRouteResolver(fn () => $route);
        $request->setUserResolver(fn () => Mockery::mock(User::class));

        return $request;
    }
}
