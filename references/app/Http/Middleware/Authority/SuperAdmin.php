<?php

namespace App\Http\Middleware\Authority;

use Closure;
use Illuminate\Support\Facades\Auth;

class SuperAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {   
        Auth::viaRemember();
        if(auth::check()){
            if(!auth::user()->actived)
                return redirect(route('auth.register.unactive'));
                
            if(Auth::user()->unlockOneOfLocks(array('702','703'))){
                return $next($request);
            }
            return redirect(route('front.home'));
        }
        return redirect(route('auth.login.index'));
    }
}
