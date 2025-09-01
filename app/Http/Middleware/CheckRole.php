<?php
// app/Http/Middleware/CheckRole.php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckRole
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $role)
    {
        // Cek apakah user sudah login
        if (!Auth::check()) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu.');
        }

        $user = Auth::user();
        
        // Cek apakah user memiliki role yang sesuai
        if ($user->role !== $role) {
            // Redirect ke dashboard sesuai role user yang sebenarnya
            switch ($user->role) {
                case 'admin':
                    return redirect()->route('admin.dashboard')
                        ->with('warning', 'Anda tidak memiliki akses ke halaman tersebut.');
                case 'mudir':
                    return redirect()->route('mudir.dashboard')
                        ->with('warning', 'Anda tidak memiliki akses ke halaman tersebut.');
                case 'orangtua':
                    return redirect()->route('orangtua.dashboard')
                        ->with('warning', 'Anda tidak memiliki akses ke halaman tersebut.');
                default:
                    return redirect()->route('login')
                        ->with('error', 'Role tidak valid.');
            }
        }

        return $next($request);
    }
}