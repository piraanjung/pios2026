<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
    
        return view('auth.login');
    }

   
    public function store(LoginRequest $request)
    {
        $login_staff = $request->input('login_staff');
        $request->authenticate();
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $ismobile = preg_match(
            "/(android|avantgo|blackberry|bolt|boost|cello|hiptop|irengin|mobi|mini|mo(bil|si)|ntellect|palm|pda|phone|plucker|pocket|psp|series(4|6)0|symbian|treo|up\.(browser|link)|wap|windows ce|xda|xiino)/i",
            $userAgent
        );
        $request->session()->regenerate();
        $user = Auth::user() ?: User::on('envsogo_main')->find(Auth::id());
        if ($user) {
            $deviceToken = $request->session()->get('device_session_token') ?: ($user->remember_token ?: base64_encode(\Illuminate\Support\Str::random(40)));
            User::on('envsogo_main')->where('id', $user->id)->update([
                'remember_token' => $deviceToken,
                'updated_at' => now(),
            ]);
            $user->remember_token = $deviceToken;
            $request->session()->put('device_session_token', $deviceToken);
        }
        $request->session()->put('logged_in_date', now()->toDateString());
        $request->session()->put('last_activity_at', time());
        if ($ismobile || $login_staff == 1) {
            if(isset($request->kp_mobile_login)){
                //ตู้รับซื้อขวด
                redirect()->intended(route('kp_mobile.create', absolute: false));
            }else if($user->hasRole('Staff') || $user->hasRole('Admin') || $login_staff == 1){
                return redirect()->intended(route('staff_accessmenu', absolute: false));
            }else if($user->hasRole('Super Admin')){
                return redirect()->intended(route('admin.org_selector', absolute: false));
            }
        }

        if($user->hasRole('Super Admin')){
            return redirect()->intended(route('admin.org_selector', absolute: false));
        }

        return redirect()->intended(route('accessmenu', absolute: false));

    }


    /**
     * Destroy an authenticated session.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Request $request)
    {
        $userId = Auth::id();
        $sessionDeviceToken = $request->hasSession() ? $request->session()->get('device_session_token') : null;

        if ($userId) {
            $query = User::on('envsogo_main')->where('id', $userId);
            if ($sessionDeviceToken) {
                $query->where('remember_token', $sessionDeviceToken);
            }
            $query->update(['remember_token' => null]);
        }

        Auth::guard('web')->logoutCurrentDevice();

        if ($request->hasSession()) {
            $request->session()->flush();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        \Illuminate\Support\Facades\Cookie::queue(
            \Illuminate\Support\Facades\Cookie::forget(config('session.cookie'))
        );
        \Illuminate\Support\Facades\Cookie::queue(
            \Illuminate\Support\Facades\Cookie::forget(Auth::guard('web')->getRecallerName())
        );

        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $ismobile = preg_match(
            "/(android|avantgo|blackberry|bolt|boost|cello|hiptop|irengin|mobi|mini|mo(bil|si)|ntellect|palm|pda|phone|plucker|pocket|psp|series(4|6)0|symbian|treo|up\.(browser|link)|wap|windows ce|xda|xiino)/i",
            $userAgent
        );

        if ($ismobile) {
            return redirect()->route('login_staff');
        }

        return redirect('/');
    }

}
