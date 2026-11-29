# Changelog

All Notable changes to Packager will be documented in this file.

## Unreleased
- Support google/recaptcha 2.x (installed automatically on PHP >= 8.4, 1.x is kept for older versions)
- Normalize the captcha response and client ip to strings before calling the sdk, so non-string request input fails validation instead of throwing a `TypeError`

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