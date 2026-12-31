<?php

namespace App\Services\Frontend;

use Exception;
use Illuminate\Support\Facades\Auth;

class LoginService
{
    /**
     * Create a new class instance.
     */
    protected $cartService;
    public function __construct(CartService $cartService)
    {
        $this->cartService = $cartService;
    }
    public function login(array $data)
    {
        $login = Auth::attempt([
            'email' => $data['email'],
            'password' => $data['password'],
            'status' => 1,
            
        ]);
        
        if(!$login){
            throw new Exception("Invalid credentials");
        } 
        request()->session()->regenerate();
        $this->cartService->moveSessionCartToDatabase();
        return true;
    }
    public function logout()
    {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return true;
    }
    
}