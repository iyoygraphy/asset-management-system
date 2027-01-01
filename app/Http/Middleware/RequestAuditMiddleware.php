<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class RequestAuditMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $response=$next($request);
        if($request->isMethod('GET')||!auth()->check()||!file_exists(storage_path('app/installed.lock')))return $response;
        try{
            if(!Schema::hasTable(config('activitylog.table_name','activity_log')))return $response;
            $input=$request->except(['_token','password','password_confirmation','current_password','smtp_password','signature','photo','attachments']);
            activity('http-actions')->causedBy(auth()->user())->withProperties(['ip'=>$request->ip(),'user_agent'=>substr((string)$request->userAgent(),0,240),'method'=>$request->method(),'route'=>$request->route()?->getName(),'input'=>$input])->log(($request->route()?->getName()??$request->path()).' '.$request->method());
        }catch(\Throwable){}
        return $response;
    }
}
