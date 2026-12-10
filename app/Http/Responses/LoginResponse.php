<?php

namespace App\Http\Responses;

use App\Models\User;
use App\Support\Toast;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;

class LoginResponse implements LoginResponseContract
{
    /**
     * Create an HTTP response that represents the object.
     *
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return response()->json(['two_factor' => false]);
        }

        $user = $request->user();
        $heading = $user instanceof User
            ? __('Welcome back, :name!', ['name' => $user->name])
            : __('Welcome back!');

        Toast::success(
            text: __('You have logged in successfully.'),
            heading: $heading,
        );

        return redirect()->intended(Fortify::redirects('login'));
    }
}
