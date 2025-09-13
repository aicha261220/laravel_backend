<?php
// config/services.php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Stripe Configuration
    |--------------------------------------------------------------------------
    */
    'stripe' => [
        'model' => env('STRIPE_MODEL', 'User'),
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
    ],

    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
    ],

    /*
    |--------------------------------------------------------------------------
    | CinetPay Configuration
    |--------------------------------------------------------------------------
    */
    'cinetpay' => [
        'api_key' => env('CINETPAY_API_KEY'),
        'site_id' => env('CINETPAY_SITE_ID'),
        'secret_key' => env('CINETPAY_SECRET_KEY'),
        'env' => env('CINETPAY_ENV', 'test'), // test ou prod
    ],

    /*
    |--------------------------------------------------------------------------
    | OpenAI Configuration
    |--------------------------------------------------------------------------
    */


    /*
    |--------------------------------------------------------------------------
    | SMS Configuration (Orange, Expresso, etc.)
    |--------------------------------------------------------------------------
    */
    'sms' => [
        'provider' => env('SMS_PROVIDER', 'orange'),
        'orange' => [
            'client_id' => env('ORANGE_SMS_CLIENT_ID'),
            'client_secret' => env('ORANGE_SMS_CLIENT_SECRET'),
            'sender_name' => env('ORANGE_SMS_SENDER', 'Medical'),
        ],
        'expresso' => [
            'username' => env('EXPRESSO_SMS_USERNAME'),
            'password' => env('EXPRESSO_SMS_PASSWORD'),
            'sender_name' => env('EXPRESSO_SMS_SENDER', 'Medical'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Application Specific Services
    |--------------------------------------------------------------------------
    */
    'medical_platform' => [
        'name' => env('APP_NAME', 'Plateforme Médicale'),
        'support_email' => env('SUPPORT_EMAIL', 'support@medical-platform.com'),
        'support_phone' => env('SUPPORT_PHONE', '+221 33 XXX XX XX'),

        // Configuration des rendez-vous
        'appointment' => [
            'default_duration' => env('APPOINTMENT_DEFAULT_DURATION', 30), // minutes
            'max_advance_booking' => env('APPOINTMENT_MAX_ADVANCE_BOOKING', 60), // jours
            'min_advance_booking' => env('APPOINTMENT_MIN_ADVANCE_BOOKING', 2), // heures
            'cancellation_deadline' => env('APPOINTMENT_CANCELLATION_DEADLINE', 24), // heures
            'working_hours_start' => env('WORKING_HOURS_START', '07:00'),
            'working_hours_end' => env('WORKING_HOURS_END', '20:00'),
            'working_days' => ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'],
        ],

        // Configuration des paiements
        'payment' => [
            'default_currency' => env('PAYMENT_DEFAULT_CURRENCY', 'XOF'),
            'payment_methods' => ['stripe', 'cinetpay', 'simulateur', 'cabinet'],
            'auto_confirm_payment' => env('AUTO_CONFIRM_PAYMENT', true),
            'payment_timeout' => env('PAYMENT_TIMEOUT', 30), // minutes
        ],

        // Configuration des justificatifs
        'justificatif' => [
            'auto_generate' => env('JUSTIFICATIF_AUTO_GENERATE', true),
            'auto_email' => env('JUSTIFICATIF_AUTO_EMAIL', false),
            'qr_code_size' => env('QR_CODE_SIZE', 200),
            'pdf_format' => env('PDF_FORMAT', 'A4'),
        ],

        // Configuration du chat IA
        'chat_ia' => [
            'enabled' => env('CHAT_IA_ENABLED', true),
            'max_history' => env('CHAT_IA_MAX_HISTORY', 50),
            'cache_duration' => env('CHAT_IA_CACHE_DURATION', 1440), // minutes (24h)
            'rate_limit' => env('CHAT_IA_RATE_LIMIT', 60), // requêtes par heure
        ],

        // URLs et liens externes
        'urls' => [
            'frontend' => env('FRONTEND_URL', 'http://localhost:4200'),
            'terms_of_service' => env('TERMS_URL', 'https://medical-platform.com/terms'),
            'privacy_policy' => env('PRIVACY_URL', 'https://medical-platform.com/privacy'),
        ],

        // Numéros d'urgence Sénégal
        'emergency_numbers' => [
            'samu' => '1515',
            'pompiers' => '18',
            'police' => '17',
            'gendarmerie' => '800 20 20 20',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | File Storage Configuration
    |--------------------------------------------------------------------------
    */
    'storage' => [
        'justificatifs_path' => 'justificatifs',
        'qr_codes_path' => 'qrcodes',
        'photos_path' => 'photos',
        'documents_path' => 'documents',
        'max_file_size' => env('MAX_FILE_SIZE', 10240), // KB
        'allowed_file_types' => ['pdf', 'jpg', 'jpeg', 'png'],
    ],

];
