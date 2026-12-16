<?php

return function ($route) {
    $route->group('public-content', function ($route) {
        $route->get('@lang?/posts', 'PostController', 'posts')->name('posts');
        $route->get('@lang?/post/[uuid=:any]', 'PostController', 'post');
    })->rateLimit(120, 60);

    $route->group('auth-signin-verify', function ($route) {
        $route->post('@lang?/signin', 'AuthController', 'signin');
        $route->get('@lang?/resend/[code=:any]', 'AuthController', 'resend')->middlewares(['Resend']);
        $route->post('@lang?/verify', 'AuthController', 'verify')->middlewares(['Verify']);
        $route->get('@lang?/activate/[token=:any]', 'AuthController', 'activate')->middlewares(['Activate']);
    })->rateLimit(10, 60)->csrf(false);

    $route->group('auth-signup-recovery', function ($route) {
        $route->post('@lang?/signup', 'AuthController', 'signup')->middlewares(['Signup']);
        $route->post('@lang?/forget', 'AuthController', 'forget')->middlewares(['Forget']);
        $route->post('@lang?/reset/[token=:any]', 'AuthController', 'reset')->middlewares(['Reset']);
    })->rateLimit(5, 60)->csrf(false);

    $route->group('auth', function ($route) {
        $route->get('@lang?/my-posts', 'PostManagementController', 'myPosts')->middlewares(['Editor']);
        $route->post('@lang?/my-posts/create', 'PostManagementController', 'create')->middlewares(['Editor']);
        $route->put('@lang?/my-posts/amend/[uuid=:any]', 'PostManagementController', 'amend')->middlewares(['Editor', 'PostOwner']);
        $route->delete('@lang?/my-posts/delete/[uuid=:any]', 'PostManagementController', 'delete')->middlewares(['Editor', 'PostOwner']);
        $route->delete('@lang?/my-posts/delete-image/[uuid=:any]', 'PostManagementController', 'deleteImage')->middlewares(['Editor', 'PostOwner']);

        $route->post('@lang?/comments/create/[uuid=:any]', 'CommentController', 'create')->middlewares(['Comment']);
        $route->delete('@lang?/comments/delete/[uuid=:any]', 'CommentController', 'delete')->middlewares(['CommentOwner']);

        $route->put('@lang?/account-settings/update', 'AccountController', 'update')->middlewares(['Update']);
        $route->put('@lang?/account-settings/update-password', 'AccountController', 'updatePassword')->middlewares(['Password']);
        $route->get('@lang?/signout', 'AuthController', 'signout')->middlewares(['Signout']);
        $route->get('@lang?/me', 'AuthController', 'me');
    })->middlewares(['Auth'])->rateLimit(60, 60)->csrf(false);
};
