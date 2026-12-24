<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** The customer's own spot on the map. Asked once after login, never needed, and easy to remove. */
class LocationController extends Controller
{
    public function show(Request $request)
    {
        return view('account.location', ['next' => session('after_location', route('account'))]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'location_accuracy' => ['nullable', 'integer', 'between:0,1000000'],
        ], ['lat.required' => __('Please choose your location first, or skip this step.')]);
        $request->user()->forceFill($data + ['location_accuracy' => null])->save();

        return $this->onward('Your location is saved');
    }

    public function skip()
    {
        return $this->onward(null)->withCookie(cookie('location_asked', '1', 60 * 24 * 30));
    }

    public function destroy(Request $request)
    {
        $request->user()->forceFill(['lat' => null, 'lng' => null, 'location_accuracy' => null])->save();

        return back()->with('ok', __('Your location is removed'))->withCookie(cookie('location_asked', '1', 60 * 24 * 30));
    }

    private function onward(?string $message)
    {
        $to = redirect()->to(session()->pull('after_location', route('account')));

        return $message ? $to->with('ok', $message) : $to;
    }
}
