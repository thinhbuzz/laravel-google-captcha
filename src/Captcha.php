<?php

namespace Buzz\LaravelGoogleCaptcha;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Arr;
use ReCaptcha\ReCaptcha;
use ReCaptcha\RequestMethod\CurlPost;
use ReCaptcha\RequestMethod\Post;
use ReCaptcha\Response;

class Captcha
{
    const CAPTCHA_CLIENT_API = 'https://www.google.com/recaptcha/api.js';

    /**
     * Name of callback function
     *
     * @var string $callbackName
     */
    protected $callbackName = 'buzzNoCaptchaOnLoadCallback';

    /**
     * Name of widget ids
     *
     * @var string $widgetIdName
     */
    protected $widgetIdName = 'buzzNoCaptchaWidgetIds';

    /**
     * Each captcha attributes in multiple mode
     *
     * @var array $multipleCaptchaData
     */
    protected $multipleCaptchaData = [];

    /**
     * @var Repository $config
     */
    protected $config;

    /**
     * @var Repository $app
     */
    protected $app;

    /**
     * @param Application $app
     */
    public function __construct(Application $app)
    {
        $this->app = $app;
        $this->config = $this->app['config'];
    }

    /**
     * Create captcha html element
     *
     * @param array $attributes
     * @param array $options
     *
     * @return string
     */
    public function display($attributes = [], $options = [])
    {
        $isMultiple = (bool)$this->optionOrConfig($options, 'options.multiple');
        if (!array_key_exists('id', $attributes)) {
            $attributes['id'] = $this->randomCaptchaId();
        }
        $html = '';
        if (!$isMultiple && Arr::get($attributes, 'add-js', true)) {
            $html .= '<script src="' . $this->getJsLink($options) . '" async defer></script>';
        }
        unset($attributes['add-js']);
        $attributeOptions = $this->optionOrConfig($options, 'attributes');
        if (!empty($attributeOptions)) {
            $attributes = array_merge($attributeOptions, $attributes);
        }
        if ($isMultiple) {
            array_push( $this->multipleCaptchaData, [$attributes, $options] );
        } else {
            $attributes['data-sitekey'] = $this->optionOrConfig($options, 'sitekey');
        }

        return $html . '<div class="g-recaptcha"' . $this->buildAttributes($attributes) . '></div>';
    }

    /**
     * Random id unique
     *
     * @return string
     */
    protected function randomCaptchaId()
    {
        return 'buzzNoCaptchaId_' . md5(uniqid(rand(), true));
    }

    /**
     * Create javascript api link with language
     *
     * @param array $options
     *
     * @return string
     */
    public function getJsLink($options = [])
    {
        $query = [];
        if ($this->optionOrConfig($options, 'options.multiple')) {
            $query = [
                'onload' => $this->callbackName,
                'render' => 'explicit',
            ];
        }
        $lang = $this->optionOrConfig($options, 'options.lang');
        if ($lang) {
            $query['hl'] = $lang;
        }

        return static::CAPTCHA_CLIENT_API . '?' . http_build_query($query);
    }

    /**
     * Create captcha element with attributes
     *
     * @param array $attributes
     *
     * @return string
     */
    protected function buildAttributes(array $attributes)
    {
        $html = [];
        foreach ($attributes as $key => $value) {
            $html[] = $key . '="' . $value . '"';
        }

        return count($html) ? ' ' . implode(' ', $html) : '';
    }

    /**
     * Display multiple captcha on page
     *
     * @param array $globalOptions
     *
     * @return string
     */
    public function displayMultiple($globalOptions = [])
    {
        if (!$this->optionOrConfig($globalOptions, 'options.multiple')) {
            return '';
        }
        $renderHtml = '';
        foreach ($this->multipleCaptchaData as $multipleCaptchaData) {
            $attributes = $multipleCaptchaData[0];
            $options = array_merge( $globalOptions, $multipleCaptchaData[1] );
            $renderHtml .= "{$this->widgetIdName}[\"{$attributes['id']}\"]={$this->buildCaptchaHtml($attributes, $options)}";
        }

        return "<script type=\"text/javascript\">var {$this->widgetIdName}={};var {$this->callbackName}=function(){{$renderHtml}};</script>";
    }

    /**
     * @param array $options
     * @param array $attributes
     *
     * @return string
     * @internal param null $lang
     */
    public function displayJs($options = [], $attributes = ['async', 'defer'])
    {
        return '<script src="' . htmlspecialchars($this->getJsLink($options)) . '" ' . implode(' ', $attributes) . '></script>';
    }

    /**
     * @param boolean $multiple
     */
    public function multiple($multiple = true)
    {
        $this->config->set('captcha.options.multiple', $multiple);
    }

    /**
     * @param array $options
     */
    public function setOptions($options = [])
    {
        $this->config->set('captcha.options', $options);
    }

    /**
     * Verify captcha
     *
     * @param string $response
     * @param string|null $clientIp
     * @param array $options
     *
     * @return bool
     */
    public function verify($response, $clientIp = null, $options = [])
    {
        return $this->verifyResponse($response, $clientIp, $options)->isSuccess();
    }

    /**
     * Verify captcha and get the full response
     *
     * @param string $response
     * @param string|null $clientIp
     * @param array $options
     *
     * @return Response
     */
    public function verifyResponse($response, $clientIp = null, $options = [])
    {
        /*
         * google/recaptcha 2.x declares `verify(string $response, ?string $remoteIp)`,
         * so request input has to be normalized before it reaches the sdk.
         * Otherwise a crafted `g-recaptcha-response[]=` payload throws a TypeError
         * instead of failing validation.
         */
        $response = is_scalar($response) ? (string) $response : '';
        $clientIp = is_scalar($clientIp) ? (string) $clientIp : null;
        $reCaptCha = new ReCaptcha(
            (string) $this->optionOrConfig($options, 'secret'),
            $this->resolveRequestMethod($options)
        );
        $this->applyVerificationOptions($reCaptCha, $options);

        return $reCaptCha->verify($response, $clientIp);
    }

    /**
     * Resolve the request method from the runtime options or the config
     *
     * @param array $options
     *
     * @return \ReCaptcha\RequestMethod|null
     */
    protected function resolveRequestMethod($options = [])
    {
        $getRequestMethod = $this->optionOrConfig($options, 'request_method');
        if (is_string($getRequestMethod)) {
            return $this->app->call($getRequestMethod);
        }

        return $this->createRequestMethod(
            $this->optionOrConfig($options, 'site_verify_url'),
            $this->optionOrConfig($options, 'request_timeout')
        );
    }

    /**
     * Create a request method for a custom site verify url or timeout
     *
     * @param string|null $siteVerifyUrl
     * @param int|string|null $timeout
     *
     * @return \ReCaptcha\RequestMethod|null
     */
    protected function createRequestMethod($siteVerifyUrl = null, $timeout = null)
    {
        $siteVerifyUrl = empty($siteVerifyUrl) ? null : (string) $siteVerifyUrl;
        $timeout = (null === $timeout || '' === $timeout) ? null : (int) $timeout;
        if (null === $siteVerifyUrl && null === $timeout) {
            return null;
        }
        /*
         * google/recaptcha 2.x takes the site verify url as first transport argument,
         * 1.x wraps curl in an object (``Post`` takes the url on both versions).
         * The timeout argument is only used by 2.1 and later.
         */
        $sdkVersion = str_replace('php_', '', (string) ReCaptcha::VERSION);
        $urlAsFirstArgument = version_compare($sdkVersion, '2.0.0', '>=');
        $timeout = null === $timeout ? 60 : $timeout;
        if (function_exists('curl_version')) {
            return $urlAsFirstArgument
                ? new CurlPost($siteVerifyUrl, $timeout)
                : new CurlPost(null, $siteVerifyUrl);
        }

        return new Post($siteVerifyUrl, $timeout);
    }

    /**
     * Apply the optional server side checks to the client
     *
     * @param ReCaptcha $reCaptcha
     * @param array $options
     *
     * @return void
     */
    protected function applyVerificationOptions(ReCaptcha $reCaptcha, $options = [])
    {
        // The server side checks are only available since google/recaptcha 1.2.
        if (!method_exists($reCaptcha, 'setExpectedHostname')) {
            return;
        }
        $hostname = $this->optionOrConfig($options, 'expected_hostname');
        if (null !== $hostname && '' !== $hostname) {
            $reCaptcha->setExpectedHostname((string) $hostname);
        }
        $apkPackageName = $this->optionOrConfig($options, 'expected_apk_package_name');
        if (null !== $apkPackageName && '' !== $apkPackageName) {
            $reCaptcha->setExpectedApkPackageName((string) $apkPackageName);
        }
        $action = $this->optionOrConfig($options, 'expected_action');
        if (null !== $action && '' !== $action) {
            $reCaptcha->setExpectedAction((string) $action);
        }
        $scoreThreshold = $this->optionOrConfig($options, 'score_threshold');
        if (null !== $scoreThreshold && '' !== $scoreThreshold) {
            $reCaptcha->setScoreThreshold((float) $scoreThreshold);
        }
        $challengeTimeout = $this->optionOrConfig($options, 'challenge_timeout');
        if (null !== $challengeTimeout && '' !== $challengeTimeout) {
            $reCaptcha->setChallengeTimeout((int) $challengeTimeout);
        }
    }

    /**
     * Build captcha by attributes
     *
     * @param array $captchaAttribute
     * @param array $options
     *
     * @return string
     */
    protected function buildCaptchaHtml($captchaAttribute = [], $options = [])
    {
        $options = array_merge(
            ['sitekey' => $this->optionOrConfig($options, 'sitekey')],
            $this->optionOrConfig($options, 'attributes', [])
        );
        foreach ($captchaAttribute as $key => $value) {
            $options[str_replace('data-', '', $key)] = $value;
        }
        $options = json_encode($options);

        return "grecaptcha.render('{$captchaAttribute['id']}',{$options});";
    }

    /**
     * @param array $options
     * @param string $key
     * @param mixed $default
     *
     * @return mixed
     */
    protected function optionOrConfig($options = [], $key = '', $default = null)
    {
        return Arr::get($options, str_replace('options.', '', $key), $this->config->get('captcha.' . $key, $default));
    }
}
