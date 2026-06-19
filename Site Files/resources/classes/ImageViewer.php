<?php

/**
 * Image Viewer add-on module for the Henschen & Associate CMS.
 *
 * TODO: The resource list needs to be updated after development completes
 *
 * PHP version 5
 *
 * @category    Core Program
 * @package     ImageViewer
 * @author      Joshua L. Young
 * @copyright   2018-$year Henschen & Associates, Inc.
 * @version     01.00.01
 *
 * @resources   /html/css/bootstrap.min.css
 *              /html/css/bs4-addons.css
 *              /html/css/font-awesome.min.css
 *              /html/css/imageViewer.css
 *              /html/fonts/FontAwesome.otf
 *              /html/fonts/fontawesome-webfont.eot
 *              /html/fonts/fontawesome-webfont.svg
 *              /html/fonts/fontawesome-webfont.ttf
 *              /html/fonts/fontawesome-webfont.woff
 *              /html/fonts/fontawesome-webfont.woff2
 *              /html/js/lib/jquery-2.2.4.min.js
 *              /html/js/bootstrap.min.js
 *              /html/js/imageViewer.js
 *              /html/.htaccess
 *              /html/imageViewer.php
 *              /html/siteConstants.php
 *              /resources/classes/ImageViewer.php
 *              /resources/classes/JSON.php
 *              /resources/lib/haLibrary.php
 *              /resources/views/_imageViewerChunk.php
 *              /resources/views/_imageViewerFooter.php
 *              /resources/views/_imageViewerHeader.php
 *              /resources/views/imageViewerCloseStatus.php
 *              /resources/views/imageViewerError.php
 *              /resources/views/imageViewerListMain.php
 */

define('APPLICATION_ID', 'ImageViewer');
define('VERSION_NUMBER', '01.00.01');

class ImageViewer
{

    const KEY_DIR = '/Internet/Apache/Tmp';

    const LIST_DELIMITER = '::::';





    /**
     * @var array $errors Error messages are stored here as they're encountered.
     */
    public $errors = array();

    /**
     * @var array $messages Status and result messages are stored here as
     *                      they're encountered.
     */
    public $messages = array();




    /**
     * @var string $caption1 The primary caption to display on the form page.
     */
    protected $caption1 = NULL;

    /**
     * @var string $caption2 The secondary caption to display on the form page.
     */
    protected $caption2 = NULL;

    /**
     * @var int $chunkSize The number of images to load with each chunk request.
     */
    protected $chunkSize = 0;

    /**
     * @var string $dbLinkFile The absolute path to the file that is created
     *                         upon successful key creation to pass the key
     *                         string back to the calling DB processing.
     */
    protected $dbLinkFile = NULL;

    /**
     * @var array $files Array of file information for the current chunk.
     */
    protected $files = array();

    /**
     * @var int $fileCount The number of total files in the file list for this
     *                     session.
     */
    protected $fileCount = 0;

    /**
     * @var string $key The random alpha-numeric string that is generated to
     *                  identify this session.
     */
    protected $key = NULL;

    /**
     * @var string $keyFile The absolute path of the file that stores
     *                      information for the upload or list session
     *                      throughout the life of the session.
     */
    protected $keyFile = NULL;

    /**
     * @var string $listFile The absolute path of the file that contains the
     *                       full list of image files to display for this
     *                       session.
     */
    protected $listFile = NULL;

    /**
     * @var string $processingVersion The version number of the DB processing
     *                                that made the session request.
     */
    protected $processingVersion = NULL;

    /**
     * @var string $showItem The procedure requested by the client.
     */
    protected $showItem = NULL;

    /**
     * @var string $view The view file that will be returned to the client for
     *                   the requested procedure.
     */
    protected $view = NULL;





    /**
     * Returns an array of keys that are recorded in the key file. The names of
     * the keys must match the corresponding FileUtility property less the
     * underscore prefix.
     *
     * @return array
     */
    static function keyFileKeys()
    {

        return array(
            'caption1',
            'caption2',
            'chunkSize',
            'dbLinkFile',
            'fileCount',
            'key',
            'listFile',
            'processingVersion',
        );

    }





    public function __construct()
    {

        $this->loadLibraries();

        $this->setProperties();

        $this->doGarbageCollection();

        switch ($this->showItem) {

            case 'fetchChunk':

                $this->readKeyFile();

                $this->files = $this->fetchFilesForChunk(checkArgs('chunk'));

                $this->view = '_imageViewerChunk';

                break;

            case 'fetchFile':

                $this->returnFile($this->fetchSingleFilePath(checkArgs('fileIndex', 'get')), 'embed');

                break;

            case 'generateKey':

                if (is_null($this->dbLinkFile)) {

                    $this->errors[] = 'Invalid DB link file';

                }

                if (sizeof($this->errors) == 0) {

                    $this->generateNewKey();

                    $this->writeKeyFile();

                }

                $this->writeDBLinkFile();

                break;

            case 'listMain':

                $this->readKeyFile();

                $this->deleteDBLinkFile();

                /*
                 * If the file count isn't set, and there haven't been any
                 * errors encountered yet, count the files now and save the
                 * count into the key file.  By saving the file count into the
                 * key file, the files only need to be counted the first time
                 * the main list is displayed and it makes the count available
                 * to other processes.
                 */
                if ($this->fileCount == 0 && sizeof($this->errors) == 0) {

                    $this->countFiles();

                    $this->writeKeyFile();

                }

                if (sizeof($this->errors) == 0) {

                    $this->view = 'imageViewerListMain';

                } else {

                    $this->view = 'imageViewerError';

                }

                break;

            case 'sessionCheck':

                if (!file_exists($this->keyFile)) {

                    print 'SESSION_CLOSED';

                }

                break;

            case 'sessionClose':

                $this->deleteKeyFile($this->key);

                if (sizeof($this->errors) == 0) {

                    $this->view = 'imageViewerCloseStatus';

                } else {

                    $this->view = 'imageViewerError';

                }

                break;

        }

        if (!is_null($this->view)) {

            include HA_RESOURCES . '/views/' . $this->view . '.php';

        }

    }















    /**
     * Constructs the absolute path to the key and file list files and sets the
     * key file and list file properties. If the key value is not set, the paths
     * are not constructed and the key and list file properties are not set.
     */
    protected function buildKeyFilePaths()
    {

        if (!is_null($this->key)) {

            $this->keyFile = self::KEY_DIR . '/' . $this->key . '.kef';
            $this->listFile = self::KEY_DIR . '/' . $this->key . '.flf';

        }

    }

    /**
     * Count the lines in the file list file and set the file count property.
     */
    protected function countFiles()
    {

        if (!file_exists($this->listFile)) {

            $this->errors[] = 'The key does not have a valid file list. You'
                . ' can try to request a new session from the CMS, if you'
                . ' like. For now, you can safely close this window.';

            return;

        }

        /*
         * Open the file list file and check each line. If it's a valid file
         * string (must include the delimiter), increment the file count
         * property.
         */
        $this->fileCount = 0;
        $handle = fopen($this->listFile, "r");

        while(!feof($handle)){
            $line = fgets($handle);

            if (preg_match('/' . self::LIST_DELIMITER . '/', $line)) {

                $this->fileCount++;

            }

        }

        fclose($handle);

    }

    /**
     * Attempts to delete the DB link file from the server.  The DB link file
     * is the file that stores the key value and key request status until it
     * can be read by the database processing. If the DB link file is
     * successfully deleted or it doesn't exist, true is returned. If the DB
     * link file property isn't set, false is returned.
     *
     * @return bool
     */
    protected function deleteDBLinkFile()
    {

        if (is_null($this->dbLinkFile)) {

            return false;

        } elseif (!file_exists($this->dbLinkFile)) {

            return true;

        }

        unlink($this->dbLinkFile);

        return true;

    }

    /**
     * Attempts to delete the key file from the server. The key file is the
     * file that stores all the information for the current session. If the
     * key file is successfully deleted or it doesn't exist, true is returned.
     * If key file is not deleted, false is returned.
     *
     * @param $key
     *
     * @return bool
     */
    protected function deleteKeyFile($key)
    {

        $keyFile = self::KEY_DIR . '/' . $key . '.kef';
        if (file_exists($keyFile)) {

            unlink($keyFile);

        }

        if (file_exists($keyFile)) {

            $this->errors[] = 'The key file could not be deleted.';
            return false;

        }

        return true;

    }

    /**
     * Attempts to delete any stray DB link files or key files that are older
     * than the allowable threshold for each type. DB link files are deleted
     * after they exist for 15 minutes.  Key files are deleted after they are
     * left idle for 4 hours.
     */
    protected function doGarbageCollection()
    {

        /*
         * Delete any stray DB link files that are more than 15 minutes old.
         */
        $files = glob(self::KEY_DIR . '/cm-keyFile-*.dat');

        foreach ($files as $file) {

            if ((time() - filemtime($file)) > (15 * 60)) {

                unlink($file);

            }

        }

        /*
         * Delete any key files that are more than 4 hours old.
         */
        $files = glob(self::KEY_DIR . '/*.kef');

        foreach ($files as $file) {

            if ((time() - filemtime($file)) > (4 * 60 * 60)) {

                unlink($file);

            }

        }

    }

    protected function fetchFilesForChunk($chunk)
    {

        $list = array();

        $files = file($this->listFile);

        /*
         * Initially, the starting image is equal to the chunk index multiplied
         * by the chunk size.  The initial ending image is found by adding the
         * chunk size value to the initial starting image and subtracting one
         * since the images are stored in an array which starts at 0.  The
         * starting and ending image values will be adjusted if either of them
         * exceed the number of images in the file list.
         */
        $start = $chunk * $this->chunkSize;
        $end = ($start + $this->chunkSize) - 1;

        if ($start > (sizeof($files) - 1)) {

            /*
             * The calculated starting image exceeds the number of images in
             * the file list. The start and end image values are adjusted to
             * values that will result in no images being returned.
             */
            $start = 0;
            $end = -1;

        } elseif ($end > sizeof($files) - 1) {

            /*
             * The starting image is valid but the calculated ending image
             * exceeds the number of images in the file list.  The ending
             * image is adjusted to indicate the final image in the image
             * list.
             */

            $end = sizeof($files) - 1;

        }

        /*
         * Fetch the images indicated by the start and end values and add them
         * to the return array.
         */
        for ($i=$start; $i<=$end; $i++) {

            $list[$i] = trim($files[$i]);

        }

        return $list;

    }

    protected function fetchSingleFilePath($index)
    {

        $files = file($this->listFile);

        if (isset($files[$index]) && preg_match('/' . self::LIST_DELIMITER . '/', $files[$index])) {

            list($caption, $path) = explode(self::LIST_DELIMITER, $files[$index]);

            return trim($path);

        }

        return NULL;

    }

    /**
     * Generate the random 64 character alphanumeric key and set the key
     * property. Once the key is generated, the buildKeyFilePaths method is
     * called to build the paths to the key and file list files.
     */
    protected function generateNewKey()
    {

        $chars = 'A0B1C2D3E4F5G6H7I8J9K0L1M2N3O4P5Q6R7S8T9U0V1W2X3Y4Z5';

        while(strlen($this->key) < 64) {

            $this->key .= $chars[mt_rand(0, strlen($chars) - 1)];

        }

        $this->buildKeyFilePaths();

    }

    /**
     * Determines information about the provided file and returns it as a
     * stdClass object. If provided file does not exist on the server, the
     * size and sizeRaw properties of the returned object are set to zero.
     *
     * @param $file
     *
     * @return object
     */
    protected function getFileInfo($file)
    {

        $info = pathinfo($file);

        /*
         * For older versions of PHP, add the filename information to the
         * information array before adding it to the return array.
         */
        if (version_compare(PHP_VERSION, '5.2.0') < 0) {

            $info->filename
                = basename($info['basename'], '.' . $info['extension']);

        }

        $infoObject = new StdClass;
        $infoObject->directory = $info['dirname'];
        $infoObject->fileName = $info['basename'];
        $infoObject->baseName = $info['filename'];
        $infoObject->extension = $info['extension'];
        $infoObject->fullPath = $file;
        $infoObject->sizeRaw = file_exists($file) ? filesize($file) : 0;
        $infoObject->size = file_exists($file) ? haFileSize($file, 2) : 0;
        $infoObject->mimeType = $this->getMimeType($file);

        return $infoObject;

    }

    /**
     * Analyzes the provided file name string to determine and return the mime
     * type string. The mime type is determined by the file extension. If the
     * file extension is not recognized NULL is returned.
     *
     * @param $file
     *
     * @return string
     */
    protected function getMimeType($file)
    {

        $parts = explode('.', $file);
        $type = end($parts);

        switch ($type) {

            case 'avi':

                $mimeType = 'video/x-msvideo';

                break;

            case 'bmp':

                $mimeType = 'image/bmp';

                break;

            case 'csv':

                $mimeType = 'text/csv';

                break;

            case 'djv':

                $mimeType = 'image/vnd.djvu';

                break;

            case 'djvu':

                $mimeType = 'image/vnd.djvu';

                break;

            case 'doc':

                $mimeType = 'application/msword';

                break;

            case 'docx':

                $mimeType = 'application/vnd.openxmlformats-officedocument'
                    . '.wordprocessingml.document';

                break;

            case 'exe':

                $mimeType = 'application/octet-stream';

                break;

            case 'flv':

                $mimeType = 'video/x-flv';

                break;


            case 'gif':

                $mimeType = 'image/gif';

                break;

            case 'htm':

                $mimeType = 'text/html';

                break;

            case 'jpg':

                $mimeType = 'image/jpeg';

                break;

            case 'mp3':

                $mimeType = 'audio/mpeg3';

                break;

            case 'mp4':

                $mimeType = 'video/mp4';

                break;

            case 'mpg':

                $mimeType = 'video/mpeg';

                break;

            case 'pdf':

                $mimeType = 'application/pdf';

                break;

            case 'png':

                $mimeType = 'image/png';

                break;

            case 'rtf':

                $mimeType = 'application/rtf';

                break;

            case 'tar':

                $mimeType = 'application/x-tar';

                break;

            case 'tif':

                $mimeType = 'image/tiff';

                break;

            case 'txt':

                $mimeType = 'text/plain';

                break;

            case 'xls':

                $mimeType = 'application/vnd.ms-excel';

                break;

            case 'xlsx':

                $mimeType = 'application/vnd.openxmlformats-officedocument'
                    . '.spreadsheetml.sheet';

                break;

            case 'zip':

                $mimeType = 'application/zip';

                break;

            default:

                $mimeType = NULL;

                break;

        }

        return $mimeType;

    }

    /**
     * Loads any necessary libraries.  The HA library is always required. If
     * the server doesn't have a version of PHP that includes json_encode and
     * json_decode, the JSON class is also included.
     */
    protected function loadLibraries()
    {

        include HA_RESOURCES .'/lib/haLibrary.php';

        /*
         * If this server does not have JSON functionality installed,
         * include the JSON class to add it.
         */
        if (!function_exists('json_encode')) {

            require_once HA_RESOURCES . '/classes/JSON.php';

        }

    }

    /**
     * Read the contents of the JSON encoded key file and use those values to
     * set the properties of this instance. If the key file is not set or the
     * key file does not exist on the server, set the error message and return
     * false. Return true if the key file was successfully opened and read.
     *
     * @return bool
     */
    protected function readKeyFile()
    {

        if (is_null($this->keyFile)) {

            $this->errors[] = 'The key you provided is invalid. You can try to'
                . ' request a new session from the CMS, if you'
                . ' like. For now, you can safely close this window.';

        } elseif (!file_exists($this->keyFile)) {

            $this->errors[] = 'This session has ended.  You can try to request'
                . ' a new session from the CMS, if you like. For now, you'
                . ' can safely close this window.';

        }

        if (sizeof($this->errors) > 0) {

            return false;

        }

        $keyH = fopen($this->keyFile, 'r');
        $dataString = fread($keyH, filesize($this->keyFile));
        fclose($keyH);

        $data = json_decode($dataString, true);

        foreach ($data as $key=>$value) {

            if ($key == 'fileTypes') {

                $value = $value != '' ? explode(';', $value) : array();

            }

            if (property_exists($this, $key)) {

                $this->{$key} = $value !== '' ? $value : NULL;

            }

        }

        return true;

    }

    /**
     * Resets the modification and access times of the current key file to the
     * provided value.  If the provided value is not a valid integer, the
     * current time value is used.
     *
     * @param $time
     */
    protected function resetMTimeOfKeyFile($time)
    {

        if (!is_int($time)) {

            $time = time();

        }

        if (file_exists($this->keyFile)) {

            touch($this->keyFile, $time);

        }

    }

    /**
     * Fetches and returns the requested file (which likely exists outside of
     * the web server's configured document root) including all necessary
     * headers so the file can be embedded / downloaded into the user's
     * browser. The 'which' parameter determines if the file is to be embedded
     * in the browser or if the file is going to be automatically downloaded
     * by the client and sets the headers accordingly.
     *
     * @param $file
     * @param $which
     */
    protected function returnFile($file, $which)
    {

        $info = $this->getfileInfo($file);

        /*
         * Increase the maximum script execution time in case the requested
         * file is very large.
         */
        set_time_limit(900);

        if (file_exists($file)) {

            if ($which == 'download') {

                header('Content-Disposition: attachment; filename=' . urlencode($info->fileName));
                header('Content-Type: application/force-download');
                header('Content-Type: application/download');
                header('Content-Description: File Transfer');

            }
            header('Content-Type: ' . $info->mimeType);
            header('Content-Length: ' . $info->sizeRaw);

            if (ob_get_contents()) {

                ob_end_clean();

            }

            /*
             * JLY - 2017-10-03: Not having the ob_start was causing ob_flush
             * errors and corrupting zip and exe files.
             */
            ob_start();
            flush();

            $handle = fopen($info->fullPath, 'rb');

            while (!feof($handle)) {

                $buffer = fread($handle, (1024*1024));
                echo($buffer);
                ob_flush();
                flush();

            }

            fclose($handle);

        }

    }

    /**
     * Use POST and GET data to set the object's properties. Most properties
     * are set only from POST data but a couple others are set by POST or
     * GET.
     */
    protected function setProperties()
    {

        $this->caption1 = checkArgs('caption1') != ''
            ? checkArgs('caption1') : NULL;
        $this->caption2 = checkArgs('caption2') != ''
            ? checkArgs('caption2') : NULL;
        $this->chunkSize = preg_match('/^\d+$/', checkArgs('chunkSize'))
            ? (int) checkArgs('chunkSize') : 0;
        $this->dbLinkFile = checkArgs('dbLinkFile') != ''
            ? checkArgs('dbLinkFile') : NULL;
        $this->key = checkArgs('key', 'post', checkArgs('key', 'get', NULL));
        $this->processingVersion = checkArgs('processingVersion') != ''
            ? checkArgs('processingVersion') : NULL;
        $this->showItem = checkArgs(
            'showItem',
            'post',
            checkArgs('showItem', 'get', NULL)
        );

        $this->buildKeyFilePaths();

    }

    /**
     * Attempts to create the DB link file with the request status and the
     * newly generate key string. If the DB link file value is not set an error
     * is set and false is returned.  Any errors are recorded in the DB link
     * file.  If no errors are encountered, the key string and status (SUCCESS)
     * are written into the DB link file.
     *
     * @return bool
     */
    protected function writeDBLinkFile()
    {

        if (is_null($this->dbLinkFile) || $this->dbLinkFile == '') {

            $this->errors[] = 'The DB Link file is not set.';
            return false;

        }

        if (sizeof($this->errors) == 0) {

            $string = '"SUCCESS","' . $this->key . '"'
                . ',"' . $this->listFile . '"';

        } else {

            $string = '"ERROR: ' . $this->errors[0] . '","' . $this->key . '"'
                . ',"' . $this->listFile . '"';

        }

        $keyH = fopen($this->dbLinkFile, 'w');
        fwrite($keyH, $string . "\n");
        fclose($keyH);

        return true;

    }

    /**
     * Record this object's properties into the key file as a JSON encoded
     * string. If the key file could not be written, an error message is set.
     */
    protected function writeKeyFile()
    {

        $data = array();

        foreach (self::keyFileKeys() as $key) {

            if (property_exists($this, $key)) {

                $data[$key] = $this->{$key};

            }

            if (preg_match('/fileTypes/', $key)) {

                $data[$key] = implode(';', $data[$key]);

            }

        }

        $dataString = json_encode($data);

        $keyH = fopen($this->keyFile, 'w');
        fwrite($keyH, $dataString);
        fclose($keyH);

        if (!file_exists($this->keyFile)) {

            $this->errors[] = 'Could not create key file.';

        }

    }

}

?>