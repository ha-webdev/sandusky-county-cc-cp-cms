<?php

/*
$jly = fopen('/Internet/Apache/Tmp/haDump.txt', 'a');
fwrite($jly, __FILE__ . ':' . __LINE__ . "\n");
fwrite($jly, 'GET: ' . print_r($_GET, true) . "\n");
fwrite($jly, 'POST: ' . print_r($_POST, true) . "\n\n\n");
fclose($jly);
*/

/*
 * Set to true to view errors
 */
$showErrors = false;

/*
 * Set to true to view debug information (only works if fromHA is true)
 */
$showDebug = false;

/*
 * Load the siteConstants file which defines some configuration values for
 * the site.
 */
require_once dirname(__FILE__) . '/siteConstants.php';

$imageViewer = new ImageViewer();

?>