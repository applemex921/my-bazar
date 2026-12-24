<?php

namespace App\Providers;

use App\Mail\Transports\BrevoTransport;
use App\Mail\Transports\GoogleScriptTransport;
use App\Mail\Transports\ServerMailTransport;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\User;
use App\Services\IndexNow;
use App\Services\Insights;
use App\Support\Permissions;
use App\Support\WordLoader;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\View;
use Illuminate\Contracts\Translation\Loader;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->extend('translation.loader', fn (Loader $files) => new WordLoader($files));
        $this->app->scoped(\App\Services\Cart::class);
        $this->app->scoped(\App\Services\ShopMailer::class);
        $this->app->scoped(IndexNow::class);
        $this->app->scoped(\App\Services\SmsSender::class);
    }

    public function boot(): void
    {
        foreach ([...Permissions::keys(), ...Permissions::OWNER_ONLY] as $permission) {
            Gate::define($permission, fn (User $user) => $user->allows($permission));
        }
        foreach ([Product::class, Category::class, Brand::class, Page::class, Post::class] as $class) {
            $class::saved(fn (Model $model) => app(IndexNow::class)->changed($model));
        }
        Mail::extend('shop-server', fn () => new ServerMailTransport);
        Mail::extend('shop-google', fn () => new GoogleScriptTransport(setting('mail_google_url'), Crypt::decryptString(setting('mail_google_secret'))));
        Mail::extend('shop-brevo', fn () => new BrevoTransport(Crypt::decryptString(setting('mail_brevo_key'))));
        View::composer('layouts.account', fn ($view) => $view->with('unread', auth()->user()->tickets()->where('is_unread', true)->count()));
        View::composer('layouts.admin', fn ($view) => $view->with('waiting', app(Insights::class)->waiting()));
    }
}
