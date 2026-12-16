<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'youcanpay' => [
        'public_key'  => env('YOUCANPAY_PUBLIC_KEY'),
        'private_key' => env('YOUCANPAY_PRIVATE_KEY'),
        'sandbox'     => env('YOUCANPAY_SANDBOX', true),
    ],

    'paiement' => [
        'passerelle' => env('PAIEMENT_PASSERELLE', 'simule'),

        
        'caution_simulee' => [
            'validite_jours'    => 30,     // durée du blocage simulé 
            'capture_partielle' => true,   // false = simule une passerelle qui capture tout ou rien
            'montants_refuses'  => [],    
        ],
    ],

];