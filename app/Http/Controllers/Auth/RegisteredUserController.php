<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Validation\Rules\Password;
use LogicException;
use Illuminate\Validation\ValidationException;
use App\Enums\AdAreaEnum;
use App\Enums\RolesEnum;
use App\Http\Controllers\Controller;
use App\Models\Ad;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): Response
    {
        $loginAd = Ad::valid()
            ->select(['id'])
            ->where('company_id', 4)
            ->where('area', AdAreaEnum::LOGIN)
            ->orderBy('sort')
            ->first();

        if (! $loginAd instanceof Ad) {
            $adImgUrl = '/img/bg_birthday.webp';
        } else {
            $adImgUrl = $loginAd->imgUrl ?? '/img/bg_birthday.webp';
        }

        return Inertia::render('Auth/Register', ['adImgUrl' => $adImgUrl        ]);
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = User::create([
            'ulid'       => (string)Str::ulid(),
            'name'       => $request->name,
            'email'      => $request->email,
            'password'   => Hash::make($request->password),
            'company_id' => 4,
            'created_by' => 0,
            'updated_by' => 0,
        ]);

        $creatorId = (int) $user->id;
        if ($creatorId <= 0) {
            throw new LogicException('Invalid user id for created_by assignment.');
        }

        $user->created_by = $creatorId;
        $user->updated_by = $creatorId;
        $user->save();
        $user->assignRole(RolesEnum::MEMBER);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('verification.notice'));
    }
}
