<?php

namespace App\Http\Controllers;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    public function requestForm() { return view('auth.forgot-password'); }
    public function sendLink(Request $request)
    {
        $request->validate(['email'=>['required','email']]);
        $status=Password::sendResetLink($request->only('email'));
        return back()->with($status===Password::RESET_LINK_SENT?'success':'error',__($status));
    }
    public function resetForm(string $token) { return view('auth.reset-password',['token'=>$token,'email'=>request('email')]); }
    public function reset(Request $request)
    {
        $request->validate(['token'=>['required'],'email'=>['required','email'],'password'=>['required','string','min:10','confirmed']]);
        $status=Password::reset($request->only('email','password','password_confirmation','token'),function($user,$password){$user->forceFill(['password'=>bcrypt($password),'remember_token'=>Str::random(60)])->save();event(new PasswordReset($user));});
        return $status===Password::PASSWORD_RESET?redirect()->route('login')->with('success',__($status)):back()->withErrors(['email'=>__($status)]);
    }
}
