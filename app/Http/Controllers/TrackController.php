<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Review;
use App\Models\Product;
use App\Models\Ticket;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TrackController extends Controller
{
    public function show(Request $request)
    {
        $number = strtoupper(trim(ltrim((string) $request->string('number'), '#')));
        $order = $number === '' ? null : Order::with(['items', 'events' => fn ($q) => $q->where('is_public', true)->latest()->latest('id')])->where('number', $number)->first();

        return view('shop.track', compact('number', 'order'));
    }

    /** Adds to the time spent on a page. Sent by the page itself while it is open. */
    public function beat(Request $request, int $visit)
    {
        Visit::whereKey($visit)->where('visitor_id', $request->attributes->get('visitor'))->where('seconds', '<', 3600)->increment('seconds', 15);

        return response()->noContent();
    }

    public function message(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:60'],
            'body' => ['required', 'string', 'max:2000'],
        ], [
            'name.required' => __('আপনার নাম লিখুন'),
            'phone.required' => __('আপনার মোবাইল নম্বর লিখুন'),
            'body.required' => __('আপনার মেসেজ লিখুন'),
        ]);
        DB::transaction(function () use ($data, $request) {
            $ticket = Ticket::create(['type' => 'message', 'user_id' => $request->user()?->id, 'name' => $data['name'], 'phone' => $data['phone'], 'subject' => 'Website message']);
            $ticket->messages()->create(['body' => $data['body']]);
        });

        return response()->json(['message' => __('ধন্যবাদ! আমরা দ্রুত যোগাযোগ করব।')]);
    }

    public function review(Request $request, Product $product)
    {
        $data = $request->validate([
            'name' => [$request->user() ? 'nullable' : 'required', 'string', 'max:100'],
            'body' => ['required', 'string', 'max:2000'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'images' => ['nullable', 'array', 'max:3'],
            'images.*' => ['mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], ['body.required' => __('Please write your review'), 'rating.required' => __('Please select a rating'), 'name.required' => __('Please write your name')]);

        Review::create([
            'product_id' => $product->id,
            'user_id' => $request->user()?->id,
            'name' => $request->user()?->name ?? $data['name'],
            'body' => $data['body'],
            'rating' => $data['rating'],
            'images' => collect($request->file('images', []))->map(fn ($file) => 'uploads/'.$file->store('reviews', 'uploads'))->all(),
        ]);

        return back()->with('ok', __('Thank you! Your review will show after we check it.'));
    }
}
