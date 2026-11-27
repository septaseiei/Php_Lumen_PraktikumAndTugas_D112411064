<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Boot the authentication services for the application.
     *
     * @return void
     */
    public function boot()
    {
        Gate::define('read-post', function ($user) {
            return $user->role == 'editor' || $user->role == 'admin';
        });

        Gate::define('create-post', function ($user) {
            return $user->role == 'editor' || $user->role == 'admin';
        });

        Gate::define('view-post', function ($user, $post) {
            if ($user->role == 'admin') {
                return true;
            } else if ($user->role == 'editor') {
                return $post->user_id == $user->id;
            } else {
                return false;
            }
        });

        Gate::define('update-post', function ($user, $post) {
            if ($user->role == 'admin') {
                return true;
            } else if ($user->role == 'editor') {
                return $post->user_id == $user->id;
            } else {
                return false;
            }
        });

        Gate::define('delete-post', function ($user, $post) {
            if ($user->role == 'admin') {
                return true;
            } else if ($user->role == 'editor') {
                return $post->user_id == $user->id;
            } else {
                return false;
            }
        });

        // Authentication
        $this->app->make('auth')->viaRequest('api', function ($request) {
            if ($request->input('api_token')) {
                return User::where('api_token', $request->input('api_token'))->first();
            }
            return null;
        });
    }
}
