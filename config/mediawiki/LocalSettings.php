<?php
# Protect against web entry
if ( !defined( 'MEDIAWIKI' ) ) {
	exit;
}

// $wgReadOnly = ( PHP_SAPI === 'cli' ) ? false : 'This wiki is currently being upgraded to a newer software version. Please check back in a couple of hours.';

$wgReadOnly = getenv( 'MW_READ_ONLY' ) ?: false; 

$wgSitename = "Coasterpedia";
$wgMetaNamespace = "Coasterpedia";

// $wgShowExceptionDetails = true;

## The URL base path to the directory containing the wiki;
## defaults for all runtime URL paths are based off of this.
## For more information on customizing the URLs
## (like /w/index.php/Page_title to /wiki/Page_title) please see:
## https://www.mediawiki.org/wiki/Manual:Short_URL
$wgScriptPath = "/w";
$wgArticlePath = "/wiki/$1";
$wgUsePathInfo = true;

## The protocol and server name to use in fully-qualified URLs
$wgServer   = getenv( 'MW_SERVER' ) ?: "https://coasterpedia.net";
$wgCanonicalServer = "https://coasterpedia.net";

$wgEnableCanonicalServerLink = true;
$wgSecureLogin = true;

## The URL path to static resources (images, scripts, etc.)
$wgResourceBasePath = $wgScriptPath;

## Uncomment this to disable output compression
### Causes issues behind Caches
$wgDisableOutputCompression = true;

## The URL paths to the logo.  Make sure you change this from the default,
## or else you'll overwrite your logo when you upgrade!
$wgLogos = [
	// Shown in emails about accounts. A PNG, because Gmail doesn't show SVGs.
	'1x' => "https://images.coasterpedia.net/8/8c/Coasterpedia_with_circle.png",
	'icon' => "https://images.coasterpedia.net/9/9a/Coasterpedia_Pride.svg" 
];

## UPO means: this is also a user preference option

## Database settings
$wgDBtype = "mysql";
$wgDBserver = getenv( 'MYSQL_SERVER' );
$wgDBname = getenv( 'MYSQL_DATABASE' );
$wgDBuser = getenv( 'MYSQL_USER' );
$wgDBpassword = getenv( 'MYSQL_PASSWORD' );
$wgDBssl = true;

# MySQL specific settings
$wgDBprefix = "mw_";

# MySQL table options to use during installation or update
$wgDBTableOptions = "ENGINE=InnoDB, DEFAULT CHARSET=binary";

# Shared database table
# This has no effect unless $wgSharedDB is also set.
$wgSharedTables[] = "actor";

$wgEnableEmail = true;
$wgEnableUserEmail = true; # UPO
$wgAllowHTMLEmail = true;

$wgPasswordSender = "wiki@coasterpedia.net";

$wgEnotifUserTalk = false; # UPO
$wgEnotifWatchlist = false; # UPO
$wgEmailAuthentication = true;
$wgSMTP = [
    'host'      => getenv( 'SMTP_HOST' ),    // could also be an IP address. Where the SMTP server is located. If using SSL or TLS, add the prefix "ssl://" or "tls://".
    'IDHost'    => 'coasterpedia.net',       // Generally this will be the domain name of your website (aka mywiki.org)
    'port'      => 587,                      // Port to use when connecting to the SMTP server
    'auth'      => true,                     // Should we use SMTP authentication (true or false)
    'username'  => getenv( 'SMTP_USER' ),    // Username to use for SMTP authentication (if being used)
    'password'  => getenv( 'SMTP_PASSWORD' ) // Password to use for SMTP authentication (if being used)
];

# AWS
$BUCKET = getenv( 'R2_BUCKET_NAME' );
$wgAWSRegion = "us-east-1"; // dummy value
// $wgAWSBucketName = getenv( 'AWS_BUCKET_NAME' );
$wgAWSBucketTopSubdirectory = "";
$wgAWSBucketDomain = 'images.coasterpedia.net';
$wgAWSRepoHashLevels = '2';
$wgAWSRepoDeletedHashLevels = '3';

$wgAWSCredentials = [
	'key' => getenv( 'R2_ACCESS_KEY' ),
	'secret' => getenv( 'R2_ACCESS_SECRET' ),
	'token' => false
];
$wgFileBackends['s3']['privateWiki'] = true;
$wgFileBackends['s3']['endpoint'] = getenv( 'R2_ENDPOINT' );
$wgUploadPath = "https://images.coasterpedia.net";
$wikiId = MediaWiki\WikiMap\WikiMap::getCurrentWikiId();
$wgFileBackends['s3']['containerPaths'] = [
	"$wikiId-local-public" => "{$BUCKET}",
	"$wikiId-local-thumb" => "{$BUCKET}/thumb",
	"$wikiId-local-deleted" => "{$BUCKET}/deleted",
	"$wikiId-local-temp" => "{$BUCKET}/temp"
];

$wgLocalFileRepo = [
	'class'             => 'LocalRepo',
	'name'              => 'local',
	'backend'           => 'AmazonS3',
	'url'               => $wgScriptPath . '/img_auth.php',
	'hashLevels'        => $wgAWSRepoHashLevels,
	'deletedHashLevels' => $wgAWSRepoDeletedHashLevels,
	'zones'             => [
		'public'  => [ 'url' => "https://images.coasterpedia.net" ],
		'thumb'   => [ 'url' => "https://images.coasterpedia.net/thumb" ],
		'temp'    => [ 'url' => false ],
		'deleted' => [ 'url' => false ]
	]
];
$wgImagePreconnect = true;
$wgNativeImageLazyLoading = true;

## Shared memory settings
## Every client logs in to Redis as the "coasterpedia" user (docker-compose.yml
## creates it). Without REDIS_PASSWORD they use the default user, which only
## the DR drill's own Redis has: config/redis/redis.conf turns it off.
$cpRedisAuth = getenv( 'REDIS_PASSWORD' ) ? [ 'coasterpedia', getenv( 'REDIS_PASSWORD' ) ] : null;
$wgObjectCaches['redis'] = [
    'class' => 'RedisBagOStuff',
    'servers' => [ 'redis:6379' ],
    'persistent' => true,
    'password' => $cpRedisAuth,
];

$wgJobTypeConf['default'] = [
    'class' => 'JobQueueRedis',
    'redisServer' => 'redis:6379',
    'redisConfig' => [
        'connectTimeout' => 2,
        'compression' => 'gzip',
        'password' => $cpRedisAuth,
    ],
	'checkDelay' => true,
    'claimTTL' => 3600,
    'daemonized' => true
];
// We have jobrunner set up so don't run any jobs on request
$wgJobRunRate = 0;

$wgMainCacheType = 'redis';
$wgParserCacheType = 'redis';
$wgSessionCacheType = 'redis';
$wgMainStash = 'redis';

$wgEnableSidebarCache = true;
$wgUseLocalMessageCache = true;
$wgUseFileCache = false;

$wgObjectCacheSessionExpiry = 3600 * 3;

# Performance

$wgMiserMode = true;
$wgMultiShardSiteStats = true;
$wgInvalidateCacheOnLocalSettingsChange = false;
$wgDisableQueryPageUpdate = [
    'Deadendpages'
];
// $wgUpdateRowsPerJob = 20;
$wgJobBackoffThrottling['htmlCacheUpdate'] = 5;

## To enable image uploads, make sure the 'images' directory
## is writable, then set this to true:
$wgEnableUploads = true;
// Thumbro scales every bitmap type the wiki holds with libvips, so the image
// has no ImageMagick. A type Thumbro doesn't cover gets an error thumbnail.
$wgUseImageMagick = false;
$wgMaxImageArea = "3e7";
$wgIgnoreImageErrors = true;

# InstantCommons allows wiki to use images from https://commons.wikimedia.org
$wgUseInstantCommons = false;

# Periodically send a pingback to https://www.mediawiki.org/ with basic data
# about this MediaWiki instance. The Wikimedia Foundation shares this data
# with MediaWiki developers to help guide future development efforts.
$wgPingback = false;

# Site language code, should be one of the list in ./includes/languages/data/Names.php
$wgLanguageCode = "en";

# Time zone
$wgLocaltimezone = "UTC";

## Set $wgCacheDirectory to a writable directory on the web server
## to make your wiki go slightly faster. The directory should not
## be publicly accessible from the web.
##
## This also moves the localisation cache off LCStoreDB and onto local CDB
## files. With no cache directory, $wgLocalisationCacheConf['store'] resolves
## to 'db', so after every deploy the first concurrent web requests each rebuild
## the whole l10n cache with DELETE FROM l10n_cache + bulk INSERT. Under
## MariaDB 11.8 (innodb_snapshot_isolation defaults on) those racing rewrites
## abort with error 1020 instead of serialising, and LCStoreDB::finishWrite
## rethrows, so page views 500. Per-container CDB files keep the rebuild out of
## the database entirely. Deliberately not $IP/cache: nginx serves /w/ as static.
## Not under /tmp either: the containers are read-only with /tmp in RAM (tmpfs),
## and the CDB files run to hundreds of MB. This path is a disk-backed anonymous
## volume, recreated on every deploy (docker compose up -V) and seeded with the
## English cache that Dockerfile-mediawiki builds into the image.
$wgCacheDirectory = "/var/cache/mediawiki";

$wgSecretKey = getenv( 'SECRET_KEY' );

# Encrypts 2FA secrets and recovery codes in the database. Never change or lose
# it: every enrolled 2FA device would stop working. Unset (the DR drill), new
# secrets are stored unencrypted and encrypted ones can't be read.
$wgOATHSecretKey = getenv( 'OATH_SECRET_KEY' ) ?: false;

# Admin-level groups need 2FA: Special:UserRights refuses to add someone
# without it, and a member can't remove their last 2FA method. Existing members
# without 2FA keep their rights and can still log in, so check them by hand.
# The string is APCOND_OATH_HAS2FA, which OATHAuth only defines after this file
# has run: the constant here is a fatal error. Don't use
# $wgOATHAuthEnforce2FAForAll for this: it refuses login to every user without 2FA.
foreach ( [ 'sysop', 'bureaucrat', 'interface-admin', 'checkuser', 'suppress', 'deploy' ] as $group ) {
	$wgRestrictedGroups[$group]['memberConditions'] = [ 'oath.has_2fa' ];
}
unset( $group );

# Users can sign in with a passkey alone, which counts as a 2FA login. Opt-in:
# nothing changes for anyone who hasn't added a passkey.
$wgOATHPasswordlessLogin = true;

# OATHAuth draws its "Log in with passkey" button only when you re-confirm who
# you are, so the first login screen offers a passkey only through autofill.
# This adds the same button there. OATHAuth's script binds it at load by its id,
# mw-input-passwordlessButton, and shares one request with the autofill so each
# cancels the other. Remove once OATHAuth shows the button itself.
$wgHooks['AuthChangeFormFields'][] = static function (
	$requests, $fieldInfo, array &$formDescriptor, $action
) {
	if (
		$action === MediaWiki\Auth\AuthManager::ACTION_LOGIN &&
		isset( $fieldInfo['username'], $fieldInfo['credential'] ) &&
		!isset( $formDescriptor['passwordlessButton'] )
	) {
		$formDescriptor['passwordlessButton'] = [
			'type' => 'button',
			'name' => 'passwordlessButton',
			'buttonlabel-message' => 'oathauth-webauthn-login-passkey-button',
			'flags' => [ 'progressive' ],
			// Below the login button, where OATHAuth puts it on re-confirm screens.
			'weight' => 110,
		];
	}
};

# Changing this will log out all existing sessions.
$wgAuthenticationTokenVersion = "1";

# Site upgrade key. Must be set to a string (default provided) to turn on the
# web installer while LocalSettings.php is in place
#$wgUpgradeKey = "";

## For attaching licensing metadata to pages, and displaying an
## appropriate copyright notice / icon. GNU Free Documentation
## License and Creative Commons licenses are supported so far.
$wgRightsPage = ""; # Set to the title of a wiki page that describes your license/copyright
$wgRightsUrl = "http://creativecommons.org/licenses/by-sa/4.0/";
$wgRightsText = "Creative Commons Attribution Share Alike";
$wgRightsIcon = "https://images.coasterpedia.net/0/0f/Badge-ccbysa.svg";

# Path to the GNU diff3 utility. Used for conflict resolution.
$wgDiff3 = "/usr/bin/diff3";

# Search
// $wgDisableSearchUpdate = true;
$wgCirrusSearchServers = [ getenv( 'ES_IP' ) ];
$wgSearchType = 'CirrusSearch';
$wgCirrusSearchUseCompletionSuggester = 'yes';
$wgCirrusSearchCompletionSuggesterSubphrases = [
	'build'  => true,
	'use' => true,
	'type' => 'anywords',
	'limit' => 5,
];
// Score title, text, etc. as separate fields. The default builder weights the
// title by copying it into one `all` field 20 times, which BM25 saturates, so an
// exact title barely beat a park page that mentions it, and incoming links
// (country and Status pages have thousands, from infoboxes) decided the order.
// Query-time only; no reindex needed. Try alternatives per request with
// &cirrusFTQBProfile=<name> on Special:Search.
$wgCirrusSearchFullTextQueryBuilderProfile = 'perfield_builder';

## Default skin: you can change the default skin. Use the internal symbolic
## names, e.g. 'vector' or 'monobook':
$wgDefaultSkin = "citizen";

$wgCitizenEnableManifest = false;
$wgCitizenThemeColor = "#60AE26";
$wgCitizenManifestThemeColor = "#60AE26";
$wgCitizenOverflowNowrapClasses[] = 'infobox-new';
$wgCitizenOverflowNowrapClasses[] = 'cp-navbox';
$wgAllowSiteCSSOnRestrictedPages = true;
$wgCitizenSearchGateway = 'mwRestApi';
$wgCitizenSearchDescriptionSource = 'wikidata';
$wgCitizenMaxSearchResults = 10;
// The menu section that gets the Upload photos link, by its id in
// MediaWiki:Citizen-main-menu.json. If no section has this id, Citizen adds a
// stray menu for it, so rename the two together.
$wgCitizenGlobalToolsPortlet = 'contribute';

# Namespaces
$wgExtraNamespaces[3000] = "Draft";
$wgExtraNamespaces[3001] = "Draft_talk";
$wgNamespaceRobotPolicies[3000] = 'noindex';
$wgNamespaceRobotPolicies[3001] = 'noindex';


# Cargo
$wgCargoDBserver = getenv( 'CARGO_MYSQL_SERVER' );
$wgCargoDBname = getenv( 'CARGO_MYSQL_DATABASE' );
$wgCargoDBuser = getenv( 'CARGO_MYSQL_USER' );
$wgCargoDBpassword = getenv( 'CARGO_MYSQL_PASSWORD' );
$wgCargoDBprefix = "";

$wgCargoAllowedSQLFunctions[] = 'LENGTH';
$wgCargoAllowedSQLFunctions[] = 'REPLACE';
$wgCargoAllowedSQLFunctions[] = 'CURDATE';
$wgCargoAllowedSQLFunctions[] = 'RAND';
$wgCargoAllowedSQLFunctions[] = 'TIMESTAMPDIFF';

$wgCargoPageDataColumns[] = 'creationDate';
$wgCargoPageDataColumns[] = 'modificationDate';
$wgCargoPageDataColumns[] = 'categories';
$wgCargoPageDataColumns[] = 'isRedirect';
$wgCargoPageDataColumns[] = 'pageNameOrRedirect';
$wgCargoPageDataColumns[] = 'pageIDOrRedirect';

$wgCargoMapClusteringMinimum = 100;

##### MATOMO #####
$wgMatomoAnalyticsServerURL = "https://analytics.coasterpedia.net/";
$wgMatomoAnalyticsTokenAuth = getenv( 'MATOMO_API_KEY' );
$wgMatomoAnalyticsSiteID = 2;
$wgMatomoAnalyticsDisableCookie = true;
// The extension keeps the info-page stats; the tracking snippet is the one below.
$wgMatomoAnalyticsDisableJS = true;

/**
 * Matomo's tracking snippet, in place of MatomoAnalytics' own, so that a page
 * Citizen prerenders on hover is counted only if the reader opens it.
 * matomo.js only waits for the old visibilityState 'prerender', which
 * speculation-rules prerendering never sets, so every hover was a pageview
 * (Chromium pages per visit doubled from 2026-03-04).
 *
 * Special:Search is tracked as a site search with its result count, so Matomo's
 * "Search Keywords with No Results" report fills in. A search CirrusSearch
 * rewrote ("Showing results for ... No results found for ...") counts as 0,
 * because the reader's own words found nothing; a "Did you mean" suggestion
 * keeps its count.
 *
 * Every hit carries custom dimension 1, "User" for a named account and
 * "Anonymous" otherwise, so editors' own browsing can be left out of reader
 * figures. Matomo stores it only once site 2 has a visit-scope dimension with
 * ID 1.
 *
 * Dimension 2 is a label, not a filter: the automation tells this browser
 * shows, space-separated, or "none". Added 2026-10-23 to learn which tells
 * catch the crawlers posing as old desktop Chrome before any is used to stop
 * counting a visit. Chromium-only tells are checked only where the user agent
 * claims Chrome.
 *
 * Dimension 4 is the page ID of the article being read: main namespace, the
 * current revision, an existing page. It keys the per-article view counts,
 * which survive page moves where the HTML title doesn't. It is passed with
 * trackPageView rather than set, because a set dimension rides along on every
 * later outlink and download too. Matomo stores it only once site 2 has an
 * action-scope dimension with ID 4. Added 2026-12-02 for the year-in-review
 * page's readers count; config.ini.php raises the custom dimension row limits
 * above the article count to match.
 * Otherwise this matches the extension's onSkinAfterBottomScripts, minus its
 * setDocumentTitle: that is queued after trackPageView, never applies, and the
 * reports are keyed by the HTML title.
 */
$wgHooks['SkinAfterBottomScripts'][] = function ( $skin, &$text ) {
	if ( $skin->getAuthority()->isAllowed( 'noanalytics' ) ) {
		return;
	}
	$config = $skin->getConfig();
	$server = $config->get( 'MatomoAnalyticsServerURL' );
	$siteId = (int)$config->get( 'MatomoAnalyticsSiteID' );
	$cookieless = $config->get( 'MatomoAnalyticsDisableCookie' ) ? 'true' : 'false';
	$jsServer = MediaWiki\Html\Html::encodeJsVar( $server );
	$isSearch = $skin->getTitle()->isSpecial( 'Search' ) ? 'true' : 'false';
	$userType = MediaWiki\Html\Html::encodeJsVar( $skin->getUser()->isNamed() ? 'User' : 'Anonymous' );
	// Not edits, diffs, old revisions or missing pages: only an article being read.
	$title = $skin->getTitle();
	$request = $skin->getRequest();
	$isRead = $skin->getOutput()->isArticle() && $title->inNamespace( NS_MAIN ) &&
		$title->getArticleID() > 0 && !$request->getCheck( 'oldid' ) && !$request->getCheck( 'diff' );
	$pageData = MediaWiki\Html\Html::encodeJsVar(
		$isRead ? [ 'dimension4' =>(string)$title->getArticleID() ] : null
	);

	$text .= MediaWiki\Html\Html::inlineScript( <<<JS
		var _paq = window._paq = window._paq || [];
		if ( $cookieless ) {
			_paq.push( [ 'disableCookies' ] );
		}
		_paq.push( [ 'setTrackerUrl', $jsServer + 'matomo.php' ] );
		_paq.push( [ 'setSiteId', $siteId ] );
		_paq.push( [ 'setCustomDimension', 1, $userType ] );
		( function () {
			// null when no search ran (the empty search form).
			function resultCount() {
				var total = document.querySelector( '[data-mw-num-results-total]' );
				if ( document.getElementById( 'mw-search-DYM-rewritten' ) ||
					document.querySelector( '.mw-search-nonefound' ) ) {
					return 0;
				}
				return total ? Number( total.getAttribute( 'data-mw-num-results-total' ) ) : null;
			}
			function automationTells() {
				var n = navigator, tells = [];
				var chrome = /Chrome\/(\d+)/.exec( n.userAgent );
				var brand = n.userAgentData && n.userAgentData.brands.filter( function ( b ) {
					return b.brand === 'Chromium';
				} )[ 0 ];
				if ( n.webdriver ) { tells.push( 'webdriver' ); }
				if ( !n.languages || !n.languages.length ) { tells.push( 'no-languages' ); }
				if ( chrome ) {
					if ( !n.userAgentData ) {
						tells.push( 'no-uadata' );
					} else if ( brand && brand.version !== chrome[ 1 ] ) {
						tells.push( 'ua-mismatch' );
					}
					if ( !window.chrome ) { tells.push( 'no-chrome-object' ); }
					// Desktop Chrome always lists its built-in PDF viewers.
					if ( !/Android|Mobile/.test( n.userAgent ) && !n.plugins.length ) { tells.push( 'no-plugins' ); }
				}
				return tells.join( ' ' ) || 'none';
			}
			function track() {
				try {
					_paq.push( [ 'setCustomDimension', 2, automationTells() ] );
				} catch ( e ) {
					_paq.push( [ 'setCustomDimension', 2, 'check failed' ] );
				}
				var keyword = $isSearch && new URLSearchParams( location.search ).get( 'search' );
				var count = keyword ? resultCount() : null;
				if ( count !== null ) {
					_paq.push( [ 'trackSiteSearch', keyword, false, count ] );
				} else {
					_paq.push( $pageData ? [ 'trackPageView', null, $pageData ] : [ 'trackPageView' ] );
				}
				_paq.push( [ 'enableLinkTracking' ] );
				var g = document.createElement( 'script' );
				g.async = true;
				g.src = $jsServer + 'matomo.js';
				document.head.appendChild( g );
			}
			if ( document.prerendering ) {
				document.addEventListener( 'prerenderingchange', track, { once: true } );
			} else {
				track();
			}
		}() );
		JS
	);
	$text .= '<noscript><p><img src="' . htmlspecialchars( $server . 'matomo.php?idsite=' . $siteId .
		'&rec=1&action_name=' . $skin->getRelevantTitle()->getPrefixedURL() ) .
		'" style="border: 0;" alt="" /></p></noscript>';
};

##### CAPTCHA #####
$wgCaptchaClass = MediaWiki\Extension\ConfirmEdit\Turnstile\Turnstile::class;
$wgCaptchaTriggers['create'] = true;
// No create captcha on talk pages: DiscussionTools' Add topic box can't draw
// Turnstile, so new accounts got a bare text field. Links still trigger it.
// Talk, User talk, Coasterpedia talk, File talk, MediaWiki talk, Template talk,
// Help talk, Category talk, Module talk, Draft talk.
foreach ( [ 1, 3, 5, 7, 9, 11, 13, 15, 829, 3001 ] as $ns ) {
	$wgCaptchaTriggersOnNamespace[$ns]['create'] = false;
}
unset( $ns );
$wgTurnstileSiteKey= '0x4AAAAAABh32xrwXkf_zM90';
$wgTurnstileSecretKey= getenv( 'TURNSTILE_SECRET' );

# Upload Wizard
$wgApiFrameOptions = 'SAMEORIGIN';
$wgAllowCopyUploads = true;
$wgGroupPermissions['user']['upload_by_url'] = true; // to allow for all registered users
// Upload-by-URL makes the server fetch the URL itself, so without a list any
// user could point it at internal services. Only the sources ImageFetch
// handles, plus the hosts that serve their image files.
$wgCopyUploadsDomains = [
	'flickr.com', 'www.flickr.com', '*.staticflickr.com',
	'commons.wikimedia.org', 'upload.wikimedia.org',
	'wikimapia.org', '*.wikimapia.org',
	'www.geograph.org.uk', '*.geograph.org.uk',
	'geo.hlipp.de', 'geo-en.hlipp.de', '*.hlipp.de',
];
$wgUploadNavigationUrl = '/wiki/Coasterpedia:Image_Wizard';

/**
 * Give the Image Wizard the same title-row help link core puts on category and
 * special pages, pointing at our own help page rather than mediawiki.org.
 *
 * addHelpLink() is the only way to get the mw-helplink indicator: it loads the
 * mediawiki.helplink module styles the icon needs, which a wikitext <indicator>
 * cannot do.
 *
 * @see https://www.mediawiki.org/wiki/Manual:Hooks/BeforePageDisplay
 */
$wgHooks['BeforePageDisplay'][] = function ( $out, $skin ) {
	$title = $out->getTitle();
	if ( !$title || !$title->isSameLinkAs(
		MediaWiki\Title\Title::newFromText( 'Coasterpedia:Image Wizard' )
	) ) {
		return;
	}
	// Second arg true = use the URL verbatim, instead of treating the first as
	// a page name on mediawiki.org.
	$out->addHelpLink(
		MediaWiki\Title\Title::newFromText( 'Help:Uploading images' )->getLocalURL(),
		true
	);
};

$wgUploadDialog = [
	'fields' => [
		'description' => true,
		'date' => false,
		'categories' => false,
	],
	'licensemessages' => [
		'local' => 'generic-local',
		'foreign' => 'generic-foreign',
	],
	'comment' => '',
	'format' => [
		'filepage' => '$DESCRIPTION',
		'description' => '$TEXT',
		'ownwork' => '$SOURCE',
		'license' => '',
		'uncategorized' => '',
	],
];

# Footer
$wgFooterIcons["poweredby"]["mediawiki"] = [
	"src" => "https://images.coasterpedia.net/8/88/Badge-mediawiki.svg",
	"url" => "https://www.mediawiki.org/",
	"alt" => "Powered by MediaWiki",
];
$wgAllowUserCss = true;

# Visual Editor
$wgDefaultUserOptions['visualeditor-enable'] = 0; //Enable VisualEditor by default for everybody
$wgDefaultUserOptions['visualeditor-enable-experimental'] = 1; // OPTIONAL: Enable VisualEditor's experimental code features
$wgVisualEditorEnableWikitext = true; // Enable 2017 wikitext editor
$wgVisualEditorAvailableNamespaces = [
    "Help" => true,
    "User" => true,
    "User_talk" => true,
    "Talk" => true,
    "Coasterpedia" => true,
    "Draft" => true,
    "Category" => false
];
$wgForeignUploadTargets = []; // disable upload dialog in VisualEditor
$wgTemplateDataSuggestedValuesEditor = true;
$wgVisualEditorTransclusionDialogSuggestedValues = true;
$wgVisualEditorTransclusionDialogInlineDescriptions = true;
$wgVisualEditorTransclusionDialogBackButton = true;
$wgTemplateWizardTemplateSearchImprovements = true;
$wgVisualEditorTemplateSearchImprovements = true;
// Enable Edit Check
// @see https://www.mediawiki.org/wiki/Edit_check
$wgVisualEditorEditCheck = true;

$wgUploadWizardConfig = [
	'alternativeUploadToolsPage' => false, // Disable the link to alternative upload tools (default: points to Commons)
	'fileExtensions' => $wgFileExtensions, // omitting this may cause errors
	'tutorial' => [
		'skip' => true
	],
	'licensing' => [
		'defaultType' => 'ownwork'
	]
];
	
$wgFileExtensions = [ 'png', 'jpg', 'jpeg', 'svg', 'webp']; // remove GIF from upload options
$wgMaxUploadSize = 1024*1024*32;
$wgAllowTitlesInSVG = true;
$wgSVGNativeRendering = true;
$wgSVGConverter = 'rsvg'; // renders at target size; ImageMagick upscales a bitmap of the declared size

$wgWikiEditorRealtimePreview = true;

// Autoconfirmed
$wgAutoConfirmAge = 86400; // one day
$wgAutoConfirmCount = 5;

# Citoid
$wgCitoidFullRestbaseURL = 'https://en.wikipedia.org/api/rest_';
$wgCitoidISBNScannerDesktopEnable = true;

# Details
// Disable custom handling since we only need to write <details> and <summary> in wikitext
$wgDetailsMWCollapsibleCompatibility = false;

# Disambiguator
$wgDisambiguatorNotifications = true;

# DismissableSiteNotice
$wgDismissableSiteNoticeForAnons = true;

# Echo
$wgEchoUseJobQueue = true;

# EmbedVideo
$wgEmbedVideoUseEmbedStyleForLocalVideos = false;

# Nearby
$wgMaxGeoSearchRadius = 1000000;
$wgNearbyRange = 1000000;
$wgNearbyPagesUrl = "https://coasterpedia.net/w/api.php";

# Kartographer
$wgKartographerMapServer = 'https://tile.openstreetmap.org';
$wgKartographerStyles = [''];
$wgKartographerDfltStyle = '';
$wgKartographerSrcsetScales = [ 1 ];
$wgKartographerSimpleStyleMarkers = false;
$wgKartographerStaticMapframe = false;
$wgKartographerWikivoyageMode = false;

// POPUPS Config
$wgPopupsHideOptInOnPreferencesPage = true;
$wgPopupsOptInDefaultState = '1';
$wgPopupsReferencePreviewsBetaFeature = false;

# Scribunto
$wgScribuntoDefaultEngine = 'luasandbox';

# Related Articles
$wgRelatedArticlesFooterWhitelistedSkins = [ 'citizen' ];
$wgRelatedArticlesDescriptionSource = 'wikidata';
$wgRelatedArticlesUseCirrusSearch = true;
$wgRelatedArticlesOnlyUseCirrusSearch = true;
$wgRelatedArticlesCardLimit = 6;

# OAuth
$wgOAuth2PrivateKey = getenv( 'OAUTH_PRIVATE' );
$wgOAuth2PublicKey = getenv( 'OAUTH_PUBLIC' );
$wgMWOAuthSessionCacheType = CACHE_DB;
$wgGroupPermissions['user']['mwoauthproposeconsumer'] = true;
$wgGroupPermissions['user']['mwoauthupdateownconsumer'] = true;
$wgGroupPermissions['sysop']['mwoauthmanageconsumer'] = true;
$wgGroupPermissions['sysop']['mwoauthsuppress'] = true;
$wgGroupPermissions['sysop']['mwoauthviewsuppressed'] = true;
$wgGroupPermissions['user']['mwoauthmanagemygrants'] = true;

# WikiDiff2
$isWikiDiff2Enabled = extension_loaded( 'wikidiff2' );
if ( $isWikiDiff2Enabled ) {
	$wgDiffEngine = 'wikidiff2';
}

# Security
$wgForceHTTPS = getenv( 'MW_FORCE_HTTPS' ) !== 'false';
// $wgBreakFrames = true;
// $wgCSPHeader = [
// 	// nonces have limited support and removed in MW 1.41
// 	'useNonces' => false,
// 	'script-src' => [
// 		'\'self\''
// 	],
// 	'default-src' => [
// 		'\'self\'',
// 		// Flickr API is required for UploadWizard
// 		'https://api.flickr.com'
// 	],
// 	'style-src' => ['\'self\'',],
// 	'object-src' => ['\'none\''],
// ];
$wgCookieSameSite = 'Lax';
// $wgCookieSecure = true;
$wgVaryOnXFP = true;
$wgPasswordDefault = 'argon2';

// Hide real name preference
$wgHiddenPrefs[] = 'realname';

# MultiPurge
$wgMultiPurgeEnabledServices = [ 'Cloudflare' ];
$wgMultiPurgeServiceOrder = $wgMultiPurgeEnabledServices;
$wgMultiPurgeCloudFlareZoneId = getenv( 'CLOUDFLARE_ZONEID' );
$wgMultiPurgeCloudFlareApiToken = getenv( 'CLOUDFLARE_APITOKEN' );
$wgMultiPurgeStaticPurges = [
	'Startup script' => 'load.php?lang=en&modules=startup&only=scripts&raw=1&skin=citizen',
	'Site styles' => 'load.php?lang=en&modules=site.styles&only=styles&skin=citizen'
];
$wgMultiPurgeRunInQueue = true;
// From 3.0 only $wgServer's host may be purged unless listed here; thumbnails
// and originals live on the image host.
$wgMultiPurgeAllowedHosts = [ 'images.coasterpedia.net' ];

# User rights
$wgGroupPermissions['autopatrolled']['autopatrol'] = true;
$wgGroupPermissions['patroller']['patrol'] = true;
$wgGroupPermissions['patroller']['runcargoqueries'] = true;
// For DeployBot, which copies merged changes from the coasterpedia-wiki repo.
// These are what the bot group lacks. It needs that group as well: until an
// account is autoconfirmed, only bot lifts the 8 edits a minute limit and the
// captcha on new pages, and it has the right to edit modules.
// 'protect' is for cascading protection, such as the main page's: MediaWiki asks
// for it as well before saving a page that a cascade-protected page uses.
foreach ( [ 'editinterface', 'editsitecss', 'editsitejs', 'editsitejson', 'editprotected', 'protect' ] as $right ) {
	$wgGroupPermissions['deploy'][$right] = true;
}
unset( $right );
// Block creating accounts using the API
$wgAPIModules['createaccount'] = 'ApiDisabled';

# EventBus
$wgEventServices = [
    'eventgate-main'  => ['url' => 'http://coasterpedia-services:8080/events']
];
$wgEnableEventBus = "TYPE_EVENT";
$wgEventStreams = [
    'my_stream' => [
        'producers' => [
            // EventBus specific settings go here:
            'mediawiki_eventbus' => [
                // Key of the event service in EventServices
                'event_service_name' => 'eventgate-main'
            ],
        ],
    ],
];
$wgEventServiceDefault = 'eventgate-main';

# Maps
$egMapsEnableCoordinateFunction = false;

# Other 
$wgPFEnableStringFunctions = true;
$wgDefaultUserOptions['multimediaviewer-enable'] = 1;
$wgAllowUserJs = true;
// $wgGenerateThumbnailOnParse = true;
$wgThumbnailSteps = [20, 40, 60, 120, 250, 330, 500, 960, 1280, 1920, 3840];
$wgFragmentMode = [ 'html5' ];
$wgNamespaceAliases['CP'] = NS_PROJECT;
$wgNamespaceAliases['CP_talk'] = NS_PROJECT_TALK;
$wgGroupPermissions['bot']['autopatrol'] = true;
$wgGroupPermissions['sysop']['autopatrol'] = true;
$wgGroupPermissions['sysop']['interwiki'] = true;
$wgGroupPermissions['sysop']['deletelogentry'] = true;
$wgGroupPermissions['sysop']['deleterevision'] = true;
$wgGroupPermissions['sysop']['thumbro-test'] = true;
$wgGroupPermissions['autoconfirmed']['skipcaptcha'] = true;
$wgGroupPermissions['user']['sendemail'] = false;
$wgGroupPermissions['autoconfirmed']['sendemail'] = true;
$wgGroupPermissions['user']['oathauth-enable'] = true;
$wgGroupPermissions['*']['edit'] = false;
$wgGroupPermissions['*']['runcargoqueries'] = false;
$wgGroupPermissions['sysop']['runcargoqueries'] = true;
$wgGroupPermissions['bot']['runcargoqueries'] = true;
$wgGroupPermissions['bot']['replacetext'] = true;
$wgEnableEditRecovery = true;
$wgFixDoubleRedirects = true;
$wgGitRepositoryViewers['https://github.com/(.*?)(.git)?'] = 'https://github.com/$1/commit/%H';
$wgSitemapApiConfig['enabled'] = true;
$wgRestAPIAdditionalRouteFiles[] = 'includes/Rest/site.v1.json';
$wgMFStripResponsiveImages = false;

$wgMinervaEnableSiteNotice = true;

// $wgThumbroEnabled = false;
// $wgThumbroExposeTestPage = true;

// $wgGeoDataBackend = 'elastic';

## CDN Settings
$wgUseCdn = true;
$wgCdnMatchParameterOrder = false;
$wgUsePrivateIPs = true;
$wgCdnMaxAge = $wgParserCacheExpireTime;
$wgCdnServersNoPurge = [
	// Cloudflare
	'173.245.48.0/20',
	'103.21.244.0/22',
	'103.22.200.0/22',
	'103.31.4.0/22',
	'141.101.64.0/18',
	'108.162.192.0/18',
	'190.93.240.0/20',
	'188.114.96.0/20',
	'197.234.240.0/22',
	'198.41.128.0/17',
	'162.158.0.0/15',
	'104.16.0.0/13',
	'104.24.0.0/14',
	'172.64.0.0/13',
	'131.0.72.0/22',
	// Cloudflare IPv6
	'2400:cb00::/32',
	'2606:4700::/32',
	'2803:f800::/32',
	'2405:b500::/32',
	'2405:8100::/32',
	'2a06:98c0::/29',
	'2c0f:f248::/32',
	// Private IPs
	'172.16.0.0/12'
];

# Enabled skins.
wfLoadSkin( 'Citizen' );

# Extensions
wfLoadExtension( 'AbuseFilter' );
wfLoadExtension( 'AdvancedSearch' );
wfLoadExtension( 'AWS' );
wfLoadExtension( 'Babel' );
wfLoadExtension( 'Cargo' );
wfLoadExtension( 'CategoryTree' );
wfLoadExtension( 'CheckUser' );
wfLoadExtension( 'CirrusSearch' );
wfLoadExtension( 'Cite' );
wfLoadExtension( 'CiteThisPage' );
wfLoadExtension( 'Citoid' );
wfLoadExtension( 'CodeEditor' );
wfLoadExtension( 'CodeMirror' );
wfLoadExtension( 'CommonsMetadata' );
wfLoadExtensions([ 'ConfirmEdit', 'ConfirmEdit/Turnstile' ]);
wfLoadExtension( 'Details' );
wfLoadExtension( 'Disambiguator' );
wfLoadExtension( 'DiscussionTools' );
wfLoadExtension( 'DismissableSiteNotice' );
wfLoadExtension( 'DynamicPageList4' );
wfLoadExtension( 'Echo' );
wfLoadExtension( 'Elastica' );
wfLoadExtension( 'EventBus' );
wfLoadExtension( 'EmbedVideo' );
wfLoadExtension( 'Gadgets' );
wfLoadExtension( 'GeoData' );
wfLoadExtension( 'ImageMap' );
wfLoadExtension( 'InputBox' );
wfLoadExtension( 'LabeledSectionTransclusion' );
wfLoadExtension( 'Linter' );
wfLoadExtension( 'LoginNotify' );
wfLoadExtension( 'Loops' );
wfLoadExtension( 'MatomoAnalytics' );
wfLoadExtension( 'MediaSearch' );
wfLoadExtension( 'MyVariables' );
wfLoadExtension( 'MultimediaViewer' );
wfLoadExtension( 'MultiPurge' );
wfLoadExtension( 'NearbyPages' );
wfLoadExtension( 'Nuke' );
wfLoadExtension( 'OATHAuth' );
wfLoadExtension( 'OAuth' );
wfLoadExtension( 'PageImages' );
wfLoadExtension( 'ParserFunctions' );
wfLoadExtension( 'Popups' );
wfLoadExtension( 'RelatedArticles' );
wfLoadExtension( 'ReplaceText' );
wfLoadExtension( 'RevisionSlider' );
wfLoadExtension( 'SandboxLink' );
wfLoadExtension( 'Scribunto' );
wfLoadExtension( 'SearchDigest' );
wfLoadExtension( 'ShortDescription' );
wfLoadExtension( 'SpamBlacklist' );
wfLoadExtension( 'SyntaxHighlight_GeSHi' );
wfLoadExtension( 'TabberNeue' );
wfLoadExtension( 'TemplateData' );
wfLoadExtension( 'TemplateStyles' );
wfLoadExtension( 'TemplateStylesExtender' );
wfLoadExtension( 'TextExtracts' );
wfLoadExtension( 'Thanks' );
wfLoadExtension( 'Thumbro' );
wfLoadExtension( 'TitleBlacklist' );
wfLoadExtension( 'TwoColConflict' );
wfLoadExtension( 'Variables' );
wfLoadExtension( 'VisualEditor' );
wfLoadExtension( 'WikiEditor' );

/**
 * Tracks whether the current parse has already claimed its eager image.
 *
 * Reset per parse rather than held in a closure static: a static would live for
 * the whole PHP process, so the long-running jobrunner would hand the hint to
 * the first page it parsed and to nothing afterwards.
 *
 * @see https://www.mediawiki.org/wiki/Manual:Hooks/ParserClearState
 */
$cpEagerImageSet = false;

$wgHooks['ParserClearState'][] = function ( $parser ) use ( &$cpEagerImageSet ) {
	$cpEagerImageSet = false;
	return true;
};

$wgHooks['ThumbnailBeforeProduceHTML'][] = function( $thumbnail, &$attribs, &$linkAttribs ) use ( &$cpEagerImageSet ) {
	/**
	 * Eager load the first image on the page
	 * Currently we don't have a reliable way to set which image,
	 * so we will just grab the first image with 400px as width,
	 * since it is used by infoboxes usually.
	 *
	 * Genuinely the FIRST such image: fetchpriority=high says nothing if it is
	 * on every 400px image an article happens to contain.
	 */
	if ( $cpEagerImageSet ) {
		return true;
	}

	/**
	 * Check if the image is a LCP image
	 * 1. Make sure that the image has the mw-file-description class
	 * 2. Make sure that the image has 400px image width (i.e. infobox image)
	 */
	$isLCPImage = strpos( $linkAttribs['class'] ?? '', 'mw-file-description' ) !== false &&
		$attribs['width'] === 400;
	if ( $isLCPImage ) {
		unset( $attribs['loading'] );
		$attribs['fetchpriority'] = 'high';
		$cpEagerImageSet = true;
	}
	return true;
};

/**
 * Eager load the main page's featured card image.
 *
 * $wgNativeImageLazyLoading marks every image loading="lazy", the featured card
 * included — and that card is the main page's LCP element. Lighthouse mobile
 * measured LCP 8.1 s, 361 ms of which was the browser not yet having asked for
 * the image at all.
 *
 * ThumbnailBeforeProduceHTML above cannot reach it. That hook matches infobox
 * images by a 400px width and by the mw-file-description class, which an anchor
 * only carries when the image links to its own file page; the featured card is
 * 500px and its link= points at the attraction. Marking the image in wikitext
 * does not help either: the class= media option lands on the wrapper <span>,
 * not on the <img>, so the thumbnail hook never sees it.
 *
 * Done here rather than at parse time so that a job-queue reparse — where
 * RequestContext has no title — cannot silently bake the lazy variant into the
 * parser cache.
 *
 * Deliberately NOT fetchpriority="high". That was tried, and it cost 1.3 s of
 * FCP: the thumbnail is 181 KB, and promoting it moved that download ahead of
 * the render-blocking stylesheets and the 123 KB Citizen font on a throttled
 * link. LCP did not improve, because LCP here is gated on render delay
 * (~970 ms of it) and not on when the image is discovered. Lighthouse's
 * lcp-discovery audit will keep asking for the hint; it is a diagnostic with no
 * score weight, and the hint is only worth taking once this image is small
 * enough that fetching it early does not push first paint back.
 *
 * @see https://www.mediawiki.org/wiki/Manual:Hooks/OutputPageBeforeHTML
 */
$wgHooks['OutputPageBeforeHTML'][] = function ( $out, &$text ) {
	$title = $out->getTitle();
	if ( !$title || !$title->isMainPage() ) {
		return true;
	}

	$card = strpos( $text, 'id="home-featured"' );
	if ( $card === false ) {
		return true;
	}
	// The card wraps <picture><source ...><img ...>, so the first <img after
	// the card marker is the one that paints.
	$start = strpos( $text, '<img ', $card );
	if ( $start === false ) {
		return true;
	}
	$end = strpos( $text, '>', $start );
	if ( $end === false ) {
		return true;
	}

	// Safe against a > inside an attribute: MediaWiki encodes those as &gt;.
	$length = $end - $start + 1;
	$tag = substr( $text, $start, $length );
	$tag = str_replace( ' loading="lazy"', '', $tag );
	$text = substr_replace( $text, $tag, $start, $length );

	return true;
};

/** @see https://www.mediawiki.org/wiki/Manual:$wgNoFollowLinks */
$wgHooks['HtmlPageLinkRendererEnd'][] = function( $linkRenderer, $target, $isKnown, &$text, &$attribs, &$ret ) {
	// Append rel="nofollow" to red links to avoid unnecessary crawler traffic
	if ( !$isKnown && preg_match( '/\bnew\b/S', $attribs['class'] ?? '' ) ) {
        $attribs['rel'] = 'nofollow';
    }
    return true;
};

/**
 * Logged-out Log in / Create account links: return to the page, not its query.
 * Core appends the whole query string (returnto + returntoquery), so every diff,
 * history view and Related changes filter mints a new login URL, and a crawler
 * walking them never runs out (Dec 2026: ~40% of its landings). The query stays
 * only for an edit, a veaction (Common.js) or the ImageWizard handover (iw-url);
 * a special page is returned to only if the reader can't use it logged out.
 * nginx refuses the old shapes: keep $cp_crawl_login in coasterpedia.conf in step.
 */
$wgHooks['SkinTemplateNavigation::Universal'][] = static function ( $sktemplate, &$links ) {
	$user = $sktemplate->getUser();
	$title = $sktemplate->getTitle();
	// The login pages carry the reader's own return target forward; leave them.
	if ( $user->isRegistered()
		|| $title->isSpecial( 'Userlogin' )
		|| $title->isSpecial( 'CreateAccount' )
		|| $title->isSpecial( 'Userlogout' )
	) {
		return;
	}
	$request = $sktemplate->getRequest();
	$query = $request->wasPosted() ? [] : $request->getQueryValues();
	if ( in_array( $query['action'] ?? '', [ 'edit', 'submit' ], true )
		|| isset( $query['veaction'] )
		|| isset( $query['iw-url'] )
	) {
		return;
	}

	$params = [];
	if ( !$title->isSpecialPage() ) {
		$params['returnto'] = $title->getPrefixedText();
	} else {
		$factory = MediaWiki\MediaWikiServices::getInstance()->getSpecialPageFactory();
		[ $name ] = $factory->resolveAlias( $title->getDBkey() );
		$page = $name ? $factory->getPage( $name ) : null;
		if ( $page && !$page->userCanExecute( $user ) ) {
			$params['returnto'] = MediaWiki\SpecialPage\SpecialPage::getTitleFor( $name )->getPrefixedText();
		}
	}
	foreach ( [ 'login' => 'Userlogin', 'login-private' => 'Userlogin', 'createaccount' => 'CreateAccount' ] as $key => $special ) {
		if ( isset( $links['user-menu'][$key] ) ) {
			$links['user-menu'][$key]['href'] = MediaWiki\SpecialPage\SpecialPage::getTitleFor( $special )
				->getLocalURL( $params );
		}
	}
};

/**
 * Add links to the footer
 *
 * @see https://www.mediawiki.org/wiki/Manual:Hooks/SkinAddFooterLinks
 */
$wgHooks['SkinAddFooterLinks'][] = function( $sk, $key, &$footerlinks ) {
	// Early edit
	if ( $key !== 'places' ) {
		return;
	}
	$rel = 'nofollow noreferrer noopener';
	$footerlinks[ 'cookiestatement' ] = MediaWiki\Html\Html::rawElement( 'a',
		[
			'href' => MediaWiki\Title\Title::newFromText(
				$sk->msg('cookiestatementpage')->inContentLanguage()->text()
			)->getFullURL()
		],
		$sk->msg('cookiestatement')->escaped()
	);
	$contactMsg = $sk->msg('contactuspage')->inContentLanguage();
	$contactTitle = $contactMsg->isDisabled() ? null : MediaWiki\Title\Title::newFromText( $contactMsg->text() );
	if ( $contactTitle ) {
		$footerlinks['contactus'] = MediaWiki\Html\Html::rawElement( 'a',
			[ 'href' => $contactTitle->getFullURL() ],
			$sk->msg('contactus')->escaped()
		);
	}
	$footerlinks['statuspage'] = MediaWiki\Html\Html::rawElement(
		'a',
		[
			'href' => 'https://status.coasterpedia.net',
			'rel' => $rel
		],
		$sk->msg('footer-statuspage')->escaped()
	);
	$footerlinks['github'] = MediaWiki\Html\Html::rawElement(
		'a',
		[
			'href' => 'https://github.com/Coasterpedia',
			'rel' => $rel
		],
		$sk->msg('footer-github')->escaped()
	);
	$footerlinks['kofi'] = MediaWiki\Html\Html::rawElement(
		'a',
		[
			'href' => 'https://ko-fi.com/coasterpedia',
			'rel' => $rel
		],
		$sk->msg('footer-kofi')->escaped()
	);
	$footerlinks['api'] = MediaWiki\Html\Html::rawElement(
		'a',
		[
			'href' => 'https://developer.coasterpedia.net',
			'rel' => $rel
		],
		$sk->msg('footer-api')->escaped()
	);
};

/**
 * Counts programmatic reads (api.php, rest.php, action=raw, Special:Export) by
 * who asks and for what
 *
 * Aggregate counts only: one Redis hash per UTC day in db 0, kept 100 days.
 * Field = entry, tier, source, client, call. No IPs or usernames are stored, so
 * the privacy policy is unaffected. scripts/api-usage-report.sh reads it.
 * Only what reaches origin is counted; anything Cloudflare serves from cache is not.
 */
$cpApiUsageCounted = false;
$cpApiUsageRecord = static function ( string $entry, string $call ) use ( &$cpApiUsageCounted, $cpRedisAuth ) {
	// One count per request: internal API calls re-enter the hooks.
	if ( $cpApiUsageCounted ) {
		return;
	}
	$cpApiUsageCounted = true;
	// The container healthcheck polls siteinfo every minute.
	$remote = $_SERVER['REMOTE_ADDR'] ?? '';
	if ( $remote === '127.0.0.1' || $remote === '::1' ) {
		return;
	}

	$context = MediaWiki\Context\RequestContext::getMain();
	$request = $context->getRequest();
	$user = $context->getUser();

	$tier = 'anon';
	if ( $user->isRegistered() ) {
		$groups = MediaWiki\MediaWikiServices::getInstance()
			->getUserGroupManager()->getUserEffectiveGroups( $user );
		$tier = 'user';
		foreach ( [ 'bot', 'sysop', 'patroller', 'autopatrolled', 'autoconfirmed' ] as $group ) {
			if ( in_array( $group, $groups, true ) ) {
				$tier = $group;
				break;
			}
		}
	}

	// Source: our own pages, another website via its visitors' browsers (named
	// by its host), a URL typed into a browser, or a script with no browser.
	// Headers are forgeable: good enough to measure, never to gate on.
	$hostOf = static function ( $url ) {
		$host = strtolower( (string)parse_url( (string)$url, PHP_URL_HOST ) );
		return preg_replace( '/[^a-z0-9.-]/', '', substr( $host, 0, 64 ) );
	};
	$fetchSite = (string)$request->getHeader( 'Sec-Fetch-Site' );
	$elsewhere = $hostOf( $request->getHeader( 'Origin' ) )
		?: $hostOf( $request->getVal( 'origin' ) )
		?: $hostOf( $request->getHeader( 'Referer' ) );
	$isOurs = static fn ( $host ) => $host === 'coasterpedia.net'
		|| str_ends_with( $host, '.coasterpedia.net' );
	if ( $request->getHeader( 'Authorization' ) !== false ) {
		$source = 'oauth';
	} elseif ( $fetchSite === 'same-origin' || $fetchSite === 'same-site'
		|| ( $fetchSite === '' && $elsewhere !== '' && $isOurs( $elsewhere ) )
	) {
		$source = 'site';
	} elseif ( $fetchSite === 'none' ) {
		$source = 'browser';
	} elseif ( $elsewhere !== '' && !$isOurs( $elsewhere ) ) {
		$source = 'web:' . $elsewhere;
	} elseif ( $fetchSite === 'cross-site' ) {
		$source = 'web:unknown';
	} else {
		$source = 'script';
	}

	// Client: the user agent's product name only. Browsers and the crawlers
	// posing as them all say "mozilla"; tools usually name themselves.
	// Everything after the product name is dropped, since it can hold an email address.
	$client = 'none';
	if ( preg_match( '/^[A-Za-z][A-Za-z0-9._-]{0,31}/', (string)$request->getHeader( 'User-Agent' ), $m ) ) {
		$client = strtolower( $m[0] );
	}

	$field = implode( "\t", [ $entry, $tier, $source, $client, $call ] );
	MediaWiki\Deferred\DeferredUpdates::addCallableUpdate( static function () use ( $field, $cpRedisAuth ) {
		try {
			// Database 0, as MediaWiki, and never select(): phpredis pools persistent
			// connections by host and port whatever the persistent id, so a selected
			// database leaks into MediaWiki's next use of the socket. A select( 2 ) here
			// put sessions and caches in db 2 and lost logins (2026-10-10/11).
			$redis = new Redis();
			$redis->pconnect( 'redis', 6379, 0.25 );
			if ( $cpRedisAuth ) {
				$redis->auth( $cpRedisAuth );
			}
			$key = 'cp:apiusage:' . gmdate( 'Y-m-d' );
			$redis->hIncrBy( $key, $field, 1 );
			$redis->expire( $key, 86400 * 100 );
		} catch ( Throwable $e ) {
			// Counting must never cost a request.
		}
	} );
};

/**
 * Anonymous users may not have the server parse wikitext they supply (parse,
 * expandtemplates, stashedit, previews, compare with text, VisualEditor,
 * Parsoid's transform) or run Lua (the Scribunto console). Each was a way to run
 * any Cargo query (runcargoqueries only gates Special:CargoQuery and
 * action=cargoquery) or DPL. The exception is the readers'
 * gadgets' own parse: exactly one #invoke of a listed module, with no braces or
 * tags in its arguments, so nothing can be nested inside it. Logged-in users are
 * unaffected. Refused calls are still counted, with "denied" appended.
 */
$cpAnonParseModules = [ 'AttractionBrowser', 'MapData' ];
$cpAnonDeniedModules = [
	'expandtemplates', 'stashedit', 'discussiontoolspreview', 'scribunto-console',
	'visualeditor', 'visualeditoredit',
];

/**
 * Only users with runcargoqueries decide what a Cargo query asks, whatever the
 * route. Cargo enforces it on Special:CargoQuery, Drilldown, action=cargoquery
 * and cargoqueryautocomplete. The rest is closed here:
 * - action=cargoquery and cargoqueryautocomplete are refused here too, before
 *   Cargo's own check, so the refusal names the Coasterpedia API (§8.1).
 * - action=cargoautocomplete, Special:CargoExport and Special:CargoTables/<table>
 *   check no right at all (cargoautocomplete takes a raw where).
 * - Lua can run any query (mw.ext.cargo.query), so writing a module or using the
 *   console needs the right.
 * - #cargo_query and #cargo_compound_query: see the ParserFirstCallInit wrapper.
 */
$cpCargoRightModules = [ 'cargoquery', 'cargoqueryautocomplete', 'cargoautocomplete', 'scribunto-console' ];
// NS_MODULE isn't defined until Scribunto registers.
$wgNamespaceProtection[828] = [ 'runcargoqueries' ];

/**
 * DR-010 §8: what an anonymous client may still call once automated reading has
 * moved to the Coasterpedia API. That's the readers' own calls (§2's table),
 * feeds, logging in, and the Projector's templatedata read. The list is checked
 * only in 'warn' and 'deny'.
 *
 * - 'off': nothing changes.
 * - 'warn': once developer.coasterpedia.net is live. Calls outside the list
 *   still run, with a warning naming the date. Anonymous wikitext reads over
 *   rest.php, action=raw and Special:Export get Sunset and Link headers.
 * - 'deny': from $cpAnonApiRefuseFrom. Calls outside the list are refused with
 *   §8.1's text. The Cargo refusals above use that text in every mode.
 *
 * Calls outside the list are counted with "warned" appended. A "warned" row
 * from "anon site" means a reader's call is missing from the list, so fix it
 * before switching to 'deny'.
 */
$cpAnonApiMode = 'off';
$cpAnonApiRefuseFrom = '2026-12-01';
$cpAnonApiModules = [
	'query', 'opensearch', 'parse', 'feedrecentchanges', 'feedcontributions', 'rsd', 'templatedata',
	'login', 'clientlogin', 'createaccount', 'paraminfo', 'help',
];
$cpAnonQueryModules = [
	'prop' => [ 'description', 'extracts', 'imageinfo', 'info', 'pageimages', 'pageprops', 'revisions' ],
	// users: the developer portal's daily block check reads blockinfo anonymously.
	'list' => [ 'users' ],
	'meta' => [ 'allmessages', 'authmanagerinfo', 'filerepoinfo', 'siteinfo', 'tokens', 'userinfo' ],
	'generator' => [ 'prefixsearch', 'search' ],
];
// §8.1: state the policy and the route, and give the agent reading it no orders.
// $warning is for a call that still runs; a refused call always gets the refusal.
$cpAnonApiNotice = static function ( bool $warning = false, ?string $lead = null ) use ( $cpAnonApiRefuseFrom ): string {
	$route = 'Automated access goes through the Coasterpedia API: free keys for non-commercial projects, '
		. 'self-serve in about a minute at https://developer.coasterpedia.net. '
		. 'Terms: https://developer.coasterpedia.net/terms/.';
	if ( $warning ) {
		$from = gmdate( 'j F Y', strtotime( $cpAnonApiRefuseFrom ) );
		$lead = "From $from, anonymous use of this endpoint will be limited to the site's own reader tools.";
	}
	return ( $lead ?? "Anonymous use of this endpoint is limited to the site's own reader tools." ) . " $route";
};
// Anonymous wikitext reads outside api.php: warned with headers, then refused.
$cpAnonWikitextRead = static function ( callable $refuse ) use ( $cpAnonApiMode, $cpAnonApiRefuseFrom, $cpAnonApiNotice ): bool {
	if ( $cpAnonApiMode === 'off'
		|| MediaWiki\Context\RequestContext::getMain()->getUser()->isRegistered()
	) {
		return true;
	}
	if ( $cpAnonApiMode === 'deny' ) {
		$refuse( $cpAnonApiNotice() );
		return false;
	}
	// RFC 8594: the date this read stops working anonymously, and where to go instead.
	$response = MediaWiki\Context\RequestContext::getMain()->getRequest()->response();
	$response->header( 'Sunset: ' . gmdate( 'D, d M Y H:i:s', strtotime( $cpAnonApiRefuseFrom ) ) . ' GMT' );
	$response->header( 'Link: <https://developer.coasterpedia.net/>; rel="sunset"' );
	return true;
};

/**
 * API requests per minute by who is asking, checked in the hook below. nginx
 * only sees cookies, so its tiers are a per-IP ceiling (1000/min logged in);
 * these are the limits that know the account. A user in several groups gets the
 * most generous; 'ip' covers anons and non-autoconfirmed accounts. Sysops and
 * bureaucrats are exempt (noratelimit). Refused calls answer `ratelimited`.
 */
$wgRateLimits['cp-api'] = [
	'ip' => [ 100, 60 ],
	'newbie' => [ 100, 60 ],
	'user' => [ 300, 60 ],
	'bot' => [ 1000, 60 ],
];

/** @see https://www.mediawiki.org/wiki/Manual:Hooks/ApiCheckCanExecute */
$wgHooks['ApiCheckCanExecute'][] = static function ( $module, $user, &$message ) use (
	$cpApiUsageRecord, $cpAnonParseModules, $cpAnonDeniedModules, $cpCargoRightModules,
	$cpAnonApiMode, $cpAnonApiModules, $cpAnonQueryModules, $cpAnonApiNotice
) {
	$main = $module->getMain();
	if ( ( defined( 'MW_ENTRY_POINT' ) ? MW_ENTRY_POINT : '' ) !== 'api' || $main->isInternalMode() ) {
		return true;
	}
	$request = $main->getRequest();
	$call = $module->getModuleName();
	$invoked = null;
	$sub = [];
	$wikitext = false;
	$manager = $call === 'query' ? $module->getModuleManager() : null;
	if ( $manager ) {
		// Submodules validated against the manager, so junk values can't grow the hash.
		$props = [];
		foreach ( [ 'prop', 'list', 'meta' ] as $group ) {
			$raw = (string)$request->getVal( $group );
			$names = str_starts_with( $raw, "\x1f" )
				? explode( "\x1f", substr( $raw, 1 ) )
				: explode( '|', $raw );
			// Unique: page previews (Popups) ask for prop=info twice.
			$names = array_values( array_unique( array_filter( $names,
				static fn ( $name ) => $manager->isDefined( $name, $group ) ) ) );
			sort( $names );
			if ( $names ) {
				$call .= " $group=" . implode( ',', $names );
			}
			if ( $group === 'prop' ) {
				$props = $names;
			}
			$sub[$group] = $names;
		}
		$generator = (string)$request->getVal( 'generator' );
		if ( $generator !== '' && $manager->isDefined( $generator ) ) {
			$call .= " generator=$generator";
			$sub['generator'] = [ $generator ];
		}
		// Wikitext harvesting looks like this.
		if ( in_array( 'revisions', $props, true )
			&& preg_match( '/(^|[|\x1f])content($|[|\x1f])/', (string)$request->getVal( 'rvprop' ) )
		) {
			$call .= ' rvprop=content';
			$wikitext = true;
		}
	} elseif ( $call === 'parse' && $request->getCheck( 'text' ) ) {
		// Gadgets parse text (the Lua data transport). Named by the module invoked,
		// so a refused gadget call can be told from an attempt to run a query.
		$invoked = preg_match( '/^\{\{#invoke:([A-Za-z0-9_\/-]{1,40})\|[^{}<>]*\}\}$/',
			trim( (string)$request->getVal( 'text' ) ), $m ) ? $m[1] : '';
		$call .= ' text' . ( $invoked !== '' ? ":$invoked" : '' );
	} elseif ( $call === 'parse' ) {
		$call .= ' page';
	}

	// compare runs the pre-save transform on supplied text, so {{subst:#cargo_query:…}} executes.
	$comparesText = $call === 'compare' && preg_grep( '/^(from|to)text/', array_keys( $request->getValues() ) );
	$denied = !$user->isRegistered() && (
		in_array( $module->getModuleName(), $cpAnonDeniedModules, true )
		|| ( $invoked !== null && !in_array( $invoked, $cpAnonParseModules, true ) )
		|| $comparesText
	);
	$noCargoRight = !$denied && in_array( $module->getModuleName(), $cpCargoRightModules, true )
		&& !$user->isAllowed( 'runcargoqueries' );
	$denied = $denied || $noCargoRight;
	// §8's allowlist: the module, each query submodule, no wikitext, and parse only for the gadgets.
	$outside = !$denied && $cpAnonApiMode !== 'off' && !$user->isRegistered() && (
		!in_array( $module->getModuleName(), $cpAnonApiModules, true )
		|| $wikitext
		|| ( $call === 'parse page' )
		|| array_filter( $sub, static fn ( $names, $group ) => array_diff( $names, $cpAnonQueryModules[$group] ),
			ARRAY_FILTER_USE_BOTH )
	);
	$denied = $denied || ( $outside && $cpAnonApiMode === 'deny' );
	$warned = $outside && !$denied;
	// A refused call never spends the caller's allowance.
	$limited = !$denied && $user->pingLimiter( 'cp-api' );
	$cpApiUsageRecord( 'api', $call . ( $denied ? ' denied' : ( $limited ? ' limited' : ( $warned ? ' warned' : '' ) ) ) );
	if ( $denied ) {
		// The same §8.1 text on every refusal, in every mode: an agent refused here tries the next route.
		// Except editing: anons can't edit at all, and VisualEditor shows this text to the reader.
		$editing = !$user->isRegistered() && in_array( $module->getModuleName(),
			[ 'visualeditor', 'visualeditoredit', 'stashedit', 'discussiontoolspreview' ], true );
		$message = $noCargoRight && $user->isRegistered()
			? new MediaWiki\Api\ApiRawMessage( $cpAnonApiNotice( false,
				'Only administrators, patrollers and bots can run Cargo queries on this wiki.' ), 'permissiondenied' )
			: ( $editing
				? new MediaWiki\Api\ApiRawMessage( 'You need to log in to edit Coasterpedia.', 'notloggedin' )
				: new MediaWiki\Api\ApiRawMessage( $cpAnonApiNotice(), 'cp-api-key-required' ) );
		return false;
	}
	if ( $warned ) {
		$module->addWarning( new MediaWiki\Api\ApiRawMessage( $cpAnonApiNotice( true ), 'cp-api-key-required' ) );
	}
	if ( $limited ) {
		$request->response()->header( 'Retry-After: 60' );
		$message = MediaWiki\Api\ApiMessage::create( 'apierror-ratelimited', 'ratelimited' );
		return false;
	}
	return true;
};

/** @see https://www.mediawiki.org/wiki/Manual:Hooks/RestCheckCanExecute */
$wgHooks['RestCheckCanExecute'][] = static function ( $module, $handler, $path, $request, &$error ) use (
	$cpApiUsageRecord, $cpAnonWikitextRead
) {
	if ( ( defined( 'MW_ENTRY_POINT' ) ? MW_ENTRY_POINT : '' ) !== 'rest' ) {
		return true;
	}
	// The route template, e.g. /v1/page/{title}, not the title asked for.
	$route = $handler->getRoutePath();
	// Parsoid's transform parses supplied wikitext: the same Cargo door as action=parse.
	$denied = str_starts_with( $route, '/v1/transform/' )
		&& !MediaWiki\Context\RequestContext::getMain()->getUser()->isRegistered();
	// These two return the page source.
	$source = in_array( $route, [ '/v1/page/{title}', '/v1/revision/{id}' ], true );
	if ( !$denied && $source ) {
		$denied = !$cpAnonWikitextRead( static function ( $notice ) use ( &$error ) {
			$error = new MediaWiki\Rest\HttpException( $notice, 403 );
		} );
	}
	$cpApiUsageRecord( 'rest', $request->getMethod() . " $route" . ( $denied ? ' denied' : '' ) );
	if ( $denied ) {
		$error ??= new MediaWiki\Rest\HttpException( 'You must be logged in.', 403 );
		return false;
	}
	return true;
};

/** @see https://www.mediawiki.org/wiki/Manual:Hooks/RawPageViewBeforeOutput */
$wgHooks['RawPageViewBeforeOutput'][] = static function ( $rawAction, &$text ) use ( $cpApiUsageRecord, $cpAnonWikitextRead ) {
	// javascript/css is gadgets and user scripts loading; wikitext is the page source leaving.
	$model = $rawAction->getTitle()->getContentModel();
	$allowed = $model !== CONTENT_MODEL_WIKITEXT || $cpAnonWikitextRead( static function ( $notice ) use ( $rawAction, &$text ) {
		$rawAction->getRequest()->response()->statusHeader( 403 );
		$text = $notice;
	} );
	$cpApiUsageRecord( 'raw', $model . ( $allowed ? '' : ' denied' ) );
	return true;
};

/** @see https://www.mediawiki.org/wiki/Manual:Hooks/SpecialPageBeforeExecute */
$wgHooks['SpecialPageBeforeExecute'][] = static function ( $special, $subPage ) use ( $cpApiUsageRecord, $cpAnonWikitextRead ) {
	// Cargo checks no right on these (see $cpCargoRightModules). CargoExport runs
	// any query; only Cargo's calendar/timeline/chart formats fetch from it, and
	// no page uses them. The CargoTables list stays open; a table's rows don't.
	$name = $special->getName();
	if ( $name === 'CargoExport' || ( $name === 'CargoTables' && (string)$subPage !== '' ) ) {
		$allowed = $special->getUser()->isAllowed( 'runcargoqueries' );
		$cpApiUsageRecord( 'special', $name . ( $allowed ? '' : ' denied' ) );
		if ( !$allowed ) {
			throw new MediaWiki\Exception\PermissionsError( 'runcargoqueries' );
		}
		return true;
	}
	if ( $special->getName() !== 'Export' ) {
		return true;
	}
	$exporting = $subPage !== null || $special->getRequest()->getCheck( 'pages' );
	$allowed = !$exporting || $cpAnonWikitextRead( static function ( $notice ) use ( $special ) {
		$out = $special->getOutput();
		$out->setStatusCode( 403 );
		$out->addWikiTextAsInterface( $notice );
	} );
	$cpApiUsageRecord( 'export', ( $exporting ? 'pages' : 'form' ) . ( $allowed ? '' : ' denied' ) );
	return $allowed;
};

/**
 * #cargo_query and #cargo_compound_query run only from a template only sysops can
 * edit. Anywhere else (an article, a preview, action=parse, a template anyone can
 * edit, whose parameters land unescaped in the where) they run only for a user
 * with runcargoqueries, and that output is never cached for anyone else.
 * The calling frame decides it, so building the function name from another
 * template doesn't get round it. A template's parameters arrive as text and are
 * never parsed again, so a caller can't start a new query inside one.
 * Module frames are not trusted: modules frame:preprocess() text built from their
 * arguments (DEFAULTSORT, Infobox/typed), and {{((}}-style templates can put a
 * query into that text. Lua queries go through mw.ext.cargo, which the Module
 * namespace protection above covers.
 * Registered at run time: handlers added with register() run after
 * extension.json's, so this replaces Cargo's own hooks.
 */
$wgExtensionFunctions[] = static function () {
	$services = MediaWiki\MediaWikiServices::getInstance();
	$services->getHookContainer()->register( 'ParserFirstCallInit', static function ( $parser ) use ( $services ) {
		$functions = [
			'cargo_query' => [ 'CargoQuery', 'run' ],
			'cargo_compound_query' => [ 'CargoCompoundQuery', 'run' ],
		];
		foreach ( $functions as $id => $run ) {
			$parser->setFunctionHook( $id, static function ( $parser, $frame, $args ) use ( $services, $run ) {
				$title = $frame->isTemplate() ? $frame->getTitle() : null;
				$trusted = $title && $title->getNamespace() === NS_TEMPLATE && in_array( 'sysop',
					$services->getRestrictionStore()->getRestrictions( $title, 'edit' ), true );
				if ( !$trusted ) {
					$user = $parser->getUserIdentity();
					if ( !$services->getPermissionManager()->userHasRight( $user, 'runcargoqueries' ) ) {
						return '<strong class="error">This query didn\'t run. Queries run only from a '
							. 'protected template.</strong>';
					}
					$parser->getOutput()->updateCacheExpiry( 0 );
				}
				// What Parser::callParserFunction passes a hook without SFH_OBJECT_ARGS.
				$plain = [ $parser ];
				foreach ( $args as $arg ) {
					$plain[] = trim( $arg instanceof MediaWiki\Parser\PPNode ? $frame->expand( $arg ) : $arg );
				}
				return $run( ...$plain );
			}, MediaWiki\Parser\Parser::SFH_OBJECT_ARGS );
		}
	} );
};

/**
 * Render an article again once Cargo has stored its new rows.
 *
 * MediaWiki renders and caches a saved page before PageSaveComplete, which is
 * where Cargo stores the page's rows. Anything on the page that reads its own
 * rows (navplates, galleries) was cached from the old ones, or from none on a
 * new page, until someone purged it. Lua can't shorten that: with $wgMiserMode
 * on, ParserOutput::getCacheExpiry() raises any short expiry to about midnight.
 *
 * The render is cached under the revision's timestamp, so page_touched has to
 * be later than that second to expire it. doPurge() alone can land inside it;
 * it is here for ArticlePurge, which is what makes MultiPurge clear Cloudflare.
 *
 * Registered at run time so that it runs after Cargo's own handler.
 */
$wgExtensionFunctions[] = static function () {
	$services = MediaWiki\MediaWikiServices::getInstance();
	$services->getHookContainer()->register( 'PageSaveComplete', static function ( $wikiPage ) use ( $services ) {
		$title = $wikiPage->getTitle();
		if ( !$services->getNamespaceInfo()->isContent( $title->getNamespace() ) ) {
			return;
		}
		$wikiPage->doPurge();
		$title->invalidateCache( time() + 1 );
	} );
};

/**
 * Show an article's open questions above it, read from its talk page.
 *
 * A question is a {{Needs work}} note with the reason "question" on the talk
 * page. That is the only copy. Until 2027-01 the gadget also wrote a box into the
 * article, and the two came apart as soon as somebody reverted one of them.
 * Module:OpenQuestions decides which questions are open and draws the box; this
 * only asks it to, and only for an article whose talk page might have one.
 *
 * Drawn as the page is sent rather than when it is parsed. Reading the talk page
 * during the article's own parse would record it as transcluded, and the box
 * would be part of the article for search, previews and the API. It goes inside
 * .mw-parser-output because TemplateStyles reach nothing outside it.
 *
 * @see https://www.mediawiki.org/wiki/Manual:Hooks/OutputPageBeforeHTML
 */
$wgHooks['OutputPageBeforeHTML'][] = static function ( $out, &$text ) {
	$title = $out->getTitle();
	$request = $out->getRequest();
	if ( !$title || $title->getNamespace() !== NS_MAIN || $title->isMainPage() ||
		!$out->isArticle() || !$out->isRevisionCurrent() || $request->getCheck( 'diff' ) ||
		!in_array( $request->getRawVal( 'action' ) ?? 'view', [ 'view', 'purge' ], true ) ||
		!str_contains( $text, 'mw-parser-output' ) || str_contains( $text, 'cp-question' )
	) {
		return true;
	}

	$services = MediaWiki\MediaWikiServices::getInstance();
	$talk = $services->getWikiPageFactory()->newFromLinkTarget(
		$services->getNamespaceInfo()->getTalkPage( $title )
	);
	$content = $talk->exists() ? $talk->getContent() : null;
	if ( !( $content instanceof MediaWiki\Content\TextContent ) ||
		!preg_match( '/\{\{\s*needs[ _]work\b.*?\breason\s*=[^|}]*\bquestion\b/is', $content->getText() )
	) {
		return true;
	}

	$box = $out->parseAsInterface( '{{#invoke:OpenQuestions|box}}' );
	// Nothing open, or the module is missing or failing: leave the article alone.
	if ( !str_contains( $box, 'cp-question' ) || str_contains( $box, 'scribunto-error' ) ) {
		return true;
	}
	$text = preg_replace_callback(
		'/<div\b[^>]*\bclass="[^"]*\bmw-parser-output\b[^"]*"[^>]*>/',
		static fn ( $open ) => $open[0] . $box,
		$text, 1
	) ?? $text;
	return true;
};

/**
 * Send an article afresh when its talk page changes, for the box above.
 *
 * Signed-out readers get articles from Cloudflare, which doPurge() clears through
 * MultiPurge. Every talk page change does it, since taking a question away
 * matters as much as adding one, and there are only a few a day.
 */
$wgExtensionFunctions[] = static function () {
	$services = MediaWiki\MediaWikiServices::getInstance();
	$purge = static function ( $page ) use ( $services ) {
		if ( $page->getNamespace() !== NS_TALK ) {
			return;
		}
		$article = $services->getWikiPageFactory()->newFromLinkTarget(
			new MediaWiki\Title\TitleValue( NS_MAIN, $page->getDBkey() )
		);
		if ( $article->exists() ) {
			$article->doPurge();
		}
	};
	$hooks = $services->getHookContainer();
	$hooks->register( 'PageSaveComplete', static function ( $wikiPage ) use ( $purge ) {
		$purge( $wikiPage->getTitle() );
	} );
	$hooks->register( 'PageDeleteComplete', static function ( $page ) use ( $purge ) {
		$purge( $page );
	} );
	$hooks->register( 'PageUndeleteComplete', static function ( $page ) use ( $purge ) {
		$purge( $page );
	} );
};
