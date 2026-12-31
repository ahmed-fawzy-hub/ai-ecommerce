<?php
namespace App\Services\Frontend;

use App\Mail\UserRegisterMail;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class RegisterService
{
    public function register(array $data)
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => Hash::make($data['password']),
            'status' => 1,
        ]);
        try{
            Mail::to($user->email)->send(new UserRegisterMail($user));
        }
        catch(Exception $e){
            Log::error($e->getMessage());
        }
        return $user;
    }
}