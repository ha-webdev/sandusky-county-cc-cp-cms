<?php

/**
 * Henschen & Associates Library
 *
 * PHP version 4 and 5
 *
 * @category    Library
 * @package     haLibrary
 * @author      Joshua L. Young
 * @copyright   2012 Henschen & Associates, Inc.
 * @version     01.01.11
 * @link        http://www.henschen.com/softwarePackages/haLibrary
 */


/*
 * Define some constants.
 */
define('DATA_PHONE', 1);
define('DATA_SSN', 2);
define('DATA_DATE', 3);
define('DATE_AMERICAN', '__DATE_AMERICAN__');
define('DATE_CODE_STAND', '__DATE_CODE_STAND__');
define('RAND_ALPHA_UC', 1);
define('RAND_ALPHA_LC', 2);
define('RAND_NUMERIC', 3);
//define('USER_LOGIN', 1);
//define('USER_EMAIL', 2);
if (!defined('USER_LOGIN')) {

    define('USER_LOGIN', 1);

}
if (!defined('USER_EMAIL')) {

    define('USER_EMAIL', 2);

}

define('DUMP_COMMENT', 21);
define('DUMP_DISPLAY', 22);
define('DUMP_BOTH', 23);
define('DUMP_FILE', 24);

/**
 * Read input values and return the value or the default value
 * TODO: Create separate function to process arrays recursively
 *
 * IMP: The function is responsible for sanitizing user input. Some characters
 * IMP: such as the grave accent (`) MUST NOT be allowed to be passed to the
 * IMP: server and MUST BE removed via this function to prevent code injection
 * IMP: and other malicious requests.
 *
 * @param string $key     The key to check for data
 * @param string $method  The array where the key is (post, get, request, server, files)
 * @param string $default The default value if no data was found in the key
 * @param boolean $strip Should special characters be stripped from the returned string
 * @param string $stripPattern Regular expression pattern of characters that are to be stripped from the returned string
 *                             if the strip flag is true. Leave NULL to strip the default set of characters
 *
 * @return string|array
 */
function checkArgs($key, $method='post', $default='', $strip=true, $stripPattern=NULL)
{

    $container = $_POST;

    if ($method == 'post') {
        $container = $_POST;
    } elseif ($method == 'get') {
        $container = $_GET;
    } elseif ($method == 'request') {
        $container = $_REQUEST;
    } elseif ($method == 'server') {
        $container = $_SERVER;
    } elseif ($method == 'files') {
        $container = $_FILES;
    } elseif ($method == 'session') {
        $container = $_SESSION;
    } elseif ($method == 'cookie') {
        $container = $_COOKIE;
    }

    $stripPattern = is_null($stripPattern) ? '/[`\/:{}\[\]()<>&*\'|=?;$%#~!"]+/' : $stripPattern;

    $return = isset($container[$key]) ? $container[$key] : $default;

    /*
     * Call the function to analyze the return value and, if necessary, dig into any arrays.
     */
    return checkArgsValue($return, $strip, $stripPattern);

}

/**
 * Function used by checkArgs to return a static value or dig infinitely into nested arrays.
 *
 * @param string|array $input
 * @param boolean $strip
 * @param string $stripPattern
 *
 * @return string|array
 */
function checkArgsValue($input, $strip, $stripPattern)
{

    $return = $input;

    if (is_array($input)) {

        foreach ($input as $key => $value) {

            if (is_array($value)) {

                $return[$key] = checkArgsValue($value, $strip, $stripPattern);

            } else {

                if (!is_null($value)) {

                    if (version_compare(PHP_VERSION, '5.4.0') < 0) {

                        $return[$key] = htmlentities($strip ? preg_replace($stripPattern, '', $value) : $value, ENT_COMPAT, 'UTF-8');

                    } else {

                        $return[$key] = htmlentities($strip ? preg_replace($stripPattern, '', $value) : $value, ENT_COMPAT | ENT_HTML401, 'UTF-8');

                    }

                }

            }

        }

    } else {

        if (!is_null($input)) {

            if (version_compare(PHP_VERSION, '5.4.0') < 0) {

                $return = htmlentities($input, ENT_COMPAT, 'UTF-8');

            } else {

                $return = htmlentities($input, ENT_COMPAT | ENT_HTML401, 'UTF-8');

            }

        }

    }

    return $return;

}

/**
 * Converts the provided date from US format (mm/dd/yyyy) into standard
 * format (yyyy-mm-dd) or vice-versa, and returns the converted date. If
 * the conversion format is not provided, the method will attempt
 * to automatically determine the format of the provided date and
 * convert it into the other format. If the provided date does not match
 * the US format or standard format pattern, the original date is returned.
 *
 * @param $date
 * @param $format
 *
 * @return string
 */
function convertDate($date, $format=NULL)
{

    if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $date, $matches)
        && ($format === 'CONV_DATE_STAND' || empty($format))
    ) {

        $date = $matches[3] . '-' . $matches[1] . '-' . $matches[2];

    } elseif (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches)
        && ($format === 'CONV_DATE_US' || empty($format))
    ) {

        $date = $matches[2] . '/' . $matches[3] . '/' . $matches[1];

    }

    return $date;

}

/**
 * Attempts to determine the client's operating system by analyzing the
 * user agent string and returns a string representing the OS. If the
 * OS could not be determined, NULL is returned.
 *
 * @return string
 */
function haClientOS()
{

    $os = NULL;
    $userAgent = getenv("HTTP_USER_AGENT");

    if (strpos($userAgent, 'Win') !== false) {

        $os = 'Windows';

    } elseif (strpos($userAgent, 'Mac') !== false) {

        $os = 'MacOS';

    } elseif (strpos($userAgent, 'X11' !== false)) {

        $os = 'UNIX';

    } elseif (strpos($userAgent, 'Linux') !== false) {

        $os = 'Linux';

    }

    return $os;

}

/**
 * Translate HA encoded special characters back into HTML or plain text
 *
 * @param string $code  the HA encoded character to be translated
 * @param string $returnType Format of returned data (HTML or TEXT)
 *
 * @return string
 */
function haDecode($code, $returnType='TEXT')
{
    $patterns = array(
        '/\[amp\]/',
        '/\[quot\]/',
        '/\[apos\]/',
        '/\[lt\]/',
        '/\[gt\]/',
    );

    if ($returnType == 'HTML') {
        $replacements = array('&amp;', '&quot;', '&apos;', '&lt;', '&gt;');
    } else {
        $replacements = array('&', '"', '\'', '<', '>');
    }

    $return = preg_replace($patterns, $replacements, $code);

    return $return;
}

/**
 * Returns the value(s) of the specified container formatted as an html
 * comment, an html pre container, or both.
 *
 *
 * This is used for debugging purposes when it's necessary to see what value
 * a variable or array contains.
 *
 * @param $container
 * @param $dumpTo : Display results as HTML comment (DUMP_COMMENT), formatted
 *                HTML (DUMP_DISPLAY) or both (DUMP_BOTH).
 *
 * @return string
 */
function haDump($container, $dumpTo=DUMP_COMMENT)
{

    if ((!HA_DEVELOPMENT || !defined('HA_DEVELOPMENT'))
        && $dumpTo !== DUMP_FILE
    ) {

        return NULL;

    }

    $info = debug_backtrace();

    $return = '';

    if ($dumpTo == DUMP_COMMENT || $dumpTo == DUMP_BOTH) {

        $return .= "\n\n\n" . '<!--' . "\n"
            . '[' . $info[0]['file'] . ' line ' . $info[0]['line'] . ']' . "\n"
            . print_r($container, true)
            . "\n" . '-->' . "\n\n\n";

    }

    if ($dumpTo == DUMP_DISPLAY || $dumpTo == DUMP_BOTH) {

        $return .= "\n\n\n"
            . '<pre class="debug">' . "\n"
            . '[' . $info[0]['file'] . ' line ' . $info[0]['line'] . ']' . "\n"
            . print_r($container, true) . "\n"
            . '</pre>' . "\n\n\n";

    }

    if ($dumpTo == DUMP_FILE) {

        if (defined('HA_SITE_ROOT')) {

            $path = HA_SITE_ROOT . '/Tmp';

        } else {

            $path = '/Internet/Apache/Tmp';

        }

        if (!file_exists($path)) {

            $return = "\n\n"
                . '<!-- haDump Error: Directory does not exist'
                . ' (' . $path . ') -->' . "\n";

        } else {

            $handle = fopen($path . '/haDump.txt', 'a');

            $line = '[' . $info[0]['file'] . ' line ' . $info[0]['line'] . ']';
            fwrite($handle, $line . "\n");
            fwrite($handle, print_r($container, true) . "\n");
            fwrite($handle, "\n\n\n");
            fclose($handle);

        }

    }

    return $return;

}

/**
 * Reads and decodes or encodes and writes a json data file.
 *
 *
 * @param string $dataFile The file to read from or written to
 * @param string $mode 'r' - read, or 'w' write
 * @param array  $data Array of data to write (required for 'w' mode)
 *
 * @return bool|mixed Returns an associative array or false on error
 */
function ha_json_data($dataFile='', $mode='', $data=array())
{

    if ($dataFile == '' || !preg_match('/^[R|W]$/i', $mode)) {
        return false;
    }

    $return = false;

    if (preg_match('/R/i', $mode)) {
        if (!file_exists($dataFile)) {
            return false;
        }

        $dataHandle = fopen($dataFile, 'r');
        if ($dataHandle) {
            $dataString = fread($dataHandle, filesize($dataFile));
            fclose($dataHandle);

            $return = json_decode($dataString, true);
        } else {
            return false;
        }
    } else {
        if (!is_array($data)) {
            return false;
        }

        if (file_exists($dataFile)) {
            if (!unlink($dataFile)) {
                return false;
            }
        }

        $dataHandle = fopen($dataFile, 'w');
        if ($dataHandle) {
            $dataString = json_encode($data);
            fwrite($dataHandle, $dataString);
            fclose($dataHandle);
        } else {
            return false;
        }

        if (!file_exists($dataFile)) {
            return false;
        }
    }

    return $return;
}

/**
 * Encode special characters in the given string to their HTML equivalent
 *
 * Also strips out backslashes (\)
 *
 * @param $rawValue
 *
 * @return string
 */
function specialEncode($rawValue)
{

    $return = str_replace(
        '\\',
        '',
        (str_replace('\'', '&#39', htmlspecialchars($rawValue)))
    );

    return $return;
}

/**
 * str_split for PHP versions less than 5.
 *
 * Works exactly as PHP 5+ str_split function
 *
 * @param string $input String to be split
 * @param int $length Length of returned chunks
 *
 * @return array|bool
 */
function ha_str_split($input, $length=1)
{

    if (!is_string($input)) {
        return false;
    }

    if (!is_numeric($length) || $length < 1) {
        return false;
    }

    $stringLength = strlen($input);
    $return = array();

    $i = 0;

    while ($i < $stringLength) {
        $value = NULL;

        for ($j = 0; $j < $length; $j += 1) {

            $value .= $input[$i];

            $i += 1;
        }

        $return[] = $value;
    }

    return $return;
}

function haFileSize ($file, $precision=0)
{
    $return = false;

    if (file_exists($file)) {
        /*
         * Get the size of the file in a friendly format.
         */
        $sizeUnits = array('bytes', 'KB', 'MB', 'GB');
        $unitIndex = 0;
        $fileSize = filesize($file);

        while ($fileSize >= 1024) {
            $fileSize = $fileSize / 1024;
            $unitIndex++;
        }

        $return = number_format($fileSize, $precision)
            . ' ' . $sizeUnits[$unitIndex];
    }

    return $return;
}


/**
 * Translates an HA time code to friendly text.
 *
 * The time code must be in the format: \d{1,12}[S|M|H|D]
 * Returns false if the code is not properly formatted.
 *
 * @param $code
 *
 * @return bool|string
 */
function haTimeCodeToString($code)
{

    if (!preg_match('/^(\d{1,12})(S|M|H|D)$/', $code, $matches)) {
        return false;
    }

    $return = $matches[1] . ' ';

    if ($matches[2] == 'S') {
        $return .= 'second';
    } elseif ($matches[2] == 'M') {
        $return .= 'minute';
    } elseif ($matches[2] == 'H') {
        $return .= 'hour';
    } elseif ($matches[2] == 'D') {
        $return .= 'day';
    }

    if ($matches[1] > 1) {
        $return .= 's';
    }

    return $return;
}







/**
 * Attempts to standardize the format of an input string against the defined
 * data type format.
 *
 * Returns the formatted data type if successful.  Returns a blank string if
 * the input string was not able to be formatted correctly.
 *
 * The Available formats are:
 *      DATA_PHONE: Phone number (ddd) ddd-dddd
 *      DATA_SSN: Social Security Number ddd-dd-dddd
 *      DATA_DATE: Date mm/dd/yyyy
 *
 * @param string $input The string to be formatted
 * @param string $format The format that should be applied to the input string
 *
 * @return string
 */
function haDataFormat($input, $format)
{

    $return = '';

    if ($format == 1) {

        /*
         * Phone Number: (nnn) nnn-nnnn
         */
        $pattern = '/^(\()?(\d{3})(\))?(\D)?(\d{3})(\D)?(\d{4})$/';
        if (preg_match($pattern, $input, $matches)) {
            $return = '(' . $matches[2] . ') ' . $matches[5]
                . '-' . $matches[7];
        }

    } elseif ($format == 2) {

        /*
         * Social Security Number: nnn-nn-nnnn
         */
        $pattern = '/^(\d{3})(\D)?(\d{2})(\D)?(\d{4})$/';
        if (preg_match($pattern, $input, $matches)) {
            $return = $matches[1] . '-' . $matches[3] . '-' . $matches[5];
        }

    } elseif ($format == 3) {

        /*
         * Date: mm/dd/yyyy
         */
        $pattern = '/^(\d{2})(\D)?(\d{2})(\D)?(\d{4})$/';
        if (preg_match($pattern, $input, $matches)) {
            $return = $matches[1] . '/' . $matches[3] . '/' . $matches[5];
        }

    }

    return $return;
}

/**
 * Strips single characters from the provided raw value
 *
 * @param string $rawValue : String to be processed
 * @param string $list     : List of characters to be stripped
 *
 * @return string
 */
function stripChars($rawValue, $list='"\\')
{

    $return = $rawValue;

    /*
     * Create an array of single characters from the characterList
     */
    $characters = preg_split('//', $list, -1, PREG_SPLIT_NO_EMPTY);

    /*
     * Loop through the characters and strip any occurrences from the raw
     * value.
     */
    foreach ($characters as $character) {
        $return = str_replace($character, '', $return);
    }

    return $return;
}

/**
 * If the php htmlspecialchars_decode function does not exist, create it
 */
if (!function_exists('htmlspecialchars_decode')) {

    function htmlspecialchars_decode($inputValue)
    {

        $encodeArray = get_html_translation_table(HTML_SPECIALCHARS);
        $returnValue = $inputValue;

        foreach ($encodeArray as $thisDecoded => $thisEncoded) {
            $returnValue = preg_replace(
                '/' . $thisEncoded . '/',
                $thisDecoded,
                $returnValue
            );
        }

        return ($returnValue);
    }
}

/**
 * Write data to a supplied HA encoded data file.
 *
 * Returns false if no file or data array is provided.
 *
 * @param string $file string Data file to be written
 * @param array $data array Data to be written to the file
 *
 * @return boolean|array
 */
function writeHADataFile($file, $data=array())
{

    if ($file == '') {
        return false;
    }

    if (sizeof($data) == 0) {
        return false;
    }

}

/**
 * Read an HA encoded data file and return an array of the data.
 *
 * HA encoded data files contain lines formatted as:
 *     fieldName[optional_designator][record_id]:value
 *     - The optional designator indicates a party or fine/cost value.  If it
 *       exists, the value will be saved in the 'party' or 'costs' container.
 *
 * Returns false if no file is provided or the file does not exist.
 *
 * @param string $file Data file to be read
 * @param bool $delete Should the data file be deleted after it's read
 *
 * @return boolean|array
 */
function readHADataFile($file, $delete=false)
{

    if ($file == '' || !file_exists($file)) {
        return false;
    }

    $dataLines = file($file);



    /*
     * If set to delete the file, do so now.
     */
    if ($delete) {
        unlink($file);
    }



    $return = array();

    foreach ($dataLines as $line) {
        //$pattern = '/^(\w+)(?:\[(\w{2})(\d+)\])?(\[(\d{1,8})\])?\:(.*)$/';
        $pattern = '/^(\w+)(?:\[([a-zA-Z]{2})(\d+)\])?(\[(\d{1,8})\])?\:(.*)$/';
        if (preg_match($pattern, trim($line), $matches)) {
            $key = $matches[1];
            $rowId = $matches[5];
            $value = $matches[6];
            $itemId = $matches[2] . $matches[3];

            /*
             * Party pattern
             */
            $pattern1 = '/^(ad|af|ao|ap|at|bi|bp|br|cn|co|da|dc|df|em|fi|gr|'
                . 'gu|pb|pe|pl|po|pr|pt|py|rl|tr|wd)$/i';

            /*
             * Fines/Costs pattern
             */
            $pattern2 = '/^(fc)$/i';

            /*
             * Authorization pattern
             */
            $pattern3 = '/^(au)$/i';

            /*
             * Program pattern
             */
            $pattern4 = '/^(pg)$/i';

            /*
             * H&A employee schedule entry pattern
             */
            $pattern5 = '/^(hs)$/i';

            /*
             * Case pattern
             */
            $pattern6 = '/^(cs)$/i';

            /*
             *  Warrant pattern
             */
            $pattern7 = '/^(wt)$/i';

            /*
             *  Activity pattern
             */
            $pattern8 = '/^(ay)$/i';

            /*
             * Hearing pattern
             */
            $pattern9 = '/^(hr)$/i';

            /*
             * Docket entry pattern
             */
            $pattern10 = '/^(do)$/i';

            /*
             * History / associated case pattern
             */
            $pattern11 = '/^(hi)$/i';

            /*
             * The existence of a row ID determines the depth of the main
             * array into which the value is to be inserted.
             */
            if ($rowId == '') {

                $main = &$return;

            } else {

                $main = &$return[$rowId];

            }

            if (preg_match($pattern1, $matches[2])) {

                $main['party'][$itemId][$key] = $value;

            } elseif (preg_match($pattern2, $matches[2])) {

                $main['costs'][$itemId][$key] = $value;

            } elseif (preg_match($pattern3, $matches[2])) {

                $main['authorization'][$key] = $value;

            } elseif (preg_match($pattern4, $matches[2])) {

                $main['program'][$itemId][$key] = $value;

            } elseif (preg_match($pattern5, $matches[2])) {

                $main['location'][$matches[3]] = $value;

            } elseif (preg_match($pattern6, $matches[2])) {

                $main['case'][$itemId][$key] = $value;

            } elseif (preg_match($pattern7, $matches[2])) {

                $main['warrant'][$itemId][$key] = $value;

            } elseif (preg_match($pattern8, $matches[2])) {

                $main['activity'][$itemId][$key] = $value;

            } elseif (preg_match($pattern9, $matches[2])) {

                $main['hearing'][$itemId][$key] = $value;

            } elseif (preg_match($pattern10, $matches[2])) {

                $main['docket'][$matches[3]][$key] = $value != '' ? $value : NULL;

            } elseif (preg_match($pattern11, $matches[2])) {

                $main['history'][$itemId][$key] = $value;

            } else {

                $main[$key] = $value;

            }

        }

    }

    return $return;
}






/**
 * Generates a random string of characters of a specified length. The
 * characters available for the composition of the string can be specified
 * by including any combination of the arguments RAND_ALPHA_UC, RAND_ALPHA_LC,
 * and RAND_NUMERIC.  If no character type arguments are supplied, then all
 * available character types (A-Z, a-z, 0-9) will be used.  Returns false
 * if the specified length is not an integer.
 *
 * @param number $length
 * @param string $typeA
 * @param string $typeB
 * @param string $typeC
 *
 * @return string
 */
function haRandString($length, $typeA='', $typeB='', $typeC='')
{

    /*
     * If the specified length is not numeric, return false.
     */
    if (!is_int($length)) {
        return false;
    }

    /*
     * Combine all the passed types into the typeString which will be searched
     * for the individual types when determining which characters to add to
     * the available characters list.
     */
    $typeString = $typeA . $typeB . $typeC;

    /*
     * Initiate the blank available characters string.
     */
    $characters = '';

    /*
     * If requested to, add the upper case alphabetic characters to the
     * available characters string.
     */
    if (strpos($typeString, '1') !== false || $typeString == '') {
        $characters .= 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    }

    /*
     * If requested to, add the lower case alphabetic characters to the
     * available characters string.
     */
    if (strpos($typeString, '2') !== false || $typeString == '') {
        $characters .= 'abcdefghijklmnopqrstuvwxyz';
    }

    /*
     * If requested to, add numbers to the available characters string.
     */
    if (strpos($typeString, '1') !== false || $typeString == '') {
        $characters .= '0123456789';
    }

    /*
     * Initiate the blank return string.
     */
    $return = '';

    /*
     * Build the return string of the requested length.
     */
    while (strlen($return) < $length) {
        $return .= $characters[mt_rand(0, strlen($characters) - 1)];
    }

    return $return;
}







/**
 * Get case information from the database for the supplied case information
 *
 * @param $casePrefix
 * @param $caseNumber
 * @param $caseSub
 * @param $caseFile
 * @param bool $orcInfo - Retrieve and return ORC information
 * @param bool $warrantInfo - Retrieve and return warrant information
 * @param bool $garnishmentInfo - Retrieve and return garnishment information
 * @param bool $victimInfo - Retrieve and return garnishment information
 *
 * @return array
 */
function getCaseInfo(
    $casePrefix,
    $caseNumber,
    $caseSub,
    $caseFile,
    $orcInfo = true,
    $warrantInfo = true,
    $garnishmentInfo = true,
    $victimInfo = false
) {

    $agencyType = $GLOBALS['agencyType'];

    /*
     * If the main key is not set or it's blank, generate it
     */
    if (!isset($GLOBALS['mainKey']) || $GLOBALS['mainKey'] == '') {
        $GLOBALS['mainKey'] = '';

        while (strlen($GLOBALS['mainKey']) < 20) {
            $GLOBALS['mainKey'] .= rand(0, 9);
        }
    }

    $reportInfoArray['MC']['CR'][0] = array(
        'file' => 'mccrim',
        'index' => 'A',
    );
    $reportInfoArray['MC']['TR'][0] = array(
        'file' => 'mctraf',
        'index' => 'A',
    );
    $reportInfoArray['MC']['CV'][1] = array(
        'file' => 'mccivil',
        'index' => 'A',
    );
    $reportInfoArray['MC']['CV'][2] = array(
        'file' => 'mccivil2',
        'index' => 'A',
    );
    $reportInfoArray['MC']['SM'][1] = array(
        'file' => 'mcsmcl',
        'index' => 'A',
    );
    $reportInfoArray['MC']['SM'][2] = array(
        'file' => 'mcsmcl2',
        'index' => 'A',
    );
    $reportInfoArray['CP']['CA'][0] = array(
        'file' => 'cpappeal',
        'index' => 'A',
    );
    $reportInfoArray['CP']['CR'][0] = array(
        'file' => 'cpcri',
        'index' => 'A',
    );
    $reportInfoArray['CP']['CV'][0] = array(
        'file' => 'cpcivil',
        'index' => 'A',
    );
    $reportInfoArray['CP']['DR'][0] = array(
        'file' => 'cpdr',
        'index' => 'A',
    );
    $reportInfoArray['CP']['JL'][0] = array(
        'file' => 'cpjl',
        'index' => 'A',
    );
    $reportInfoArray['CP']['MI'][0] = array(
        'file' => 'cpmifile',
        'index' => 'A',
    );
    $reportInfoArray['JU']['JD'][0] = array(
        'file' => 'juapp',
        'index' => 'A',
    );
    $reportInfoArray['PR']['PB'][0] = array(
        'file' => 'prbbirth',
        'index' => 'X',
    );
    $reportInfoArray['PR']['PC'][0] = array(
        'file' => 'prbcivil',
        'index' => 'B',
    );
    $reportInfoArray['PR']['PD'][0] = array(
        'file' => 'prbdeath',
        'index' => 'X',
    );
    $reportInfoArray['PR']['PE'][0] = array(
        'file' => 'prbest',
        'index' => 'B',
    );
    $reportInfoArray['PR']['PG'][0] = array(
        'file' => 'prbguard',
        'index' => 'B',
    );
    $reportInfoArray['PR']['PM'][0] = array(
        'file' => 'prbmisc',
        'index' => 'C',
    );
    $reportInfoArray['PR']['PR'][0] = array(
        'file' => 'prbmarr',
        'index' => 'A',
    );
    $reportInfoArray['PR']['PT'][0] = array(
        'file' => 'prbtrust',
        'index' => 'B',
    );
    $reportInfoArray['CA']['AC'][0] = array(
        'file' => 'ctappeal',
        'index' => 'A',
    );

    /*
     * file ID 3 for MC SM is the same as the file for MC CV
     */
    $reportInfoArray['MC']['SM'][3]
        = $reportInfoArray['MC']['CV'][$GLOBALS['siteInfo']['cmsTableMCCV']];

    $outputFile = $GLOBALS['siteInfo']['tempPath'] . '/CaseLook/'
        . $GLOBALS['mainKey'] . '.ci.trf';

    $fileId = 0;

    if (isset($GLOBALS['siteInfo']['cmsTable' . $agencyType . $caseFile])) {
        $fileId = $GLOBALS['siteInfo']['cmsTable' . $agencyType . $caseFile];
    }

    $commandString = ''
        . 'PFDIR="' . $GLOBALS['siteInfo']['fpDir1'] . '";export PFDIR;'
        . 'PFTERM=ansi;export PFTERM;'
        . 'CASEPRE="' . $casePrefix . '";export CASEPRE;'
        . 'CASENUM="' . $caseNumber . '";export CASENUM;'
        . 'CASESUB="' . $caseSub . '";export CASESUB;'
        . 'OUTFILE="' . $outputFile . '";export OUTFILE;'
        . $GLOBALS['siteInfo']['fpDir2'] . '/fp/Wrreport'
        . ' ' . $reportInfoArray[$agencyType][$caseFile][$fileId]['file']
        . ' -fp web.case.c'
        . ' -v web.case.s'
        . ' -y web.auto';

    if (isset($GLOBALS['siteInfo']['rreportRO']) && $GLOBALS['siteInfo']['rreportRO']) {
        $commandString .= ' -ro';
    }

    $commandString .= ''
        . ' -a'
        . ' -i' . $reportInfoArray[$agencyType][$caseFile][$fileId]['index']
        . ' -u'
        . ' 1>/dev/null 2>/dev/null';
//    print haDump('DBMODE="1";export DBMODE;' . $commandString, DUMP_DISPLAY);

    exec($commandString);

    $returnInfo = array(
        'caseInfo' => array('caseFile' => $caseFile),
        'sectionInfo' => array(),
        'warrantInfo' => array(),
        'garnishmentInfo' => array(),
        'serviceInfo' => array(),
        'victimInfo' => array(),
    );

    if (file_exists($outputFile)) {
        $dataArray = file($outputFile);

        /*
         * Remove the output file from the server
         */
        unlink($outputFile);

        foreach ($dataArray as $dataLine) {
            $pattern = '/^(\w+)(?:\[(\w{2})(\d+)\])?\:(.*)$/';
            if (preg_match($pattern, trim($dataLine), $matches)) {
                $pattern1 = '/^(df|pl|co|da|pr|dc|fi|wd|gu|cn|ap|br|gr|tr|po)$/i';
                $pattern2 = '/^(fc)$/i';
                $pattern3 = '/^(hi)$/i';
                $pattern4 = '/^(ch)$/i';
                if (preg_match($pattern1, $matches[2])) {
                    $returnInfo['caseInfo']['party'][$matches[2] . $matches[3]]
                    [$matches[1]] = $matches[4];
                } elseif (preg_match($pattern2, $matches[2])) {
                    $returnInfo['caseInfo']['costs'][$matches[2] . $matches[3]]
                    [$matches[1]] = $matches[4];
                } elseif (preg_match($pattern3, $matches[2])) {
                    $returnInfo['caseInfo']['history'][$matches[2] . $matches[3]]
                    [$matches[1]] = $matches[4];
                } elseif (preg_match($pattern4, $matches[2])) {
                    $returnInfo['caseInfo']['charges'][$matches[2] . $matches[3]]
                    [$matches[1]] = $matches[4];
                } else {
                    $returnInfo['caseInfo'][$matches[1]] = $matches[4];
                }
            }
        }

        /*
         * Insert the complete raw data array into the return array
         */
        $returnInfo['rawData']['caseInfo'] = $dataArray;

        /*
         * If the section number is valid, run a report to get ORC
         * information
         */
        if ($orcInfo
            && isset($returnInfo['caseInfo']['orcOk'])
            && $returnInfo['caseInfo']['orcOk'] == 'Y'
            && isset($GLOBALS['config']['useOrcLinks'])
            && $GLOBALS['config']['useOrcLinks']
        ) {
            /*
             * Specify the location for the section information file
             */
            $outputFile = $GLOBALS['siteInfo']['tempPath'] . '/CaseLook/'
                . $GLOBALS['mainKey'] . '.oi.trf';

            /*
             * Build the report command
             */
            $commandString = ''
                . 'PFDIR="' . $GLOBALS['siteInfo']['fpDir1'] . '";export PFDIR;'
                . 'PFTERM=ansi;export PFTERM;'
                . 'SECTION_NUMBER="'
                . $returnInfo['caseInfo']['violationSection'] . '"'
                . ';export SECTION_NUMBER;'
                . 'OUTFILE="' . $outputFile . '";export OUTFILE;'
                . $GLOBALS['siteInfo']['fpDir2'] . '/fp/Wrreport'
                . ' mcorc'
                . ' -fp web.section.c'
                . ' -v web.section.s'
                . ' -y web.auto';

            if (isset($GLOBALS['siteInfo']['rreportRO']) && $GLOBALS['siteInfo']['rreportRO']) {
                $commandString .= ' -ro';
            }

            $commandString .= ''
                . ' -a'
                . ' -iA'
                . ' -u'
                . ' 1>/dev/null 2>/dev/null';

            if ($GLOBALS['fromHA'] && $GLOBALS['showDebug']) {
                print "\n\n" . '<!--DBMODE="1";export DBMODE;'
                    . $commandString . '-->' . "\n\n";
            }

            exec($commandString);

            if (file_exists($outputFile)) {
                $dataArray = file($outputFile);

                /*
                 * Remove the output file from the server
                 */
                unlink($outputFile);

                foreach ($dataArray as $dataLine) {
                    $pattern = '/^(\w+)\[(\d{1,8})\]\:(.*)$/';
                    if (preg_match($pattern, trim($dataLine), $matches)) {
                        $returnInfo['sectionInfo'][$matches[2]][$matches[1]]
                            = $matches[3];
                    }
                }

                /*
                 * Insert the complete raw data array into the return array
                 */
                $returnInfo['rawData']['sectionInfo'] = $dataArray;
            }
        }

        /*
         * If there are warrants on this case, run a report to get
         * warrant information
         */
        if ($warrantInfo
            && isset($returnInfo['caseInfo']['warrantOk'])
            && $returnInfo['caseInfo']['warrantOk'] == 'Y'
            && isset($GLOBALS['config']['showWarrants'])
            && $GLOBALS['config']['showWarrants']
        ) {
            $selectTypes = array('C', 'S');
            foreach ($selectTypes as $thisType) {
                if ($thisType == 'S'
                    && $returnInfo['caseInfo']['party']['df1']['ssn'] == ''
                ) {
                    continue;
                }

                /*
                 * Specify the location for the section information file
                 */
                $outputFile = $GLOBALS['siteInfo']['tempPath'] . '/CaseLook/'
                    . $GLOBALS['mainKey'] . '.wi.trf';

                /*
                 * Build the report command
                 */
                $commandString = ''
                    . 'PFDIR="' . $GLOBALS['siteInfo']['fpDir1'] . '"'
                    . ';export PFDIR;'
                    . 'PFTERM=ansi;export PFTERM;'
                    . 'CASE_NUMBER="' . $casePrefix . $caseNumber . $caseSub
                    . '"'
                    . ';export CASE_NUMBER;'
                    . 'SS_NUMBER="'
                    . $returnInfo['caseInfo']['party']['df1']['ssn'] . '"'
                    . ';export SS_NUMBER;'
                    . 'SELECT_BY="' . $thisType . '";export SELECT_BY;'
                    . 'OUTFILE="' . $outputFile . '";export OUTFILE;'
                    . $GLOBALS['siteInfo']['fpDir2'] . '/fp/Wrreport'
                    . ' mcwar'
                    . ' -fp web.warrant.c'
                    . ' -v web.warrant.s'
                    . ' -y web.auto';

                if (isset($GLOBALS['siteInfo']['rreportRO']) && $GLOBALS['siteInfo']['rreportRO']) {
                    $commandString .= ' -ro';
                }

                $commandString .= ''
                    . ' -a';

                if ($thisType == 'C') {
                    $commandString .= ' -iA';
                } else {
                    $commandString .= ' -iC';
                }

                $commandString .= ' -u'
                    . ' 1>/dev/null 2>/dev/null';

                if ($GLOBALS['fromHA'] && $GLOBALS['showDebug']) {
                    print "\n\n" . '<!--DBMODE="1";export DBMODE;'
                        . $commandString . '-->' . "\n\n";
                }

                exec($commandString);

                if (file_exists($outputFile)) {
                    $dataArray = file($outputFile);

                    /*
                     * Remove the output file from the server
                     */
                    unlink($outputFile);

                    foreach ($dataArray as $dataLine) {
                        $pattern = '/^(\w+)\[(\d{1,8})\]\:(.*)$/';
                        if (preg_match($pattern, trim($dataLine), $matches)) {
                            $returnInfo['warrantInfo'][$matches[2]][$matches[1]]
                                = $matches[3];
                        }
                    }

                    /*
                     * Insert the complete raw data array into the return array
                     */
                    $returnInfo['rawData']['warrantInfo'] = $dataArray;
                }
            }
        }

        /*
         * If the garnishment link is valid, run a report to get
         * garnishment information
         */
        if ($garnishmentInfo
            && isset($returnInfo['caseInfo']['garnishmentOk'])
            && $returnInfo['caseInfo']['garnishmentOk'] == 'Y'
            && isset($GLOBALS['config']['showGarnishments'])
            && $GLOBALS['config']['showGarnishments']
        ) {
            /*
             * Specify the location for the section information file
             */
            $outputFile = $GLOBALS['siteInfo']['tempPath'] . '/CaseLook/'
                . $GLOBALS['mainKey'] . '.gi.trf';

            /*
             * Build the report command
             */
            $commandString = ''
                . 'PFDIR="' . $GLOBALS['siteInfo']['fpDir1'] . '";export PFDIR;'
                . 'PFTERM=ansi;export PFTERM;'
                . 'CASE_FULL="' . $casePrefix . $caseNumber . $caseSub . '"'
                . ';export CASE_FULL;'
                . 'OUTFILE="' . $outputFile . '";export OUTFILE;'
                . $GLOBALS['siteInfo']['fpDir2'] . '/fp/Wrreport'
                . ' mcgarn'
                . ' -fp web.garnish.c'
                . ' -v web.garnish.s'
                . ' -y web.auto';

            if (isset($GLOBALS['siteInfo']['rreportRO']) && $GLOBALS['siteInfo']['rreportRO']) {
                $commandString .= ' -ro';
            }

            $commandString .= ''
                . ' -a'
                . ' -iA'
                . ' -u'
                . ' 1>/dev/null 2>/dev/null';

            if ($GLOBALS['fromHA'] && $GLOBALS['showDebug']) {
                print "\n\n" . '<!--DBMODE="1";export DBMODE;'
                    . $commandString . '-->' . "\n\n";
            }

            exec($commandString);

            if (file_exists($outputFile)) {
                $dataArray = file($outputFile);

                /*
                 * Remove the output file from the server
                 */
                unlink($outputFile);

                foreach ($dataArray as $dataLine) {
                    $pattern = '/^(\w+)\[(\d{1,8})\]\:(.*)$/';
                    if (preg_match($pattern, trim($dataLine), $matches)) {
                        $returnInfo['garnishmentInfo'][$matches[2]][$matches[1]]
                            = $matches[3];
                    }
                }

                /*
                 * Insert the complete raw data array into the return array
                 */
                $returnInfo['rawData']['garnishmentInfo'] = $dataArray;
            }
        }

        /*
         * Check the database for victim information
         */
        if ($victimInfo
            && $agencyType == 'MC'
            && ($caseFile == 'TR' || $caseFile == 'CR')
        ) {
            /*
             * Specify the location for the section information file
             */
            $outputFile = $GLOBALS['siteInfo']['tempPath'] . '/CaseLook/'
                . $GLOBALS['mainKey'] . '.vi.trf';

            /*
             * Build the report command
             */
            $commandString = ''
                . 'PFDIR="' . $GLOBALS['siteInfo']['fpDir1'] . '";export PFDIR;'
                . 'PFTERM=ansi;export PFTERM;'
                . 'CASE_FULL="' . $casePrefix . $caseNumber . $caseSub . '"'
                . ';export CASE_FULL;'
                . 'OUTFILE="' . $outputFile . '";export OUTFILE;'
                . $GLOBALS['siteInfo']['fpDir2'] . '/fp/Wrreport'
                . ' mcvictim'
                . ' -fp web.victim.c'
                . ' -v web.victim.s'
                . ' -y web.auto';

            if (isset($GLOBALS['siteInfo']['rreportRO']) && $GLOBALS['siteInfo']['rreportRO']) {
                $commandString .= ' -ro';
            }

            $commandString .= ''
                . ' -a'
                . ' -iA'
                . ' -u'
                . ' 1>/dev/null 2>/dev/null';

            if ($GLOBALS['fromHA'] && $GLOBALS['showDebug']) {
                print "\n\n" . '<!--DBMODE="1";export DBMODE;'
                    . $commandString . '-->' . "\n\n";
            }

            exec($commandString);

            if (file_exists($outputFile)) {
                $dataArray = file($outputFile);

                /*
                 * Remove the output file from the server
                 */
                unlink($outputFile);

                foreach ($dataArray as $dataLine) {
                    $pattern = '/^(\w+)\[(\d{1,8})\]\:(.*)$/';
                    if (preg_match($pattern, trim($dataLine), $matches)) {
                        $returnInfo['victimInfo'][$matches[2]][$matches[1]]
                            = $matches[3];
                    }
                }

                /*
                 * Insert the complete raw data array into the return array
                 */
                $returnInfo['rawData']['victimInfo'] = $dataArray;
            }
        }

        /*
         * Check the database for service information
         */
        if (isset($GLOBALS['config']['showService'])
            && $GLOBALS['config']['showService']
            && ($agencyType == 'MC' || $agencyType == 'CP')
        ) {
            /*
             * Specify the location for the service information file
             */
            $outputFile = $GLOBALS['siteInfo']['tempPath'] . '/CaseLook/'
                . $GLOBALS['mainKey'] . '.si.trf';

            /*
             * Build the report command
             */
            $commandString = ''
                . 'PFDIR="' . $GLOBALS['siteInfo']['fpDir1'] . '";export PFDIR;'
                . 'PFTERM=ansi;export PFTERM;'
                . 'CASE_PRE="' . $casePrefix . '";export CASE_PRE;'
                . 'CASE_NUM="' . $caseNumber . '";export CASE_NUM;'
                . 'CASE_SUB="' . $caseSub . '";export CASE_SUB;'
                . 'OUTFILE="' . $outputFile . '";export OUTFILE;'
                . $GLOBALS['siteInfo']['fpDir2'] . '/fp/Wrreport';

            if ($agencyType == 'MC') {
                $commandString .= ' mcsvc';
            } elseif ($agencyType == 'CP') {
                $commandString .= ' cpsvc';
            }

            $commandString .= ''
                . ' -fp web.list.c'
                . ' -v web.list.s'
                . ' -y web.auto';

            if (isset($GLOBALS['siteInfo']['rreportRO']) && $GLOBALS['siteInfo']['rreportRO']) {
                $commandString .= ' -ro';
            }

            $commandString .= ''
                . ' -a'
                . ' -iA'
                . ' -u'
                . ' 1>/dev/null 2>/dev/null';

            if ($GLOBALS['fromHA'] && $GLOBALS['showDebug']) {
                print "\n\n" . '<!--DBMODE="1";export DBMODE;'
                    . $commandString . '-->' . "\n\n";
            }

            exec($commandString);

            if (file_exists($outputFile)) {
                $dataArray = file($outputFile);

                /*
                 * Remove the output file from the server
                 */
                unlink($outputFile);

                foreach ($dataArray as $dataLine) {
                    $pattern = '/^(\w+)\[(\d{1,8})\]\:(.*)$/';
                    if (preg_match($pattern, trim($dataLine), $matches)) {
                        $returnInfo['serviceInfo'][$matches[2]][$matches[1]]
                            = $matches[3];
                    }
                }

                /*
                 * Insert the complete raw data array into the return array
                 */
                $returnInfo['rawData']['serviceInfo'] = $dataArray;
            }
        }
    }

    return $returnInfo;
}

function getDocketInfo($casePrefix, $caseNumber, $caseSub, $caseFile)
{

    $agencyType = $GLOBALS['agencyType'];

    /*
     * If the main key is not set or it's blank, generate it
     */
    if (!$GLOBALS['mainKey'] || $GLOBALS['mainKey'] == '') {
        $GLOBALS['mainKey'] = '';

        while (strlen($GLOBALS['mainKey'] < 20)) {
            $GLOBALS['mainKey'] .= rand(0, 9);
        }
    }

    $reportInfoArray['MC']['CR'][0] = array(
        'file' => 'mccrje',
        'index' => 'B',
    );
    $reportInfoArray['MC']['TR'][0] = array(
        'file' => 'mctrje',
        'index' => 'B',
    );
    $reportInfoArray['MC']['CV'][1] = array(
        'file' => 'mccvje',
        'index' => 'B',
    );
    $reportInfoArray['MC']['CV'][2] = array(
        'file' => 'mccvje',
        'index' => 'B',
    );
    $reportInfoArray['MC']['SM'][1] = array(
        'file' => 'mcsmje',
        'index' => 'B',
    );
    $reportInfoArray['MC']['SM'][2] = array(
        'file' => 'mcsmje',
        'index' => 'B',
    );
    $reportInfoArray['CP']['CA'][0] = array(
        'file' => 'cpapje',
        'index' => 'B',
    );
    $reportInfoArray['CP']['CR'][0] = array(
        'file' => 'cpcrje',
        'index' => 'B',
    );
    $reportInfoArray['CP']['CV'][0] = array(
        'file' => 'cpcvje',
        'index' => 'B',
    );
    $reportInfoArray['CP']['DR'][0] = array(
        'file' => 'cpdrje',
        'index' => 'B',
    );
    $reportInfoArray['CP']['JL'][0] = array(
        'file' => 'cpjlje',
        'index' => 'B',
    );
    $reportInfoArray['CP']['MI'][0] = array(
        'file' => 'cpmije',
        'index' => 'B',
    );
    $reportInfoArray['PR']['PC'][0] = array(
        'file' => 'prbcidoc',
        'index' => 'C',
    );
    $reportInfoArray['PR']['PE'][0] = array(
        'file' => 'prbesdoc',
        'index' => 'C',
    );
    $reportInfoArray['PR']['PG'][0] = array(
        'file' => 'prbgudoc',
        'index' => 'C',
    );
    $reportInfoArray['PR']['PM'][0] = array(
        'file' => 'prbmidoc',
        'index' => 'C',
    );
    $reportInfoArray['PR']['PT'][0] = array(
        'file' => 'prbtrdoc',
        'index' => 'C',
    );
    $reportInfoArray['PR']['PR'][0] = array(
        'file' => 'prbmadoc',
        'index' => 'C',
    );
    $reportInfoArray['JU']['JD'][0] = array(
        'file' => 'juapje',
        'index' => 'A',
    );

    /*
     * file ID 3 for MC SM is the same as the file for MC CV
     */
    $reportInfoArray['MC']['SM'][3]
        = $reportInfoArray['MC']['CV'][$GLOBALS['siteInfo']['cmsTableMCCV']];

    $outputFile = $GLOBALS['siteInfo']['tempPath'] . '/CaseLook/'
        . $GLOBALS['mainKey'] . '.di.trf';

    /*
     * If the output file already exists, delete it
     */
    if (file_exists($outputFile)) {
        unlink($outputFile);
    }

    $fileId = 0;

    if (isset($GLOBALS['siteInfo']['cmsTable' . $agencyType . $caseFile])) {
        $fileId = $GLOBALS['siteInfo']['cmsTable' . $agencyType . $caseFile];
    }

    $commandString = ''
        . 'PFDIR="' . $GLOBALS['siteInfo']['fpDir1'] . '";export PFDIR;'
        . 'PFTERM=ansi;export PFTERM;'
        . 'CASEPRE="' . $casePrefix . '";export CASEPRE;'
        . 'CASENUM="' . $caseNumber . '";export CASENUM;'
        . 'CASESUB="' . $caseSub . '";export CASESUB;'
        . 'MCCVFILE="' . $GLOBALS['siteInfo']['cmsTableMCCV'] . '";'
        . 'export MCCVFILE;'
        . 'MCSMFILE="' . $GLOBALS['siteInfo']['cmsTableMCSM'] . '";'
        . 'export MCSMFILE;'
        . 'OUTFILE="' . $outputFile . '";export OUTFILE;'
        . 'FILEID="' . $fileId . '";export FILEID;'
        . $GLOBALS['siteInfo']['fpDir2'] . '/fp/Wrreport'
        . ' ' . $reportInfoArray[$agencyType][$caseFile][$fileId]['file']
        . ' -fp web.docket.c'
        . ' -v web.docket.s'
        . ' -y web.auto';

    if (isset($GLOBALS['siteInfo']['rreportRO']) && $GLOBALS['siteInfo']['rreportRO']) {
        $commandString .= ' -ro';
    }

    $commandString .= ''
        . ' -a'
        . ' -i' . $reportInfoArray[$agencyType][$caseFile][$fileId]['index']
        . ' -u'
        . ' 1>/dev/null 2>/dev/null';

    if (isset($GLOBALS['fromHA'])
        && $GLOBALS['fromHA']
        && $GLOBALS['showDebug']
    ) {
        print "\n\n" . '<!--DBMODE="1";export DBMODE;'
            . $commandString . '-->' . "\n\n";
    }

    exec($commandString);

    /*
     * Create the return info array with some default values
     */
    $returnInfo = array(
        'caseInfo' => array(
            'casePrefix' => $casePrefix,
            'caseNumber' => $caseNumber,
            'caseSub' => $caseSub,
            'caseFile' => $caseFile,
        ),
        'docketInfo' => array(
            'entry' => array(),
        ),
    );

    if (file_exists($outputFile)) {
        $dataArray = file($outputFile);

        foreach ($dataArray as $dataLine) {
            $pattern = '/^(\w+)(?:\[(\d{1,8})\])?\:(.*)$/';
            if (preg_match($pattern, trim($dataLine), $matches)) {
                if ($matches[2] != '') {
                    $returnInfo['docketInfo']['entry'][$matches[2]][$matches[1]]
                        = $matches[3];
                } else {
                    $returnInfo['docketInfo'][$matches[1]] = $matches[3];
                }
            }
        }

        /*
         * Insert the complete raw data array into the return array
         */
        $returnInfo['rawData']['docketInfo'] = $dataArray;

        /*
         * If the case number is valid, run a report to get case information
         */
        if (isset($returnInfo['docketInfo']['caseOk'])
            && $returnInfo['docketInfo']['caseOk'] == 'Y'
        ) {
            /*
             * Call the function to retrieve the case information from
             * the database
             */
            $caseData = getCaseInfo(
                $casePrefix,
                $caseNumber,
                $caseSub,
                $caseFile
            );

            $returnInfo['caseInfo'] = $caseData['caseInfo'];

            /*
             * Insert the complete raw data array into the return array
             */
            $returnInfo['rawData']['caseInfo'] =
                $caseData['rawData']['caseInfo'];
        }
    }

    if ($GLOBALS['fromHA'] && $GLOBALS['showDebug']) {
        print "\n\n" . '<!--';print_r($returnInfo);print '-->' . "\n\n";
    }

    return ($returnInfo);
}

/**
 * Returns a list of attorneys or a single attorney
 *
 *
 * @param string $sort Sort direction (ASC or DESC)
 * @param string $code HA Attorney Code of desired attorney
 * @param string $id State ID of desired attorney
 *
 * @return array
 */
function getAttorneyInfo($sort='ASC', $code='', $id='')
{

    $return = array();

    $agencyType = $GLOBALS['siteInfo']['agencyType'];
    $tempPath = $GLOBALS['siteInfo']['tempPath'];

    /*
     * Populate the report information array for each agency type
     */
    $reportInfo['MC'] = array(
        'file' => 'mcatty',
        'index' => 'A',
    );

    /*
     * Generate a 40 character temp ID
     */
    $tempId = '';

    while (strlen($tempId) < 40) {
        $tempId .= mt_rand(0, 9);
    }

    /*
     * Specify the output file location
     */
    $outputFile = $tempPath . '/CaseLook/' . $tempId . '.al.cdat';

    /*
     * Build the command line to run the report
     */
    $commandString = ''
        . 'PFDIR="' . $GLOBALS['siteInfo']['fpDir1'] . '";export PFDIR;'
        . 'PFTERM=ansi;export PFTERM;'
        . 'ATTORNEY_CODE="' . $code . '";export ATTORNEY_CODE;'
        . 'ATTORNEY_ID="' . $id . '";export ATTORNEY_ID;'
        . 'OUTFILE="' . $outputFile . '";export OUTFILE;'
        . $GLOBALS['siteInfo']['fpDir2'] . '/fp/Wrreport'
        . ' ' . $reportInfo[$agencyType]['file']
        . ' -fp web.list.c';

    if ($code != '' || $id != '') {
        $commandString .= ' -v web.list.s';
    }

    $commandString .= ''
        . ' -y web.auto';

    if (isset($GLOBALS['siteInfo']['rreportRO']) && $GLOBALS['siteInfo']['rreportRO']) {
        $commandString .= ' -ro';
    }

    $commandString .= ''
        . ' -a'
        . ' -i' . $reportInfo[$agencyType]['index']
        . ' -u'
        . ' 1>/dev/null 2>/dev/null';

    if ($GLOBALS['fromHA'] && $GLOBALS['showDebug']) {
        print '<!-- DBMODE="1";export DBMODE;' . $commandString . ' -->' . "\n";
    }

    exec($commandString);

    if (file_exists($outputFile)) {
        $data = file($outputFile);

        foreach ($data as $line) {
            $pattern = '/^(\w+)\[(\d{1,8})\]\:(.*)/';
            if (preg_match($pattern, trim($line), $matches)) {
                $return[$matches[2]][$matches[1]] = $matches[3];
            }

            /*
            list($key, $value) = explode(
                ':', trim($line), 2
            );

            if ($key != '') {
                $pattern = '/^(\w+)\[(\d{1,8})\]$/';
                preg_match($pattern, $key, $keyElements);

                if ($value != '') {
                    $return[$keyElements[2]][$keyElements[1]] = $value;
                }
            }
            */
        }
    }

    /*
     * Sort the attorney array
     */
    foreach ($return as $key => $row) {
        $fullName[$key] = $row['name1'];
    }

    if ($sort == 'ASC') {
        array_multisort($fullName, SORT_ASC, $return);
    } elseif ($sort == 'DESC') {
        array_multisort($fullName, SORT_DESC, $return);
    }

    /*
     * If the output file exists, delete it from the server
     */
    if (file_exists($outputFile)) {
        unlink($outputFile);
    }

    return $return;
}


/*
 * TODO: This function is not complete.
 */
/**
 * Returns a list of officials or a single official
 *
 *
 * @param string $type The official type (JDG or PRB)
 * @param string $sort Sort direction (ASC or DESC)
 * @param string $initials Official's initials
 *
 * @return array
 */
function getOfficialInfo($type='JDG', $sort='ASC', $initials='')
{

    $agencyType = $GLOBALS['siteInfo']['agencyType'];
    $tempPath = $GLOBALS['siteInfo']['tempPath'];


    /*
     * If the type is not valid, do not continue.
     */
    if (!preg_match('/^JDG|PRB$/', $type)) {

        return array();

    }


    /*
     * Determine the report details based on the requested type and the
     * agency's configuration.
     * TODO: Streamline this conditional statement
     */
//    if ($type == 'JDG') {
//        if ($agencyType == 'MC') {
//            if ($GLOBALS['siteInfo']['cmsTableMCHR'] == 1) {
//                /*
//                 * TODO: Need to get do filePro programming for this
//                 */
//                $report = array('file' => 'mccontrl', 'index' => 'A');
//            } elseif ($GLOBALS['siteInfo']['cmsTableMCHR'] == 2) {
//                $report = array('file' => 'Ch_judge', 'index' => 'A');
//            }
//        } elseif ($agencyType == 'JU'
//            || $agencyType == 'PR'
//            || $agencyType == 'CP'
//            || $agencyType == 'AP'
//        ) {
//            $report = array('file' => 'Ch_judge', 'index' => 'A');
//        }
//    } else {
//        if ($agencyType == 'MC') {
//            /*
//             * TODO: Need to get do filePro programming for this
//             */
//            $report = array('file' => 'apcontrl', 'index' => 'A');
//        }
//    }

    if ($type == 'JDG') {
        if ($agencyType == 'MC') {
            if ($GLOBALS['siteInfo']['cmsTableMCHR'] == 1) {
                $report = array('file' => 'mccontrl', 'index' => 'A');
            } elseif ($GLOBALS['siteInfo']['cmsTableMCHR'] == 2) {
                $report = array('file' => 'Ch_judge', 'index' => 'A');
            }
        } elseif ($agencyType == 'JU'
            || $agencyType == 'PR'
            || $agencyType == 'CP') {
            $report = array('file' => 'Ch_judge', 'index' => 'A');
            //       } elseif ($agencyType == 'AP') {
//            $report = array('file' => 'apcontrl', 'index' => 'A');
        }
    } elseif ($type == 'PRB' && $agencyType == 'JP') {
        $report = array('file' => 'jpoffice', 'index' => 'A');
    } else {
        $report = array('file' => 'apcontrl', 'index' => 'A');
    }

    /*
     * Don't continue if the report information wasn't set.
     */
    if (!isset($report)) {

        return array();

    }

    /*
     * Generate a 40 character temp ID
     */
    $tempId = '';

    while (strlen($tempId) < 40) {
        $tempId .= mt_rand(0, 9);
    }

    /*
     * Specify the output file location
     */
    $outputFile = $tempPath . '/CaseLook/' . $tempId . '.ol.trf';

    /*
     * Build the command line to run the report
     */
    $commandString = ''
        . 'PFDIR="' . $GLOBALS['siteInfo']['fpDir1'] . '";export PFDIR;'
        . 'PFTERM=ansi;export PFTERM;'
        . 'CL_SEARCH_TYPE="official";export CL_SEARCH_TYPE;'
        . 'CL_INFO_TYPE="officer";export CL_INFO_TYPE;'
        . 'CL_INITIALS="' . $initials . '";export CL_INITIALS;'
        . 'OUTFILE="' . $outputFile . '";export OUTFILE;'
        . $GLOBALS['siteInfo']['fpDir2'] . '/fp/Wrreport'
        . ' ' . $report['file']
        . ' -fp web.list.c'
        . ' -v web.list.s'
        . ' -y web.auto';

    if (isset($GLOBALS['siteInfo']['rreportRO']) && $GLOBALS['siteInfo']['rreportRO']) {
        $commandString .= ' -ro';
    }

    $commandString .= ''
        . ' -a'
        . ' -i' . $report['index']
        . ' -u'
        . ' 1>/dev/null 2>/dev/null';

    if ($GLOBALS['fromHA'] && $GLOBALS['showDebug']) {
        print haDump('DBMODE="1";export DBMODE;' . $commandString);
    }

    exec($commandString);

    $return = readHADataFile($outputFile, true);

    if ($return) {
        /*
         * Sort the official array
         */
        foreach ($return as $key => $row) {
            $fullName[$key] = $row['name1'];
        }

        if ($sort == 'ASC') {
            array_multisort($fullName, SORT_ASC, $return);
        } elseif ($sort == 'DESC') {
            array_multisort($fullName, SORT_DESC, $return);
        }
    }

    return $return;
}

/**
 * Returns date segment options for a <select> list
 *
 * @param $selectValue
 * @param $dateType
 * @param $offsetLow
 * @param $offsetHigh
 * @param $sortDirection
 *
 * @return string
 */
function showDateOptions(
    $selectValue,
    $dateType,
    $offsetLow,
    $offsetHigh,
    $sortDirection='A'
) {

    $return = '';

    /*
     * Set the default sort direction
     */
    if ($sortDirection != 'D') {
        $sortDirection = 'A';
    }

    /*
     * Build a Month abbreviation array
     */
    $monthNames = array(
        'Jan',
        'Feb',
        'Mar',
        'Apr',
        'May',
        'Jun',
        'Jul',
        'Aug',
        'Sep',
        'Oct',
        'Nov',
        'Dec',
    );

    if ($dateType == 'M') {
        $lowValue = 1;
        $highValue = 12;
        $blankLabel = 'Month';
    } else {
        if ($dateType == 'D') {
            $lowValue = 1;
            $highValue = 31;
            $blankLabel = 'Day';
        } else {
            if (preg_match('/^\d{4}$/', $offsetLow)) {
                $lowValue = $offsetLow;
            } elseif (preg_match('/^\-?\d{1,3}$/', $offsetLow)) {
                $lowValue = date('Y') + $offsetLow;
            } else {
                $lowValue = date('Y') - 20;
            }

            if (preg_match('/^\d{4}$/', $offsetHigh)) {
                $highValue = $offsetHigh;
            } elseif (preg_match('/^\-?\d{1,3}$/', $offsetHigh)) {
                $highValue = date('Y') + $offsetHigh;
            } else {
                $highValue = date('Y') + 20;
            }

            $blankLabel = 'Year';
        }
    }

    if ($sortDirection == 'A') {
        for ($i = $lowValue - 1; $i <= $highValue; $i++) {
            if ($i == ($lowValue - 1)) {
                $optionValue = '';
                $optionCaption = $blankLabel;
            } else {
                $optionValue = $i;

                if ($dateType == 'M') {
                    $optionCaption = $monthNames[$i - 1];
                } else {
                    $optionCaption = $optionValue;
                }
            }

            if ($optionValue == $selectValue) {
                $selectString = ' selected';
            } else {
                $selectString = '';
            }

            $return .= '<option value="' . $optionValue . '"'
                . $selectString . '>' . $optionCaption . '</option>' . "\n";
        }
    } else {
        for ($i = $highValue + 1; $i >= $lowValue; $i--) {
            if ($i == ($highValue + 1)) {
                $optionValue = '';
                $optionCaption = $blankLabel;
            } else {
                $optionValue = $i;

                if ($dateType == 'M') {
                    $optionCaption = $monthNames[$i - 1];
                } else {
                    $optionCaption = $optionValue;
                }
            }

            if ($optionValue == $selectValue) {
                $selectString = ' selected';
            } else {
                $selectString = '';
            }

            $return .= '<option value="' . $optionValue . '"'
                . $selectString . '>' . $optionCaption . '</option>' . "\n";
        }
    }

    return $return;
}

/**
 * Returns clickable graphical calendar hearing date search interface
 *
 * @param $date
 *
 * @return string
 */
function graphicalCalendar($date)
{

    list($month, $day, $year) = explode('/', $date);

    $days = array('Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat');

    $months = array(
        '01' => 'January',
        '02' => 'February',
        '03' => 'March',
        '04' => 'April',
        '05' => 'May',
        '06' => 'June',
        '07' => 'July',
        '08' => 'August',
        '09' => 'September',
        '10' => 'October',
        '11' => 'November',
        '12' => 'December',
    );

    $script = $_SERVER['PHP_SELF'];

    $return = '<map name="calendar">';

    $return .= '</map>'
        . '<p id="yearNavigator">'
        . '<a href="' . $script . '?month=' . $month . '&day=01'
        . '&year=' . ($year - 1) . '">'
        . '&lt;--' . ($year - 1) . '</a>'
        . ' <a href="' . $script . '?month=' . $month . '&day=01'
        . '&year=' . ($year + 1) . '">'
        . ($year + 1) . '--&gt;</a><br>'
        . 'Use the links above to change the year.</p>';

    $return .= '<table id="calendarTable">' . "\n"
        . '<tr>' . "\n"
        . '<td id="monthSelector">' . "\n";

    $column = 0;
    $currentClass = '';
    foreach ($months as $monthId => $monthName) {
        $currentClass = '';
        if ($monthId == $month) {
            $currentClass = ' current';
        }

        $return .= '<a href="' . $script
            . '?month=' . $monthId . '&day=01&year=' . $year . '"'
            . ' class="month' . $currentClass . '">'
            . '<div class="heading">' . $monthName . '</div>'
            . '<img src="/images/calendarMonth.gif">'
            . '</a>' . "\n";

        if ($column == 2) {
            $return .= '<div style="clear: right; height: 1px;"></div>' . "\n";
            $column = 0;
        } else {
            $column++;
        }
    }

    $return .= '</td>' . "\n"
        . '<td id="daySelector">' . "\n"
        . '<table id="calendarDays">' . "\n"
        . '<tr>' . "\n"
        . '<td colspan="7" class="calendarHeading">'
        . $months[$month] . ' ' . $year
        . '</td>' . "\n"
        . '</tr>' . "\n"
        . '<tr>' . "\n";

    foreach ($days as $label) {
        $return .= '<th><span>' . $label . '</span></th>' . "\n";
    }

    $return .= '</tr>';

    $dayIndex = 1;
    $column = 0;
    $row = 0;
    $monthDays = date('t', mktime(0, 0, 0, $month, $day, $year));
    $firstDay = date('w', mktime(0, 0, 0, $month, $day, $year));

    /*
     * Display the days calendar for the selected month
     */
    while ($dayIndex <= $monthDays) {
        if ($column == 0) {
            $return .= '<tr>';
        }

        $return .= '<td class="day' . $currentClass . '">';

        if ($column < $firstDay && $row == 0) {
            //$return .= '<img src="/images/calendar/00.gif">';
            $return .= '<span>&nbsp;</span>';
        } else {
            $thisDate = $month . '/' . str_pad($dayIndex, 2, '0', STR_PAD_LEFT)
                . '/' . $year;
            $currentClass = '';
            if ($thisDate == date('m/d/Y')) {
                $currentClass = ' class="current"';
            }

            $return .= '<a href="/cgi-bin/search.cgi?search_type=4&file_type=1'
                . '&hmonth=' . str_pad($month, 2, '0', STR_PAD_LEFT)
                . '&hday=' . str_pad($dayIndex, 2, '0', STR_PAD_LEFT)
                . '&hyear=' . $year . '"' . $currentClass . '>'
                . $dayIndex
                . '</a>';

            $dayIndex++;
        }

        $return .= '</td>';

        /*
         * If on the final column, close the row, otherwise increment the row
         * counter
         */
        if ($column == 6) {
            $return .= '</tr>';
            $column = 0;
            $row++;
        } else {
            $column++;
        }
    }

    /*
     * If the week did not end on Saturday, add the final days to the row and
     * close the row
     */
    if ($column != 0) {
        while ($column < 7) {
            $return .= '<td class="day"><span>&nbsp;</span></td>' . "\n";
            $column++;
        }

        $return .= '<tr>' . "\n";
    }

    $return .= '</table>' . "\n"
        . '</td>' . "\n"
        . '</tr>' . "\n"
        . '</table>' . "\n";

    return $return;
}

/**
 * Delete the wscontrol temporary record indicated in the supplied record file
 *
 * @param $recordFile
 */
function deleteTemporaryRecord($recordFile)
{

    if (file_exists($recordFile)) {
        /*
         * Read the record number from the temporary record number file
         */
        $file = fopen($recordFile, 'r');
        $recordNumber = trim(fread($file, filesize($recordFile)));
        fclose($file);

        /*
         * Delete the temporary record file from the server
         */
        unlink($recordFile);

        $commandString = 'PFDIR=' . $GLOBALS['siteInfo']['fpDir1'] . ';'
            . 'export PFDIR;'
            . 'PFTERM=ansi;export PFTERM;'
            . $GLOBALS['siteInfo']['fpDir2'] . '/fp/Wdreport'
            . ' wscontrol'
            . ' -fp delete_record.c'
            . ' -sr ' . $recordNumber
            . ' -a'
            . ' -u'
            . '>/dev/null';

        /*
         * Execute the report
         */
        exec($commandString);
    }
}

/**
 * Deletes temporary files from the server
 *
 * @param string $path Full path where the files to be deleted exist
 * @param string $prefix Prefix of files to be deleted
 * @param string $extension Extension of files to be deleted
 * @param string $age Minimum age, in seconds, of files to be deleted
 *
 * @return bool
 */
function deleteTemporaryFiles($path, $prefix, $extension, $age)
{

    /*
     * Trim the trailing slash from the supplied path
     */
    $path = rtrim($path, '/');

    /*
     * If the path is blank, the age is invalid or the prefix and suffix is
     * blank, do not continue
     */
    $pattern = '/^\d{1,9}$/';
    if (strlen($path) < 3
        || !is_dir($path)
        || (strlen($prefix) < 3 && strlen($extension) < 3)
        || !preg_match($pattern, $age)
    ) {
        return false;
    }

    /*
     * Look for files that match the supplied criteria in the supplied path
     */
    if ($directoryHandle = opendir($path)) {
        while (($file = readdir($directoryHandle)) !== false) {
            if (filetype($path . '/' . $file) == 'file') {
                $fileExtension
                    = pathinfo($path . '/' . $file, PATHINFO_EXTENSION);

                /*
                 * Get the prefix of this file that is the same length as the
                 * supplied prefix
                 */
                $filePrefix = substr($file, 0, strlen($prefix));

                /*
                 * Calculate the age of this file.  The preferred method is
                 * to compare the modification time.  If that isn't available
                 * use the creation time.
                 */
                if (filemtime($path . '/' . $file)) {
                    $fileAge = time() - filemtime($path . '/' . $file);
                } else {
                    $fileAge = time() - filectime($path . '/' . $file);
                }

                /*
                 * If this file meets the naming and age criteria
                 * remove it from the server
                 */
                if ($filePrefix == $prefix
                    && $fileExtension == $extension
                    && $fileAge > $age
                ) {
                    unlink($path . '/' . $file);
                }
            }
        }
    }

    return true;
}

/**
 * Translates the supplied HA code into readable text
 *
 * @param $code
 * @param $type
 *
 * @return string
 */
function translateCode($code, $type)
{

    $translation = $code;

    if ($type == 'race') {
        switch ($code) {
            case 'AI':
                $translation = 'American Indian';
                break;
            case 'BL':
                $translation = 'African American';
                break;
            case 'WH':
                $translation = 'White/Caucasian';
                break;
            case 'JP':
                $translation = 'Asian';
                break;
            case 'SP';
                $translation = 'Hispanic';
                break;
        }
    } elseif ($type == 'gender') {
        switch ($code) {
            case 'M':
                $translation = 'Male';
                break;
            case 'F':
                $translation = 'Female';
                break;
        }
    } elseif ($type == 'color') {
        switch ($code) {
            case 'BLD':
                $translation = 'Blond';
                break;
            case 'BLK':
                $translation = 'Black';
                break;
            case 'BLU':
                $translation = 'Blue';
                break;
            case 'BRO':
                $translation = 'Brown';
                break;
            case 'GRN':
                $translation = 'Green';
                break;
            case 'GRY':
                $translation = 'Gray';
                break;
            case 'HAZ':
                $translation = 'Hazel';
                break;
            case 'PNK':
                $translation = 'Pink';
                break;
            case 'RED':
                $translation = 'Red';
                break;
            case 'SDY':
                $translation = 'Sandy';
                break;
            case 'WHI':
                $translation = 'White';
                break;
        }
    } elseif ($type == 'degree') {
        switch ($code) {
            case 'MM':
                $translation = 'Minor Misdemeanor';
                break;
            case 'M1':
                $translation = '1st Degree Misdemeanor';
                break;
            case 'M2':
                $translation = '2nd Degree Misdemeanor';
                break;
            case 'M3':
                $translation = '3rd Degree Misdemeanor';
                break;
            case 'M4':
                $translation = '4th Degree Misdemeanor';
                break;
            case 'F1':
                $translation = '1st Degree Felony';
                break;
            case 'F2':
                $translation = '2nd Degree Felony';
                break;
            case 'F3':
                $translation = '3rd Degree Felony';
                break;
            case 'F4':
                $translation = '4th Degree Felony';
                break;
            case 'F5':
                $translation = '5th Degree Felony';
                break;
        }
    } elseif ($type == 'yesno') {
        switch ($code) {
            case 'Y':
                $translation = 'Yes';
                break;
            case 'N':
                $translation = 'No';
                break;
        }
    } elseif ($type == 'duiTest') {
        switch ($code) {
            case 'BR':
                $translation = 'Breathalizer';
                break;
            case 'UR':
                $translation = 'Urine Test';
                break;
            case 'BL':
                $translation = 'Blood Test';
                break;
        }
    } elseif ($type == 'paymentType') {
        switch ($code) {
            case 'CA':
                $translation = 'Cash';
                break;
            case 'CC':
                $translation = 'Credit Card';
                break;
            case 'CK':
                $translation = 'Check';
                break;
            case 'WP':
                $translation = 'Online';
                break;
        }
    } elseif ($type == 'relation') {
        switch ($code) {
            case 'DF':
                $translation = 'Defendant';
                break;
            case 'FA':
                $translation = 'Father';
                break;
            case 'MO':
                $translation = 'Mother';
                break;
            case 'PL':
                $translation = 'Plaintiff';
                break;
        }
    }

    return $translation;
}

/**
 * Returns card information for the supplied card code
 *
 * $infoType
 * @param $cardCode
 * @param $infoType (NAME, FILE, or FILE_2)
 *
 * @return bool|string
 */
function creditCardInfo($cardCode, $infoType='NAME')
{

    $return = false;


    $cardInfo = array(
        'V' => array(
            'cardName' => 'Visa',
            'logoFile' => 'visaLogo-37x23.gif',
            'logoFile2' => 'logoVisa',
        ),
        'M' => array(
            'cardName' => 'MasterCard',
            'logoFile' => 'masterCardLogo-37x23.gif',
            'logoFile2' => 'logoMasterCard',
        ),
        'D' => array(
            'cardName' => 'Discover',
            'logoFile' => 'discoverLogo-37x23.gif',
            'logoFile2' => 'logoDiscover',
        ),
        'A' => array(
            'cardName' => 'American Express',
            'logoFile' => 'americanExpressLogo-37x23.gif',
            'logoFile2' => 'logoAmericanExpress',
        ),
        'I' => array(
            'cardName' => 'Diners Club',
            'logoFile' => 'dinersClubLogo-37x23.gif',
            'logoFile2' => 'logoDinersClub',
        ),
        'J' => array(
            'cardName' => 'JCB',
            'logoFile' => 'jcbLogo-37x23.gif',
            'logoFile2' => 'logoJcb',
        ),
    );

    if (isset($cardInfo[$cardCode])) {

        if ($infoType == 'NAME') {

            $return = $cardInfo[$cardCode]['cardName'];

        } elseif ($infoType == 'FILE') {

            $return = $cardInfo[$cardCode]['logoFile'];

        } elseif ($infoType == 'FILE_2') {

            $return = $cardInfo[$cardCode]['logoFile2'];

        }

    }

    return $return;
}

/**
 * Returns the state abbreviation list, a state name or state abbreviation
 *
 * Returns the full list of abbreviations and the state names if no
 * abbreviation or name is passed. Returns the state name if a valid
 * abbreviation is passed.  Returns a state abbreviation if a valid state
 * name is passed.  Returns false if neither the passed abbreviation or name
 * is valid.
 *
 * @param string $code : The state abbreviation
 * @param string $name : The state name
 *
 * @return array|bool|string
 */
function haStateInfo($code='', $name='')
{

    $states = array(
        'AL' => 'Alabama',
        'AK' => 'Alaska',
        'AZ' => 'Arizona',
        'AR' => 'Arkansas',
        'CA' => 'California',
        'CO' => 'Colorado',
        'CT' => 'Connecticut',
        'DE' => 'Delaware',
        'DC' => 'Dist of Columbia',
        'FL' => 'Florida',
        'GA' => 'Georgia',
        'HI' => 'Hawaii',
        'ID' => 'Idaho',
        'IL' => 'Illinois',
        'IN' => 'Indiana',
        'IA' => 'Iowa',
        'KS' => 'Kansas',
        'KY' => 'Kentucky',
        'LA' => 'Louisiana',
        'ME' => 'Maine',
        'MD' => 'Maryland',
        'MA' => 'Massachusetts',
        'MI' => 'Michigan',
        'MN' => 'Minnesota',
        'MS' => 'Mississippi',
        'MO' => 'Missouri',
        'MT' => 'Montana',
        'NE' => 'Nebraska',
        'NV' => 'Nevada',
        'NH' => 'New Hampshire',
        'NJ' => 'New Jersey',
        'NM' => 'New Mexico',
        'NY' => 'New York',
        'NC' => 'North Carolina',
        'ND' => 'North Dakota',
        'OH' => 'Ohio',
        'OK' => 'Oklahoma',
        'OR' => 'Oregon',
        'PA' => 'Pennsylvania',
        'RI' => 'Rhode Island',
        'SC' => 'South Carolina',
        'SD' => 'South Dakota',
        'TN' => 'Tennessee',
        'TX' => 'Texas',
        'UT' => 'Utah',
        'VT' => 'Vermont',
        'VA' => 'Virginia',
        'WA' => 'Washington',
        'WV' => 'West Virginia',
        'WI' => 'Wisconsin',
        'WY' => 'Wyoming',
    );

    if ($code == '' && $name == '') {
        return $states;
    } elseif (isset($states[$code])) {
        return $states[$code];
    } elseif (array_search($name, $states)) {
        return array_search($name, $states);
    } else {
        return false;
    }
}

/**
 * Return an array of error messages for the supplied error code(s)
 *
 * @param $errorCode | Semi-colon delimited list of error codes
 *
 * @return array
 */
function getErrorMessage($errorCode)
{

    /*
     * If the buildKeyString function exists, build get the key string
     */
    $keyString = '';
    if (function_exists('buildKeyString')) {
        $keyString = buildKeyString($GLOBALS['keyArguments']);
    }

    /*
     * Define the default errorMessages array
     */
    $errorMessages = array(
        'AGENCY_INV' => 'Invalid agency specified',
        'FUNC_INV' => 'The system did not recognize the requested function.',
        'CAP_INV' => 'Your CAPTCHA response was incorrect. Please try again.',
        'CAP_EXP' => 'Your session has expired. Please try again.',
        'CAP_REF' => 'Please provide a CAPTCHA response.',
        'API_LIMIT' => 'The usage limit for this API has been met.'
            . '<br>Please try again later or contact the administrator.',
        'KEY_INV' => 'The case data you requested could not be accessed.<br>'
            . 'Please return to the <a href="' . $GLOBALS['programName']
            . '?' . $keyString . '" class="searchLink">'
            . 'search page</a> and try your search again.',
        'SC_NAME_INV' => 'You need to provide at least the first'
            . ' three characters of the name.',
        'SC_CASE_INV' => 'The case number can only contain numbers; no letters'
            . ' or punctuation.',
        'SC_CASE_LEN' => 'You need to provide all digits of the case number.',
        'SC_TICK_INV' => 'You need to provide the entire ticket number.',
        'SC_LICENSE_INV' => 'You need to provide at least the first 5'
            . ' characters of the O.L. number.',
        'SC_SOCIAL_INV' => 'You need to provide all 11 digits of the social'
            . ' security number.',
        'SC_ATTY_INV' => 'You need to specify an attorney.',
        'SC_BEGDATE_INV' => 'You need to specify a beginning date.',
        'SC_HEARDATE_INV' => 'You need to provide the entire hearing date.',
        'SC_FILEDATE_INV' => 'You need to provide the entire file date.',
        'SC_BIRTHDATE_INV' => 'You need to provide the entire date of birth.',
        'SC_DEATHDATE_INV' => 'You need to provide the entire date of death.',
        'SC_BIRTHYEAR_INV' => 'You need to provide a valid (4 digit) year of birth.',
        'SC_DEATHYEAR_INV' => 'You need to provide a valid (4 digit) year of death.',
        'SC_DOB_NAME' => 'When searching by Date of Birth, you must also '
            . ' provide the name.',
        'SC_DATA_INV' => 'You need to provide search criteria.',
        'AUTH_ERROR' => 'Your User Name and Password don\'t match our records.',
        'AUTH_UNAUTH' => 'You are not authorized to use this resource.',
        'AUTH_LOCK' => 'Your account has been locked due to too many failed'
            . ' attempts to sign in.',
        'NO_COOKIES' => 'Your browser must have cookies enabled to use this'
            . ' feature.',
    );

    /*
     * Some error conditions can have custom messages.  These messages can be
     * tailored from values stored in the global 'errorMessage' container.
     */

    /*
     * Search Criteria: case length
     */
    if (isset($GLOBALS['errorMessage']['caseLengthMinimum'])
        || isset($GLOBALS['errorMessage']['caseLengthMaximum'])
    ) {
        if (!isset($GLOBALS['errorMessage']['caseLengthMaximum'])) {
            $errorMessages['SC_CASE_LEN'] = 'You need to provide at least'
                . ' ' . $GLOBALS['errorMessage']['caseLengthMinimum']
                . ' digits of the case number.';
        } elseif (!isset($GLOBALS['errorMessage']['caseLengthMinimum'])) {
            $errorMessages['SC_CASE_LEN'] = 'You need to provide no more than'
                . ' ' . $GLOBALS['errorMessage']['caseLengthMinimum']
                . ' digits of the case number.';
        } else {
            if ($GLOBALS['errorMessage']['caseLengthMinimum']
                == $GLOBALS['errorMessage']['caseLengthMaximum']
            ) {
                $errorMessages['SC_CASE_LEN'] = 'You need to provide all'
                    . ' ' . $GLOBALS['errorMessage']['caseLengthMinimum']
                    . ' digits of the case number.';
            } else {
                $errorMessages['SC_CASE_LEN'] = 'You need to provide between'
                    . ' ' . $GLOBALS['errorMessage']['caseLengthMinimum']
                    . ' and'
                    . ' ' . $GLOBALS['errorMessage']['caseLengthMaximum']
                    . ' digits of the case number.';
            }
        }
    }

    $errorMessage = array();
    $unrecognized = false;

    if ($errorCode != '') {
        $errors = explode(';', $errorCode);

        foreach ($errors as $code) {
            if (isset($errorMessages[$code])) {
                $errorMessage[] = $errorMessages[$code];
            } elseif (!$unrecognized && $code != '') {
                $errorMessage[] = 'An unrecognized error has occurred.';
                $unrecognized = true;
            }
        }
    }

    return $errorMessage;
}

/**
 * Return requested case type information
 *
 * Accepts the case type code (TR, MT, etc), the type of information being
 * requested, and the agency type.  If no arguments are passed, it will return
 * the entire information array.  Returns false if the supplied case type,
 * info type or agency type or invalid.
 *
 * @param string $caseType case type or glcode for the case requested
 * @param string $infoType 'desc', 'iPath'
 * @param string $agencyType MC, CP, PR, GL (default)
 * @param int $pathMod Image path modifier
 *
 * @return bool|array|string
 */
function haCaseType($caseType='', $infoType='desc', $agencyType='GL', $pathMod=1)
{

    $info = array(
        'MC' => array(
            'TR' => array(
                'iPath' => ($pathMod == 2 ? 'mctraf' : 'MCTR'),
                'desc' => 'Traffic',
            ),
            'PR' => array(
                'iPath' => ($pathMod == 2 ? 'mctraf' : 'MCTR'),
                'desc' => 'Parking',
            ),
            'CR' => array(
                'iPath' => ($pathMod == 2 ? 'mccrim' : 'MCCR'),
                'desc' => 'Criminal',
            ),
            'CV' => array(
                'iPath' => ($pathMod == 2 ? 'mccivil' : 'MCCV'),
                'desc' => 'Civil',
            ),
            'SM' => array(
                'iPath' => ($pathMod == 2 ? 'mcsmcl' : 'MCSM'),
                'desc' => 'Small Claims',
            ),
        ),
        'PR' => array(
            'PA' => array(
                'iPath' => 'prbadopt',
                'desc' => 'Adoption',
            ),
            'PB' => array(
                'iPath' => 'prbbirth',
                'desc' => 'Birth',
            ),
            'PC' => array(
                'iPath' => 'prbcivil',
                'desc' => 'Civil',
            ),
            'PD' => array(
                'iPath' => 'prbdeath',
                'desc' => 'Death',
            ),
            'PE' => array(
                'iPath' => 'prbest',
                'desc' => 'Estate',
            ),
            'PG' => array(
                'iPath' => 'prbguard',
                'desc' => 'Guardianship',
            ),
            'PR' => array(
                'iPath' => 'prbmarr',
                'desc' => 'Marriage',
            ),
            'PI' => array(
                'iPath' => 'prbmenta',
                'desc' => 'Mental/Indigent',
            ),
            'PM' => array(
                'iPath' => 'prbmisc',
                'desc' => 'Miscellaneous',
            ),
            'PT' => array(
                'iPath' => 'prbtrust',
                'desc' => 'Trusteeship',
            ),
        ),
        'CP' => array(
            'CA' => array(
                'iPath' => 'cpappeal',
                'desc' => 'Appeals',
            ),
            'CV' => array(
                'iPath' => 'cpcivil',
                'desc' => 'Civil',
            ),
            'CR' => array(
                'iPath' => 'cpcri',
                'desc' => 'Criminal',
            ),
            'DR' => array(
                'iPath' => 'cpdr',
                'desc' => 'Domestic Relations',
            ),
            'CD' => array(
                'iPath' => 'cpdr',
                'desc' => 'Domestic Relations',
            ),
            'JL' => array(
                'iPath' => 'cpjl',
                'desc' => 'Judgment Lien',
            ),
            'CJ' => array(
                'iPath' => 'cpjl',
                'desc' => 'Judgment Lien',
            ),
            'MI' => array(
                'iPath' => 'cpmifile',
                'desc' => 'Miscellaneous',
            ),
            'CM' => array(
                'iPath' => 'cpmifile',
                'desc' => 'Miscellaneous',
            ),
        ),
        'JU' => array(
            'JA' => array(
                'iPath' => 'juabcomp',
                'desc' => 'Abuse',
            ),
            'JD' => array(
                'iPath' => 'juapp',
                'desc' => 'Adult',
            ),
            'JO' => array(
                'iPath' => 'juother',
                'desc' => 'Other',
            ),
            'JT' => array(
                'iPath' => 'jutrcomp',
                'desc' => 'Traffic',
            ),
            'JU' => array(
                'iPath' => 'juunrcom',
                'desc' => 'Delinquent / Unruly',
            ),
        ),
        'CA' => array(
            'AC' => array(
                'iPath' => 'ctappeal',
                'desc' => 'Appeals',
            ),
        ),
        'GL' => array(
            'JA' => array(
                'iPath' => 'juabcomp',
                'desc' => 'Abuse',
            ),
            'JD' => array(
                'iPath' => 'juapp',
                'desc' => 'Adult',
            ),
            'JO' => array(
                'iPath' => 'juother',
                'desc' => 'Other',
            ),
            'JT' => array(
                'iPath' => 'jutrcomp',
                'desc' => 'Traffic',
            ),
            'JU' => array(
                'iPath' => 'juunrcom',
                'desc' => 'Delinquent / Unruly',
            ),
            'MT' => array(
                'iPath' => ($pathMod == 2 ? 'mctraf' : 'MCTR'),
                'desc' => 'Traffic',
            ),
            'MP' => array(
                'iPath' => ($pathMod == 2 ? 'mctraf' : 'MCTR'),
                'desc' => 'Parking',
            ),
            'MC' => array(
                'iPath' => ($pathMod == 2 ? 'mccrim' : 'MCCR'),
                'desc' => 'Criminal',
            ),
            'MV' => array(
                'iPath' => ($pathMod == 2 ? 'mccivil' : 'MCCV'),
                'desc' => 'Civil',
            ),
            'MS' => array(
                'iPath' => ($pathMod == 2 ? 'mcsmcl' : 'MCSM'),
                'desc' => 'Small Claims',
            ),
            'PA' => array(
                'iPath' => 'prbadopt',
                'desc' => 'Adoption',
            ),
            'PC' => array(
                'iPath' => 'prbcivil',
                'desc' => 'Civil',
            ),
            'PE' => array(
                'iPath' => 'prbest',
                'desc' => 'Estate',
            ),
            'PG' => array(
                'iPath' => 'prbguard',
                'desc' => 'Guardianship',
            ),
            'PR' => array(
                'iPath' => 'prbmarr',
                'desc' => 'Marriage',
            ),
            'PI' => array(
                'iPath' => 'prbmenta',
                'desc' => 'Mental/Indigent',
            ),
            'PM' => array(
                'iPath' => 'prbmisc',
                'desc' => 'Miscellaneous',
            ),
            'PT' => array(
                'iPath' => 'prbtrust',
                'desc' => 'Trusteeship',
            ),
            'CA' => array(
                'iPath' => 'cpappeal',
                'desc' => 'Appeals',
            ),
            'CV' => array(
                'iPath' => 'cpcivil',
                'desc' => 'Civil',
            ),
            'CR' => array(
                'iPath' => 'cpcri',
                'desc' => 'Criminal',
            ),
            'DR' => array(
                'iPath' => 'cpdr',
                'desc' => 'Domestic Relations',
            ),
            'CD' => array(
                'iPath' => 'cpdr',
                'desc' => 'Domestic Relations',
            ),
            'JL' => array(
                'iPath' => 'cpjl',
                'desc' => 'Judgment Lien',
            ),
            'CJ' => array(
                'iPath' => 'cpjl',
                'desc' => 'Judgment Lien',
            ),
            'MI' => array(
                'iPath' => 'cpmifile',
                'desc' => 'Miscellaneous',
            ),
            'CM' => array(
                'iPath' => 'cpmifile',
                'desc' => 'Miscellaneous',
            ),
            'AC' => array(
                'iPath' => 'ctappeal',
                'desc' => 'Appeals',
            ),
        ),
    );

    if ($caseType == '') {
        return $info;
    } elseif (!isset($info[$agencyType])) {
        return false;
    } elseif (!isset($info[$agencyType][$caseType])) {
        return false;
    } elseif (!isset($info[$agencyType][$caseType][$infoType])) {
        return false;
    } else {
        return $info[$agencyType][$caseType][$infoType];
    }
}

/**
 * Return case prefixes for the supplied court type
 *
 * Accepts the agency type code (MC, PR, etc).  If no agency type is passed,
 * it will return the entire information array.  Returns false if the supplied
 * agency type is invalid.
 *
 * @param        $agencyType | MC, CP, PR
 *
 * @return bool|array|string
 */
function haCasePrefixes($agencyType='')
{

    $info = array(
        'MC' => array(
            'CRA',
            'CRB',
            'TRC',
            'TRD',
            'CVE',
            'CVF',
            'CVG',
            'CVH',
            'CVI',
        ),
        'PR' => array(
            'PA',
            'PC',
            'PE',
            'PG',
            'PL',
            'PM',
            'PP',
            'PR',
            'PT',
        ),
    );

    if ($agencyType == '') {
        return $info;
    } elseif (isset($info[$agencyType])) {
        return $info[$agencyType];
    } else {
        return false;
    }
}

/**
 * Extracts a date string from the provided input value and returns a date
 * string formatted according to the provided format value. If a date could
 * not be extracted from the input value, NULL is returned. The accepted date
 * formats are:
 *     - DATE_AMERICAN: returns the date as mm/dd/yyyy
 *     - DATE_CODE_STAND: returns the date as yyyy-mm-dd
 *
 * @param string $input
 * @param string $format
 * @return string
 */
function haConvertDate($input, $format=DATE_AMERICAN)
{

    $year = '';
    $month = '';
    $day = '';
    if (preg_match('/^(\d{4})\-(\d{2})\-(\d{2})/', $input, $matches)) {

        /*
         * Provided input appears to have a date in code standard format
         */
        $year = $matches[1];
        $month = $matches[2];
        $day = $matches[3];

    } elseif (preg_match('/^(\d{2})\D(\d{2})\D(\d{4})/', $input, $matches)) {

        /*
         * Provided input appears to have a date in american format
         */
        $year = $matches[3];
        $month = $matches[1];
        $day = $matches[2];

    }

    if ($year != '' && $month != '' && $day != '') {

        if ($format == DATE_AMERICAN) {

            return $month . '/' . $day . '/' . $year;

        } elseif ($format == DATE_CODE_STAND) {

            return $year . '-' . $month . '-' . $day;

        }

    }

    return NULL;

}



?>