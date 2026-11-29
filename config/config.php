<?php
/*
 * Secret key and Site key get on https://www.google.com/recaptcha
 * */
return [
    'secret' => env('CAPTCHA_SECRET', 'default_secret'),
    'sitekey' => env('CAPTCHA_SITEKEY', 'default_sitekey'),
    /**
     * @var string|null Default ``null``.
     * Custom with function name (example customRequestCaptcha) or class@method (example \App\CustomRequestCaptcha@custom).
     * Function must be return instance, read more in repo ``https://github.com/thinhbuzz/laravel-google-captcha-examples``
     */
    'request_method' => null,
    /*
     * Optional server side checks, a ``null`` value means the check is skipped.
     * They can be overridden on runtime, read more in the readme file.
     */
    'expected_hostname' => env('CAPTCHA_EXPECTED_HOSTNAME'),
    'expected_apk_package_name' => env('CAPTCHA_EXPECTED_APK_PACKAGE_NAME'),
    'expected_action' => env('CAPTCHA_EXPECTED_ACTION'),
    'score_threshold' => env('CAPTCHA_SCORE_THRESHOLD'),
    'challenge_timeout' => env('CAPTCHA_CHALLENGE_TIMEOUT'),
    /*
     * Optional request settings, a ``null`` value keeps the google/recaptcha default.
     * ``site_verify_url`` is useful on networks where www.google.com is not reachable,
     * example ``https://www.recaptcha.net/recaptcha/api/siteverify``.
     * ``request_timeout`` needs google/recaptcha 2.1 or later.
     */
    'site_verify_url' => env('CAPTCHA_SITE_VERIFY_URL'),
    'request_timeout' => env('CAPTCHA_REQUEST_TIMEOUT'),
    'options' => [
        'multiple' => false,
        'lang' => app()->getLocale(),
    ],
    'attributes' => [
        'theme' => 'light'
    ],
];