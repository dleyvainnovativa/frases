<?php

use Laravel\Fortify\Features;

return [
    'guard' => 'web',
    'passwords' => 'users',
    'username' => 'email',
    'email' => 'email',
    'lowercase_usernames' => true,
    'home' => '/documentos',
    'prefix' => '',
    'domain' => null,
    'middleware' => ['web'],
    'limiters' => ['login' => 'login'],
    'views' => true,

    // Public URLs are in Spanish. Route names stay in English.
    'paths' => [
        'login' => '/iniciar-sesion',
        'logout' => '/cerrar-sesion',
        'password' => [
            'request' => '/recuperar-contrasena',
            'email' => '/recuperar-contrasena',
            'reset' => '/restablecer-contrasena/{token}',
            'update' => '/restablecer-contrasena',
            'confirm' => '/confirmar-contrasena',
            'confirmation' => '/confirmar-contrasena/estado',
        ],
        'user-profile-information' => ['update' => '/cuenta/datos'],
        'user-password' => ['update' => '/cuenta/contrasena'],
    ],

    // Registration stays off: accounts are created only by accepting an invitation.
    'features' => [
        Features::resetPasswords(),
        Features::updateProfileInformation(),
        Features::updatePasswords(),
    ],
];
