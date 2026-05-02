<?php

    namespace App\Http\Middleware\Authority;

    use Closure;
    use Illuminate\Support\Facades\Auth;
    class User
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

                    return $next($request);
            }
            
            return redirect(route('auth.login.index'));
        }
    }
