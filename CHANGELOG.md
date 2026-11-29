# Changelog

All Notable changes to Packager will be documented in this file.

## Version 2.4
- Support google/recaptcha 2.x (installed automatically on PHP >= 8.4, 1.x is kept for older versions)
- Normalize the captcha response and client ip to strings before calling the sdk, so non-string request input fails validation instead of throwing a `TypeError`
- Optional server side checks: `expected_hostname`, `expected_apk_package_name`, `expected_action`, `score_threshold` and `challenge_timeout`
- Optional `site_verify_url` (example `https://www.recaptcha.net/recaptcha/api/siteverify`) and `request_timeout`
- Add `verifyResponse()` to get the full `ReCaptcha\Response` (score, action, error codes)

## Version 2.3
- Support laravel 7

## Version 2.2
- Support laravel 6
- Support difference key
- Support dynamic options on runtime

## Version 2.0
- Optimize source code
- Support display multiple captcha on page

## Version 1.0
Everything is brand new!