<?php

return function ($route) {
    $route->get('@lang?', 'PageController', 'home')->name('home');
    $route->get('@lang?/about', 'PageController', 'about')->name('about');

    $route->get('@lang?/posts', 'PostController', 'posts')->name('posts');
    $route->get('@lang?/post/[uuid=:any]', 'PostController', 'post');

    $route->group('guest', function ($route) {
        $route->add('@lang?/signin', 'GET|POST', 'AuthController', 'signin')->name('signin');
        $route->add('@lang?/signup', 'GET|POST', 'AuthController', 'signup')->middlewares(['Signup'])->name('signup');
        $route->get('@lang?/activate/[token=:any]', 'AuthController', 'activate')->middlewares(['Activate']);
        $route->add('@lang?/forget', 'GET|POST', 'AuthController', 'forget')->middlewares(['Forget']);
        $route->add('@lang?/reset/[token=:any]', 'GET|POST', 'AuthController', 'reset')->middlewares(['Reset']);
        $route->get('@lang?/resend/[code=:any]', 'AuthController', 'resend')->middlewares(['Resend']);
        $route->add('@lang?/verify/[code=:any]?', 'GET|POST', 'AuthController', 'verify')->middlewares(['Verify']);
    })->middlewares(['Guest']);

    $route->group('auth', function ($route) {
        $route->get('@lang?/my-posts', 'PostManagementController', 'myPosts')->middlewares(['Editor']);
        $route->get('@lang?/my-posts/create', 'PostManagementController', 'createFrom')->middlewares(['Editor']);
        $route->post('@lang?/my-posts/create', 'PostManagementController', 'create')->middlewares(['Editor']);
        $route->get('@lang?/my-posts/amend/[uuid=:any]', 'PostManagementController', 'amendForm')->middlewares(['Editor', 'PostOwner']);
        $route->post('@lang?/my-posts/amend/[uuid=:any]', 'PostManagementController', 'amend')->middlewares(['Editor', 'PostOwner']);
        $route->post('@lang?/my-posts/delete/[uuid=:any]', 'PostManagementController', 'delete')->middlewares(['Editor', 'PostOwner']);
        $route->post('@lang?/my-posts/delete-image/[uuid=:any]', 'PostManagementController', 'deleteImage')->middlewares(['Editor', 'PostOwner']);

        $route->post('@lang?/comments/create/[uuid=:any]', 'CommentController', 'create')->middlewares(['Comment']);
        $route->post('@lang?/comments/delete/[uuid=:any]', 'CommentController', 'delete')->middlewares(['CommentOwner']);

        $route->get('@lang?/account-settings', 'AccountController', 'form');
        $route->post('@lang?/account-settings/update', 'AccountController', 'update')->middlewares(['Update']);
        $route->post('@lang?/account-settings/update-password', 'AccountController', 'updatePassword')->middlewares(['Password']);
        $route->post('@lang?/signout', 'AuthController', 'signout');
    })->middlewares(['Auth']);
};
