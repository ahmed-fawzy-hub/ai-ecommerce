<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Services\Frontend\LoginService;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    protected $loginService;
    public function __construct(LoginService $loginService)
    {
        $this->loginService = $loginService;
    }
    public function login()
    {
        return view('frontend.auth.login');
    }
    public function store(LoginRequest $request)
    {
        try {
            $this->loginService->login($request->validated());
            return response()->json([
                'status' => true,
                'message' => 'Login successful',
                'redirect' => session()->pull('url.intended', url('/'))
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'errors' => [
                    'email' => [$e->getMessage()]
                ]
            ], 422);
        }
    }
    public function logout()
    {
        $this->loginService->logout();
        return redirect('/');
    }
}
