<?php

namespace Tests\Feature;

use App\Http\Middleware\Cors;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class CorsTest extends TestCase
{
    public function test_options_request_returns_200(): void
    {
        $response = $this->options('/api/login', [
            'Origin' => 'http://192.168.10.21:3000',
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'Content-Type, Authorization',
        ]);

        $response->assertStatus(200);
    }

    public function test_options_request_has_cors_headers(): void
    {
        $middleware = new Cors();
        $request = Request::create('/api/login', 'OPTIONS');
        $request->headers->set('Origin', 'http://192.168.10.21:3000');

        $response = $middleware->handle($request, function ($req) {
            return response('');
        });

        $this->assertEquals('*', $response->headers->get('Access-Control-Allow-Origin'));
        $this->assertEquals('GET, POST, PUT, PATCH, DELETE, OPTIONS', $response->headers->get('Access-Control-Allow-Methods'));
        $this->assertEquals('Content-Type, Authorization, Accept, X-Requested-With', $response->headers->get('Access-Control-Allow-Headers'));
    }

    public function test_api_request_has_cors_headers(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'test@example.com',
            'password' => 'password',
        ], [
            'Origin' => 'http://192.168.10.21:3000',
        ]);

        $response->assertHeader('Access-Control-Allow-Origin', '*');
        $response->assertHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
        $response->assertHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization, Accept, X-Requested-With');
    }

    public function test_get_request_has_cors_headers(): void
    {
        $response = $this->getJson('/api/health', [
            'Origin' => 'http://192.168.10.21:3000',
        ]);

        $response->assertHeader('Access-Control-Allow-Origin', '*');
    }

    public function test_preflight_allows_content_type_header(): void
    {
        $middleware = new Cors();
        $request = Request::create('/api/login', 'OPTIONS');
        $request->headers->set('Origin', 'http://192.168.10.21:3000');
        $request->headers->set('Access-Control-Request-Method', 'POST');
        $request->headers->set('Access-Control-Request-Headers', 'Content-Type');

        $response = $middleware->handle($request, function ($req) {
            return response('');
        });

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('*', $response->headers->get('Access-Control-Allow-Origin'));
        $this->assertEquals('Content-Type, Authorization, Accept, X-Requested-With', $response->headers->get('Access-Control-Allow-Headers'));
    }

    public function test_preflight_allows_authorization_header(): void
    {
        $middleware = new Cors();
        $request = Request::create('/api/me', 'OPTIONS');
        $request->headers->set('Origin', 'http://192.168.10.21:3000');
        $request->headers->set('Access-Control-Request-Method', 'GET');
        $request->headers->set('Access-Control-Request-Headers', 'Authorization');

        $response = $middleware->handle($request, function ($req) {
            return response('');
        });

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('*', $response->headers->get('Access-Control-Allow-Origin'));
        $this->assertEquals('Content-Type, Authorization, Accept, X-Requested-With', $response->headers->get('Access-Control-Allow-Headers'));
    }
}
