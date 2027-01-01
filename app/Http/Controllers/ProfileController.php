<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function edit() { return view('profile'); }
    public function update(Request $request)
    {
        $data=$request->validate(['name'=>['required','string','max:120'],'email'=>['required','email','max:190','unique:users,email,'.auth()->id()],'current_password'=>['nullable','current_password'],'password'=>['nullable','string','min:10','confirmed']]);
        $user=auth()->user(); $user->name=$data['name']; $user->email=$data['email']; if (!empty($data['password'])) $user->password=Hash::make($data['password']); $user->save();
        return back()->with('success','Profil diperbarui.');
    }
}
