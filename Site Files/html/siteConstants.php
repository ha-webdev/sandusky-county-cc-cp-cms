<?php
/**
 * Defines constant and global values for use by H & A applications
 *
 * PHP version 4 and 5
 *
 * @category    Library
 * @package     siteConstants
 * @author      Joshua L. Young
 * @copyright   2011-2012 Henschen & Associates, Inc.
 * @version     01.01.01
 * @link        http://www.henschen.com/softwarePackages/siteConstants
 * @resources   /html/.htaccess
 */

/*
 * The values in this file are NOT specific to the agency but
 * to the server hosting the site.  Use this file ONLY for
 * values that apply to the entire site not a particular agency
 * or application.
 *
 * To ensure compatibility with other constants, all constants
 * defined here MUST be prefixed with 'HA_'
 */

/**
 * HA_SITE_ROOT:
 * The installation path of the web server software
 *
 * This is typically the directory that contains the document root
 * directory (/usr/lib/apache, /var/www)
 * DO NOT include the trailing slash
 */
define('HA_SITE_ROOT', '/var/www');

/**
 * HA_HTML
 * The installation path of the site's html or main documents directory
 *
 *
 * DO NOT include the trailing slash
 */
define('HA_HTML', '/var/www/html.cms');

/**
 * HA_RESOURCES
 * The installation path of the site's resources directory
 *
 *
 * DO NOT include the trailing slash
 */
define('HA_RESOURCES', '/var/www/resources.cms');

/**
 * HA_CGIBIN
 * The installation path of the site's cgi-bin directory
 *
 *
 * DO NOT include the trailing slash
 */
define('HA_CGIBIN', '/var/www/cgi-bin');

/**
 * fromHA:
 * Determines if the request is coming from the H & A server
 *
 * true if request is coming from the H & A IP address
 */
$pattern = '/^(64\.31\.80\.(86|87|88|89|90)|172\.16\.2\.(127|32))$/';
$GLOBALS['fromHA'] = isset($_SERVER['REMOTE_ADDR'])
&& preg_match($pattern, $_SERVER['REMOTE_ADDR']) ? true : false;

/*
 * Put the application in development mode if the string HA_DEVELOPMENT exists
 * in the client's user agent string.
 */
$pattern = '/HA_DEVELOPMENT/';
define(
    'HA_DEVELOPMENT',
    (isset($_SERVER['HTTP_USER_AGENT'])
    && preg_match($pattern, $_SERVER['HTTP_USER_AGENT']) ? true : false)
);

/*
 * Put the application in demo mode if the HA_DEMO_SERVER environmental
 * variable is set.  This environmental variable is typically set by Apache
 * configuration using SetEnv.
 */
define('HA_DEMO', (getenv('HA_DEMO_SERVER') == 1 ? true : false));

/**
 * If the showErrors variable is set to true, turn on error reporting.
 * This is handled in siteConstants because this file is generally loaded
 * before anything else.
 */
if (isset($GLOBALS['showErrors']) && $GLOBALS['showErrors']) {

    error_reporting(E_ALL);
    ini_set('display_errors', '1');

}

/*
 * Setup an auto loader for any classes that may be needed.
 */
function haAutoLoad($className) {

    include HA_RESOURCES . '/classes/' . $className . '.php';

}

spl_autoload_register('haAutoLoad');

/**
 * Get the date/time stamp of this request. The preferred use is via the
 * constant.  The scalar method is left intact for backwards compatibility.
 */
$requestStamp = date('YmdHis');
define('HA_REQUEST_STAMP', date('YmdHis'));

/*
 * The file name of the parent script
 */
$path = explode('/', $_SERVER['SCRIPT_NAME']);
$GLOBALS['programName'] = $path[sizeof($path) - 1];
unset($path);

/*
 * Get the main site URL, including port, of this program.
 */
if (isset($_SERVER['SERVER_NAME'])) {

    $GLOBALS['mainSiteUrl'] = ''
        . 'http' . (!empty($_SERVER['HTTPS']) ? 's' : '')
        . '://' . $_SERVER['SERVER_NAME']
        . (!empty($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] != 80
            ? ':' . $_SERVER['SERVER_PORT'] : '');

}

/*
 * Get the full URL, including port, of this program.
 */
$GLOBALS['fullProgramUrl'] = $GLOBALS['mainSiteUrl']
    . '/' . $GLOBALS['programName'];

/*
 * The version number as it appears in the parent script's file name, if
 * it exists including the preceding dash (-)
 */
if (preg_match('/(\-\d{6})\.php/', $GLOBALS['programName'], $nameElements)) {

    $GLOBALS['versionModifier'] = $nameElements[1];

} else {

    $GLOBALS['versionModifier'] = '';

}
unset($nameElements);

/*
 * The document root of this site less the trailing slash
 */
$GLOBALS['serverRoot'] = rtrim($_SERVER['DOCUMENT_ROOT'], '/');

/*
 * The time, in microseconds, that the parent script began execution
 */
$GLOBALS['processTimeBegin'] = microtime(true);

/*
 *  Uncomment if using composer
 */

//require __DIR__ . '/../vendor/autoload.php'

?>