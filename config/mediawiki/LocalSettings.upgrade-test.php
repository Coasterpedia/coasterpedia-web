<?php
/**
 * LocalSettings.php for the upgrade test stack (docker-compose.upgrade-test.yml).
 *
 * Loads production's file unchanged, then switches off everything a writable
 * copy could reach outside the Pi. Mail is already safe: the stack points
 * SMTP_HOST at Mailpit. Storage is too: the stack only has read-only R2 keys.
 */

require __DIR__ . '/LocalSettings.prod.php';

// The Matomo snippet returns early for anyone with this right. Without it,
// every page viewed on the copy counts as a visit in production's analytics.
$wgGroupPermissions['*']['noanalytics'] = true;

// No CDN in front of the copy, so nothing to purge or vary on.
$wgUseCdn = false;
$wgMultiPurgeEnabledServices = [];
$wgMultiPurgeServiceOrder = [];

// coasterpedia-services doesn't exist on the Pi.
$wgEnableEventBus = 'TYPE_NONE';

// Turnstile can't pass with the stack's dummy secret, so a few bad logins
// would lock you out of the copy.
$wgCaptchaTriggers['badlogin'] = false;

// What an upgrade test is looking for. Read them with
//   docker exec coasterpedia-upgrade-mediawiki-1 cat /tmp/mw-deprecated.log
$wgDebugLogGroups['deprecated'] = '/tmp/mw-deprecated.log';
$wgDebugLogGroups['exception'] = '/tmp/mw-exception.log';
$wgDebugLogGroups['error'] = '/tmp/mw-error.log';
$wgShowExceptionDetails = true;
