# Google captcha for Laravel
> Support multiple captcha on page

![Google captcha for Laravel](http://i.imgur.com/aHBOqAS.gif)

> Inspired by [anhskohbo/no-captcha](https://github.com/anhskohbo/no-captcha) and base on [google captcha sdk](https://github.com/google/recaptcha).

## Features

- [x] Support Laravel 5/6/7/8/9/10/11/12/13

- [x] Support google/recaptcha 1.x and 2.x

- [x] Multiple captcha on page

- [x] Reset captcha

- [x] Auto discover service provider

- [x] Custom request method

- [x] Server side checks (hostname, action, score, challenge timeout)

- [x] Full response with score, action and error codes

- [x] Custom site verify url and request timeout

- [x] Using difference key

- [x] Dynamic options on runtime

## Installation

Add the following line to the `require` section of `composer.json`:

```json
{
    "require": {
        "buzz/laravel-google-captcha": "2.*"
    }
}
```

OR

Require this package with composer:
```
composer require buzz/laravel-google-captcha
```

Update your packages with ```composer update``` or install with ```composer install```.

> `google/recaptcha` 2.x requires PHP >= 8.4 and is installed automatically on those versions,
> older PHP versions keep using `google/recaptcha` 1.x. The package supports both.

## Setup

> Has support auto discover for Laravel >=5.5

Add ServiceProvider to the `providers` array in `config/app.php`.

```
'Buzz\LaravelGoogleCaptcha\CaptchaServiceProvider',
```

## Publish Config

```
php artisan vendor:publish --provider="Buzz\LaravelGoogleCaptcha\CaptchaServiceProvider"
```

### Custom ReCaptcha request (minimum version 2.1.7)

Edit ``request_method`` in the ``config/captcha.php`` config

file ``config/captcha.php``

```php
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
    'options' => [
        'multiple' => false,
        'lang' => app()->getLocale(),
    ],
    'attributes' => [
        'theme' => 'light'
    ],
];
```

file ``app/helpers.php``

```php
<?php

function customRequestCaptcha(){
    return new \ReCaptcha\RequestMethod\Post();
}
```

or file ``app/CustomRequestCaptcha.php``

```php
<?php

namespace App;

class CustomRequestCaptcha
{
    public function custom()
    {
        return new \ReCaptcha\RequestMethod\Post();
    }
}
```

> **google/recaptcha 2.x (installed on PHP >= 8.4) changed the request method API.** The `Curl` and
> `Socket` wrapper classes were removed, so use `new \ReCaptcha\RequestMethod\CurlPost($siteVerifyUrl)`
> instead of `new \ReCaptcha\RequestMethod\CurlPost(new \ReCaptcha\RequestMethod\Curl(...))`, and a
> custom request method must declare `public function submit(\ReCaptcha\RequestParameters $params): string;`.
> `\ReCaptcha\RequestMethod\Post` works with both 1.x and 2.x.

## Configuration

Add `CAPTCHA_SECRET` and `CAPTCHA_SITEKEY` to **.env** file:

```
CAPTCHA_SECRET=[secret-key]
CAPTCHA_SITEKEY=[site-key]
```

All of the following are optional, an empty value skips the check:

```
CAPTCHA_EXPECTED_HOSTNAME=[your-domain.com]
CAPTCHA_EXPECTED_APK_PACKAGE_NAME=[apk-package-name]
CAPTCHA_EXPECTED_ACTION=[action]
CAPTCHA_SCORE_THRESHOLD=0.5
CAPTCHA_CHALLENGE_TIMEOUT=120
CAPTCHA_SITE_VERIFY_URL=https://www.recaptcha.net/recaptcha/api/siteverify
CAPTCHA_REQUEST_TIMEOUT=10
```

> `expected_hostname`, `expected_apk_package_name`, `expected_action`, `score_threshold` and
> `challenge_timeout` are checked on the server, they can also be passed on runtime (see below).
> They need `google/recaptcha` 1.2 or later, `expected_action` and `score_threshold` only make
> sense for reCAPTCHA v3.
> `site_verify_url` is useful on networks where `www.google.com` is not reachable, and
> `request_timeout` needs `google/recaptcha` 2.1 or later. Both are ignored when a custom
> `request_method` is configured.

## Usage

### View example
> Get examples in [examples repo](https://github.com/thinhbuzz/laravel-google-captcha-examples)


### Display reCAPTCHA

```php
{!! app('captcha')->display($attributes) !!}
```

OR use Facade: add `'Captcha' => '\Buzz\LaravelGoogleCaptcha\CaptchaFacade',` to the `aliases` array in `config/app.php` and in template use:

```php
{!! Captcha::display($attributes) !!}
```
OR use Form

```php
{!! Form::captcha($attributes) !!}
```
With custom language support:
```php
{!! app('captcha')->display($attributes = [], $options = ['lang'=> 'vi']) !!}
```

With

```php
// element attributes
$attributes = [
    'data-theme' => 'dark',
    'data-type' => 'audio',
];
```
```php
// package options
$options = [
    'data-theme' => 'dark',
    'data-type'	=> 'audio',
];
```

More information on [google recaptcha document](https://developers.google.com/recaptcha/docs/display)
> Please help me write readme for this content

### Validation

Add `'g-recaptcha-response' => 'required|captcha'` to rules array.

```php
use Validator;
use Illuminate\Support\Facades\Input;

$validate = Validator::make(Input::all(), [
    'g-recaptcha-response' => 'required|captcha'
]);
```

### Server side checks

The optional checks from the config file can be overridden on runtime, per call:

```php
app('captcha')->verify($token, $request->getClientIp(), [
    'expected_hostname' => 'example.com',
    'expected_action' => 'newsletter',
    'score_threshold' => 0.7,
]);
```

or from the validation rule, using the `key:value` syntax:

```php
$validate = Validator::make(Input::all(), [
    'g-recaptcha-response' => 'required|captcha:expected_action:newsletter,score_threshold:0.7',
]);
```

### Full response

`verify()` returns a boolean, use `verifyResponse()` when you need the score, the action or the
error codes:

```php
$response = app('captcha')->verifyResponse($token, $request->getClientIp());

$response->isSuccess();     // bool
$response->getHostname();   // string
$response->getScore();      // float|null, reCAPTCHA v3
$response->getAction();     // string, reCAPTCHA v3
$response->getErrorCodes(); // array
$response->hasErrorCode('score-threshold-not-met'); // google/recaptcha 2.2 or later
```

### Testing

When using the Laravel Testing functionality, you will need to mock out the response for the captcha form element.
For any form tests involving the captcha, you can then mock the facade behaviour:

```php
// Prevent validation error on captcha
        CaptchaFacade::shouldReceive('verify')
            ->andReturn(true);
            
// Provide hidden input for your 'required' validation
        CaptchaFacade::shouldReceive('display')
            ->andReturn('<input type="hidden" name="g-recaptcha-response" value="1" />');
            
// Add these when testing multiple captchas on a single page
        CaptchaFacade::shouldReceive('displayJs');
        CaptchaFacade::shouldReceive('displayMultiple');
        CaptchaFacade::shouldReceive('multiple');
```

## Contribute

https://github.com/thinhbuzz/laravel-google-captcha/pulls
