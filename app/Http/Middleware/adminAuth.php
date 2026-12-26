<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class adminAuth
{
    /**
     * Lets only the admin account through. Hiding the menu item is not enough:
     * anyone can type the address of an admin page.
     */
    public function handle(Request $request, Closure $next)
    {
        $admin = config('app.admin_email');

        if (! $admin || session('email') !== $admin) {
            abort(403);
        }

        return $next($request);
    }
}
