# PHPMobileConfig
A PHP library to dynamically generate configuration profiles for Apple devices.
The profiles work on iPod, iPhone, iPad, Mac.

## Installation
See [Wiki: Installation & configuration](https://github.com/alve89/PHPMobileConfig/wiki/Installation-&-configuration)

## Notes
**Please note that all certificate files already exist but they are invalid (no valid content)!**

Either you fill them with valid content or you rename / remove them. Otherwise you won't get a readable profile!

**CGI mode possibly necessary**

For the signing process the script needs permissions to execute commandline commands. Depending on your server configuration or restrictions of your hoster you might need to run this in CGI. In case of failure commenting out [line 139 in index.php](https://github.com/alve89/PHPMobileConfig/blob/master/index.php#L139) and skip the signing process. 

**Not all options are available yet**

Only the following are included in the current version:
* Wifi
* CalDAV
* CardDAV
* Mail

## XML text serialization in this fork

Raw profile text is serialized once with XML escaping. Literal entity-looking values such as `&amp;`, quotes, Unicode and carriage returns survive a parse round trip unchanged. Invalid UTF-8 and XML 1.0 control characters raise `InvalidArgumentException`; credentials are never silently substituted or dropped. Outgoing mail password markup is kept in a local fragment rather than overwriting the raw password.

Run `php -n tests/xml_roundtrip.php` with DOM/libxml/XML available. The synthetic in-memory tests were verified on PHP 8.4.29. They exercise payload text and repeat serialization without installing profiles, accessing real accounts/certificates, signing, or making network requests. This is serialization verification, not a full legacy application/runtime compatibility or signing assessment.

All four mail/calendar/address-book port fields are validated at serialization. Integer or decimal-digit string values in 1–65535 serialize as canonical plist integers (leading zeroes normalize without changing the configured raw value). Markup, booleans, null, floats, whitespace/sign/exponent syntax, and overflow are rejected with a value-free error.
