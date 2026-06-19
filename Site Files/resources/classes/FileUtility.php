<?php

/**
 * File utility add-on module for the Henschen & Associate CMS.
 *
 * PHP version 5
 *
 * @category    Core Program
 * @package     FileUtility
 * @author      Joshua L. Young
 * @copyright   2011-$year Henschen & Associates, Inc.
 * @version     01.00.10
 *
 * @resources   /html/css/bootstrap.min.css
 *              /html/css/bs4-addons.css
 *              /html/css/dropzone.css
 *              /html/css/fileUtilityDefault.css
 *              /html/css/font-awesome.min.css
 *              /html/fonts/FontAwesome.otf
 *              /html/fonts/fontawesome-webfont.eot
 *              /html/fonts/fontawesome-webfont.svg
 *              /html/fonts/fontawesome-webfont.ttf
 *              /html/fonts/fontawesome-webfont.woff
 *              /html/fonts/fontawesome-webfont.woff2
 *              /html/images/documentBack.jpg
 *              /html/js/lib/dropzone.js
 *              /html/js/lib/jquery-2.2.4.min.js
 *              /html/js/bootstrap.min.js
 *              /html/js/fileUtilityDefault.js
 *              /html/.htaccess
 *              /html/fileUtility.php
 *              /html/siteConstants.php
 *              /resources/classes/FileUtility.php
 *              /resources/classes/JSON.php
 *              /resources/lib/haLibrary.php
 *              /resources/views/_fileUtilityFooter.php
 *              /resources/views/_fileUtilityHeader.php
 *              /resources/views/_fileUtilityListPathFileList.php
 *              /resources/views/_fileUtilitySourcePathFileList.php
 *              /resources/views/fileUtilityCloseStatus.php
 *              /resources/views/fileUtilityError.php
 *              /resources/views/fileUtilityListMain.php
 *              /resources/views/fileUtilityUploadMain.php
 */

define('APPLICATION_ID', 'FileUtility');
define('VERSION_NUMBER', '01.00.10');
/*
 * TODO: The Source Path feature is not complete because it hasn't been
 * TODO: determined if it will be necessary or useful. The issue that hasn't
 * TODO: been solved is how to handle the source file once it has been
 * TODO: "uploaded".  Should it automatically be moved to the destination
 * TODO: location and run the risk of effectively deleting all the file in
 * TODO: the source location or should a "Done" button be added to the
 * TODO: application and the file will only be "uploaded" (moved) when the
 * TODO: "Done" button is clicked?
 */

class FileUtility
{

    const KEY_DIR = '/Internet/Apache/Tmp';

    const METHOD_UPLOAD = 'UPLOAD';

    const METHOD_LIST = 'LIST';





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
     * @var FileType[]
     */
    protected $acceptedTypes = array();

    /**
     * @var bool $browseLocal Upload Allow user to browse their local PC
     *                         for the file to upload.
     */
    protected $browseLocal = false;

    /**
     * @var string $caption1 Upload and List: The primary caption to display
     *                        on the form page.
     */
    protected $caption1 = NULL;

    /**
     * @var string $caption2 Upload and List: The secondary caption to display
     *                        on the form page.
     */
    protected $caption2 = NULL;

    /**
     * @var string $clientId Upload and List: The unique identifier for the
     *                        client PC requesting the form.
     */
    protected $clientId = NULL;

    /**
     * @var string $dbLinkFile Upload and List: The absolute path to the file
     *                          that is created upon successful key creation to
     *                          pass the key string back to the calling DB
     *                          processing.
     */
    protected $dbLinkFile = NULL;

    /**
     * @var string $destinationDir Upload: The absolute path to the location
     *                              where the uploaded file is to be saved.
     */
    protected $destinationDir = NULL;

    /**
     * @var string $destinationFile Upload: The file name to which the uploaded
     *                               file will be named upon being saved to the
     *                               server.
     */
    protected $destinationFile = NULL;

    protected $destinationFilePath = NULL;

    /**
     * @var array $fileTypes Upload: The file type(s) accepted for upload.
     */
    protected $fileTypes = array();

    /**
     * @var string $key Upload and List: The random alpha-numeric string that
     *                   is generated to identify an upload or list session.
     */
    protected $key = NULL;

    /**
     * @var string $keyFile Upload and List: The absolute path of the file that
     *                       stores information for the upload or list session
     *                       throughout the life of the session.
     */
    protected $keyFile = NULL;

    /**
     * @var string $listPath List: The absolute path to the directory which is
     *                        to be made available for listing to the client.
     */
    protected $listPath = NULL;

    /**
     * @var string $processingVersion Upload and List: The version number of
     *                                 the DB processing that made the session
     *                                 request.
     */
    protected $processingVersion = NULL;

    /**
     * @var string $showItem Upload and List: The procedure requested by the
     *                        client.
     */
    protected $showItem = NULL;

    /**
     * @var string $sourcePath Upload: The absolute path on the server which
     *                          identifies a directory holding files that can
     *                          be uploaded from server files rather than
     *                          files on the client's local PC.  This feature
     *                          is not currently functional.
     */
    protected $sourcePath = NULL;

    protected $successMessage = false;

    /**
     * @var string $view Upload and List: The view file that will be returned
     *                    to the client for the requested procedure.
     */
    protected $view = NULL;

    protected $whichUtility = NULL;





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
            'browseLocal',
            'caption1',
            'caption2',
            'clientId',
            'dbLinkFile',
            'destinationDir',
            'destinationFile',
            'fileTypes',
            'key',
            'listPath',
            'processingVersion',
            'sourcePath',
            'whichUtility',
        );

    }





    public function __construct()
    {

        $this->loadLibraries();

        $this->setProperties();

        $this->doGarbageCollection();

        switch ($this->showItem) {

            case 'fileDownload':

                $this->readKeyFile();

                /*
                 * If no errors were encountered while reading the key file,
                 * reset the mtime of the key file to keep the session alive
                 * and then return the requested file for download.  If there
                 * were errors, display the error page.
                 */
                if (sizeof($this->errors) == 0) {

                    $this->resetMTimeOfKeyFile(time());

                    $this->returnFile(checkArgs('fileName', 'get'), 'download');

                } else {

                    $this->view = 'fileUtilityError';

                }

                break;

            case 'filePreviewCode':

                $this->readKeyFile();

                /*
                 * If no errors were encountered while reading the key file,
                 * reset the mtime of the key file to keep the session alive
                 * and then return the code necessary to embed the requested
                 * file into the web page for preview. If there
                 * were errors, display them instead.
                 */
                if (sizeof($this->errors) == 0) {

                    $this->resetMTimeOfKeyFile(time());

                    print ''
                        . '<object data="/file-utility/preview/' . $this->key
                        . '/' . checkArgs('fileName') . '/"'
                        . ' type="' . $this->getMimeType(checkArgs('fileName')) . '"'
                        . ' width="100%" height="100%">'
                        . ' <p><strong>Your browser does not support previewing'
                        . ' files of this type.  You can download the file by'
                        . ' clicking the download button.</p></strong>'
                        . '</object>';

                } else {

                    foreach ($this->errors as $error) {

                        print '<div class="alert alert-danger">' . $error
                            . '</div>';

                    }

                }

                break;

            case 'filePreview':

                $this->readKeyFile();

                $this->returnFile(checkArgs('fileName', 'get'), 'preview');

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

                if (sizeof($this->errors) == 0) {

                    $this->validateData(self::METHOD_LIST);

                }

                if (sizeof($this->errors) == 0) {

                    $this->view = 'fileUtilityListMain';

                } else {

                    $this->view = 'fileUtilityError';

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

                    $this->view = 'fileUtilityCloseStatus';

                } else {

                    $this->view = 'fileUtilityError';

                }

                break;

            case 'uploadFileSave':

                $this->readKeyFile();

                $this->buildDestinationFilePath();

                if (sizeof($_FILES) > 0) {

                    $this->moveFile($_FILES['uploadFile']['tmp_name'], true);

                } else {

                    $this->moveFile(
                        checkArgs('fileName', 'post', NULL),
                        false
                    );

                }


                /*
                 * Return the status message to the client:
                 *   - SUCCESS: The file was successfully saved to the server
                 *   - SUCCESS-CLOSE: The file was successfully saved to the
                 *         server and it was a single file session so the
                 *         session should be closed.
                 *   - FAIL: The file was not successfully saved to the server
                 */
                if (file_exists($this->destinationFilePath)) {

                    if (is_null($this->destinationFile)) {

                        print 'SUCCESS';

                    } else {

                        print 'SUCCESS-CLOSE';

                    }


                } else {

                    print 'FAIL';

                }

                break;

            case 'uploadMain':

                $this->readKeyFile();

                $this->deleteDBLinkFile();

                if (sizeof($this->errors) == 0) {

                    $this->validateData(self::METHOD_UPLOAD);

                }

                if (sizeof($this->errors) == 0) {

                    if (!is_null($this->getOpenKeyForClient(self::METHOD_UPLOAD))
                        && $this->getOpenKeyForClient(self::METHOD_UPLOAD) != $this->key
                    ) {

                        $this->errors[] = 'You have another File Upload session'
                            . ' open. You have to'
                            . ' <a href="#" class="btn-close-session"'
                            . ' data-key="' . $this->getOpenKeyForClient(self::METHOD_UPLOAD) . '">'
                            . 'close that session</a> before you can open this session.';

                    } else {

                        $this->markSessionOpen();

                    }

                } else {

                    /*
                     * For all error _except_ the "another session is open"
                     * error, delete the key file which will close this session.
                     * The session should not be closed on the "other session"
                     * error because the user needs to have the opportunity to
                     * close that other session and return to this session.
                     */
                    $this->deleteKeyFile($this->key);

                }

                if (sizeof($this->errors) == 0) {

                    $this->view = 'fileUtilityUploadMain';

                } else {

                    $this->view = 'fileUtilityError';

                }

                break;

        }

        if (!is_null($this->view)) {

            include HA_RESOURCES . '/views/' . $this->view . '.php';

        }

    }















    /**
     * Build the absolute path including file name for the uploaded file
     * should be saved on the server. The destination file is stored in the
     * destinationFile property.
     *
     * The directory where the file is saved is the destinationDir stored in
     * the key file. If the destinationFile is set in the key file, that value
     * is used as the file name.  If it doesn't have an extension, the
     * extension of the uploaded (or transferred if using the source dir
     * feature) file is used.  If the destinationFile is not set in the key
     * file, the file name of the uploaded (or transferred if using the source
     * dir feature) file is used.
     */
    protected function buildDestinationFilePath()
    {

        $extension = $this->getExtension($this->destinationFile);
        $file = NULL;

        if (is_null($extension)) {

            if (sizeof($_FILES) > 0) {

                $file = $_FILES['uploadFile']['name'];
                $extension = $this->getExtension($file);

            } else {

                $extension = $this->getExtension(checkArgs('fileName'));
                $file = checkArgs('fileName');

            }

        }

        if (!is_null($this->destinationFile)) {

            $this->destinationFilePath = $this->destinationDir . '/'
                . $this->destinationFile
                . (is_null($this->getExtension($this->destinationFile)) ? '.' . strtolower($extension) : '');

        } else {

            $this->destinationFilePath = $this->destinationDir . '/' . $file;

        }

    }

    /**
     * Constructs the absolute path to the key file and sets the key file
     * property. If the key value is not set, the path is not constructed
     * and the key file property is not set.
     */
    protected function buildKeyFilePath()
    {

        if (!is_null($this->key)) {

            $this->keyFile = self::KEY_DIR . '/' . $this->key . '.kef';

        }

    }

    /**
     * Determines if the provided file extension indicates a file type that can
     * be previewed in the browser.
     *
     * @param $extension
     *
     * @return bool
     */
    protected function canPreviewFileType($extension)
    {

        $pattern = '/^csv|djv|djvu|gif|jpg|jpeg|pdf|png|txt$/';

        if (preg_match($pattern, $extension)) {

            return true;

        }

        return false;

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
        $files = glob(self::KEY_DIR . '/fa-keyFile-*.dat');

        foreach ($files as $file) {

            if ((time() - filemtime($file)) > (15 * 60)) {

                unlink($file);

            }

        }
        $files = glob(self::KEY_DIR . '/fl-keyFile-*.dat');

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

    /**
     * Generate the random 64 character alphanumeric key and set the key
     * property. Once the key is generated, the buildKeyFilePath method is
     * called to build the path to the key file.
     */
    protected function generateNewKey()
    {

        $chars = 'A0B1C2D3E4F5G6H7I8J9K0L1M2N3O4P5Q6R7S8T9U0V1W2X3Y4Z5';

        while(strlen($this->key) < 64) {

            $this->key .= $chars[mt_rand(0, strlen($chars) - 1)];

        }

        $this->buildKeyFilePath();

    }

    /**
     * Determines the types of files that are to be accepted for upload
     * and returns the mime type or file extension list as a string. This
     * information is used by the DropZone library to perform client side
     * validation of the file the client selects. The file type is determined
     * by analyzing the file types or destination file values.
     *
     * @return string
     */
    protected function getAcceptedFileTypePattern()
    {

        $types = array();

        /*
         * Determine the file types accepted by this execution by analyzing the
         * fileTypes property.  If the list of accepted file types is not set but
         * the destination file is, use the destination file to determine the
         * accepted file type. If neither of those are set, all file types
         * accepted by this application will be used.
         */
        if (sizeof($this->fileTypes)) {

            $files = $this->fileTypes;

        } elseif (!is_null($this->destinationFile)) {

            $files[] = $this->destinationFile;

        } else {

            $files = array();

        }

        /*
         * Loop through each of the accepted file types and determine that
         * type's Dropzone accept pattern.
         */
        if (sizeof($files) > 0) {

            foreach ($files as $file) {

                foreach ($this->acceptedTypes as $acceptedType) {

                    if (preg_match($acceptedType->getTypePattern(), $file)) {

                        $types[] = $acceptedType->getAcceptPattern();

                    }

                }

            }

        } else {

            foreach ($this->acceptedTypes as $acceptedType) {

                $types[] = $acceptedType->getAcceptPattern();

            }

        }

        return implode(',', $types);

    }

    /**
     * Analyzes the passed file to determine its extension and returns it.
     *
     * @param string $file
     *
     * @return string
     */
    protected function getExtension($file)
    {

        /*
         * Return the extension of the passed file path string.  You can't use
         * the preferred pathinfo here because the file most likely does not
         * exist on the server yet.
         */
        $parts = explode('.', $file);

        /*
         * Build a regular expression pattern of all the accept file type
         * extensions.
         */
        $types = array();
        foreach ($this->acceptedTypes as $acceptedType) {

            $types[] = $acceptedType->getType();

        }

        /*
         * If the provided file has more than one 'part', the last part is
         * the file extension.  If it only has one 'part', it means there
         * wasn't a period in the file name anywhere so it technically doesn't
         * have an extension.
         */
        $pattern = '/' . implode('|', $types) . '$/i';
        if (preg_match($pattern, end($parts)) and sizeof($parts) > 1) {

            return end($parts);

        }

        return NULL;

    }

    /**
     * Determines information about the provided file and returns it as a
     * stdClass object. If provided file does not exist, an empty stdClass
     * is returned.
     *
     * @param $file
     *
     * @return object
     */
    protected function getFileInfo($file)
    {

        if (!file_exists($file)) {

            return new stdClass;

        }

        $info = pathinfo($file);

        /*
         * For older versions of PHP, add the filename information to the
         * information array before adding it to the return array.
         */
        if (version_compare(PHP_VERSION, '5.2.0') < 0) {

            $info['filename']
                = basename($info['basename'], '.' . $info['extension']);

        }

        $infoObject = new StdClass;
        $infoObject->directory = $info['dirname'];
        $infoObject->fileName = $info['basename'];
        $infoObject->baseName = $info['filename'];
        $infoObject->extension = $info['extension'];
        $infoObject->fullPath = $file;
        $infoObject->sizeRaw = filesize($file);
        $infoObject->size = haFileSize($file, 2);
        $infoObject->mimeType = $this->getMimetype($file);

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

        foreach ($this->acceptedTypes as $acceptedType) {

            if (preg_match($acceptedType->getTypePattern(), $type)) {

                return $acceptedType->getMimeType();

            }

        }

        return NULL;

    }

    /**
     * Check all existing key files to determine if there is a session of this
     * type (indicated by the $which parameter) open for this client ID. If the
     * client ID has a session open for this session type, the key ID of that
     * session is returned.  If the client ID does not have a session open for,
     * this session type, NULL is returned.
     *
     * @param string $which
     *
     * @return string
     */
    protected function getOpenKeyForClient($which)
    {

        $openKey = NULL;

        $files = glob(self::KEY_DIR . '/*.kef');

        foreach ($files as $file) {

            if (!is_null($openKey)) {

                continue;

            }

            if (!preg_match('/\/([A-Z0-9]{64})\.kef/', $file, $matches)) {

                continue;

            }

            $key = $matches[1];

            $keyH = fopen($file, 'r');
            $dataString = fread($keyH, filesize($file));
            fclose($keyH);

            $data = json_decode($dataString);

            if ($data->clientId == $this->clientId
                && isset($data->currentlyOpen) && $data->currentlyOpen == 1
                && isset($data->whichUtility) && $which == $data->whichUtility
            ) {

                $openKey = $key;

            }

        }

        return $openKey;

    }


    /**
     * Fetches the list of files in the configured source path and returns them
     * as an array of objects. If the configured source path does not exist or
     * is not a directory, an empty array is returned.
     *
     * @return object[]
     */
    protected function listFilesInPath()
    {

        if (!is_null($this->sourcePath) && is_dir($this->sourcePath)) {

            $path = $this->sourcePath . '/';

        } elseif (!is_null($this->listPath) && is_dir($this->listPath)) {

            $path = $this->listPath . '/';

        } else {

            return array();

        }

        /*
         * When fetching the file list for the upload utility, check if file
         * any file types are specified or if a destination file is provided
         * and it has an extension.  If so, create a pattern  so that only
         * files of that type are returned.
         */
        if (sizeof($this->fileTypes) > 0) {

            $path .= '*.{' . implode(',', $this->fileTypes) . '}';

        } elseif (!is_null($this->getExtension($this->destinationFile))) {

            $path .= '*.'  . $this->getExtension($this->destinationFile);

        } else {

            $path .= '*';

        }

        $files = glob($path, GLOB_BRACE);

        $return = array();

        foreach ($files as $file) {

            if (is_dir($file)) {

                continue;

            }

            $return[] = $this->getFileInfo($file);

        }

        return $return;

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
     * Updates the key file, sets the currently open flag to true, and then
     * writes and closes the key file.
     */
    protected function markSessionOpen()
    {

        $keyR = fopen($this->keyFile, 'r');
        $dataString = fread($keyR, filesize($this->keyFile));
        fclose($keyR);

        $data = json_decode($dataString);

        $data->currentlyOpen = 1;

        $dataString = json_encode($data);

        $keyW = fopen($this->keyFile, 'w');
        fwrite($keyW, $dataString);
        fclose($keyW);

    }

    /**
     * Moves the uploaded or selected file to the destination file location.
     * The passed 'uploaded' parameter determines if the file was uploaded or
     * if it's a file on the server. If the destination file already exists
     * an attempt to delete it is made. If cannot be deleted, an error is
     * set and false is returned. If, after the file is moved, the destination
     * file still does not exist, an error is set and false is returned. If
     * everything completes successfully, true is returned.
     *
     * @param $source
     * @param $uploaded
     *
     * @return bool
     */
    protected function moveFile($source, $uploaded)
    {

        if (file_exists($this->destinationFilePath)) {

            unlink($this->destinationFilePath);

            if (file_exists($this->destinationFilePath)) {

                $this->errors[] = 'Existing file could not be deleted.';

                return false;

            }

        }

        if ($uploaded) {

            move_uploaded_file($source, $this->destinationFilePath);

        } else {

            rename($source, $this->destinationFilePath);

        }

        if (file_exists($this->destinationFilePath)) {

            chmod($this->destinationFilePath, 0775);

        } else {

            $this->errors[] = 'File could not be saved.';
            return false;

        }

        return true;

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

                $this->{$key} = $value != '' ? $value : NULL;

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

        $info = $this->getfileInfo($this->listPath . '/' . $file);

        /*
         * Increase the maximum script execution time in case the requested
         * file is very large.
         */
        set_time_limit(900);

        if (file_exists($this->listPath . '/' . $file)) {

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

        $this->browseLocal = checkArgs('browseLocal') == '1' ? true : false;
        $this->caption1 = checkArgs('caption1') != ''
            ? checkArgs('caption1') : NULL;
        $this->caption2 = checkArgs('caption2') != ''
            ? checkArgs('caption2') : NULL;
        $this->clientId = checkArgs('clientId') != ''
            ? checkArgs('clientId') : NULL;
        $this->dbLinkFile = checkArgs('dbLinkFile') != ''
            ? checkArgs('dbLinkFile') : NULL;
        $this->destinationDir = checkArgs('destinationDir') != ''
            ? checkArgs('destinationDir') : NULL;
        $this->destinationFile = checkArgs('destinationFile') != ''
            ? checkArgs('destinationFile') : NULL;
        $this->fileTypes = checkArgs('fileTypes') != ''
            ? explode(';', checkArgs('fileTypes')) : array();
        $this->key = checkArgs('key', 'post', checkArgs('key', 'get', NULL));
        $this->listPath = checkArgs('listPath') != ''
            ? checkArgs('listPath') : NULL;
        $this->processingVersion = checkArgs('processingVersion') != ''
            ? checkArgs('processingVersion') : NULL;
        $this->showItem = checkArgs(
            'showItem',
            'post',
            checkArgs('showItem', 'get', NULL)
        );
        $this->sourcePath = checkArgs('sourcePath') != ''
            ? checkArgs('sourcePath') : NULL;
        $this->successMessage = checkArgs('successMessage', 'get') == 1
            ? true : false;
        $this->whichUtility = checkArgs('whichUtility', 'get', NULL);

        if (strlen($this->destinationDir) > 1) {

            $this->destinationDir = rtrim($this->destinationDir, '/');

        }

        if (strlen($this->sourcePath) > 1) {

            $this->sourcePath = rtrim($this->sourcePath, '/');

        }

        if (strlen($this->listPath) > 1) {

            $this->listPath = rtrim($this->listPath, '/');

        }

        /*
         * Build the accepted file types array. These are the global file types
         * that the application accepts for upload. If the run instance is
         * configured to accept a file type that is not included here, that
         * file type will not be accepted.
         */
        $types = array(
            'avi',
            'bmp',
            'csv',
            'djv',
            'doc',
            'docx',
            'eml',
            'flv',
            'gif',
            'htm',
            'jpg',
            'mp3',
            'mp4',
            'mpg',
            'msg',
            'pdf',
            'png',
            'rtf',
            'txt',
            'wav',
            'wma',
            'wmv',
            'xls',
            'xlsx',
            'zip'
        );
        foreach ($types as $type) {

            $this->acceptedTypes[$type] = new FileType($type);

        }

        $this->buildKeyFilePath();

    }

    /**
     * Determines if the data required for the provided utility method (upload
     * or list) is present in the key file.  If any required information is
     * not set or the provided method value is not valid, the appropriate
     * error messages are set and false is returned. If all required information
     * is present for the provided method, true is returned.
     *
     * @param $method
     *
     * @return bool
     */
    protected function validateData($method)
    {

        if ($method == self::METHOD_UPLOAD) {

            if (is_null($this->clientId)) {

                $this->errors[] = 'The client ID is required but was not'
                    . ' provided in the key file.';

            }

            if (is_null($this->destinationDir)) {

                $this->errors[] = 'The destination directory is required but was'
                    . ' not provided in the key file.';

            } elseif (!file_exists($this->destinationDir)) {

                $this->errors[] = 'The destination directory ('
                    . $this->destinationDir  .') does not exist on the'
                    . ' server.';

            } elseif (sizeof($this->fileTypes) > 0) {

                $accepted = array();
                foreach ($this->fileTypes as $type) {

                    if (isset($this->acceptedTypes[$type])) {

                        $accepted[] = $type;

                    }

                }

                if (sizeof($accepted) == 0) {

                    if (sizeof($this->fileTypes) == 1) {

                        $this->errors[] = 'The configured file type ('
                            . $this->fileTypes[0] . ') is not an acceptable'
                            . ' file type.';

                    } else {

                        $this->errors[] = 'None of the configured file types ('
                            . implode(', ', $this->fileTypes) . ') are'
                            . ' acceptable file types.';

                    }

                }

            }

        } elseif ($method == self::METHOD_LIST) {

            if (is_null($this->clientId)) {

                $this->errors[] = 'The client ID is required but was not'
                    . ' provided in the key file.';

            }

            if (is_null($this->listPath)) {

                $this->errors[] = 'The source path is required but was not'
                    . ' provided in the key file.';

            }

        } else {

            $this->errors[] = 'The data check method is not valid.';

        }

        if (sizeof($this->errors) > 0) {

            return false;

        }

        return true;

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

        $keyH = fopen($this->dbLinkFile, 'w');

        if (sizeof($this->errors) == 0) {

            fwrite($keyH, '"SUCCESS","' . $this->key . '"' . "\n");

        } else {

            fwrite($keyH, '"ERROR: ' . $this->errors[0] . '","' . $this->key . '"' . "\n");

        }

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

class FileType
{

    /**
     * The pattern string used by the Dropzone client when filtering file types
     * for upload.
     *
     * @var string $acceptPattern
     */
    protected $acceptPattern = NULL;

    /**
     * The mime type of the file.
     *
     * @var string $mimeType
     */
    protected $mimeType = NULL;

    /**
     * The type (extension) of the file.
     *
     * @var string $type
     */
    protected $type = NULL;

    /**
     * The regular expression used to validate and identify the file type by
     * the file name or extension.
     *
     * @var string $typePattern
     */
    protected $typePattern = NULL;




    public function __construct($type)
    {

        switch ($type) {

            case 'avi':

                $this->acceptPattern = '.avi';
                $this->mimeType = 'video/x-msvideo';
                $this->typePattern = '/avi$/i';

                break;

            case 'bmp':

                $this->acceptPattern = '.bmp';
                $this->mimeType = 'image/bmp';
                $this->typePattern = '/bmp$/i';

                break;

            case 'csv':

                $this->acceptPattern = '.csv';
                $this->mimeType = 'text/csv';
                $this->typePattern = '/csv$/i';

                break;

            case 'djv':

                $this->acceptPattern = '.djv,.djvu';
                $this->mimeType = 'image/vnd.djvu';
                $this->typePattern = '/djv|djvu$/i';

                break;

            case 'doc':

                $this->acceptPattern = '.doc';
                $this->mimeType = 'application/msword';
                $this->typePattern = '/doc$/i';

                break;

            case 'docx':

                $this->acceptPattern = '.docx';
                $this->mimeType = 'application/vnd.openxmlformats-officedocument'
                    . '.wordprocessingml.document';
                $this->typePattern = '/docx$/i';

                break;

            case 'eml':

                $this->acceptPattern = '.eml';
                $this->mimeType = 'message/rfc822';
                $this->typePattern = '/eml$/i';

                break;

            case 'exe':

                $this->acceptPattern = '.exe';
                $this->mimeType = 'application/octet-stream';
                $this->typePattern = '/exe$/i';

                break;

            case 'flv':

                $this->acceptPattern = '.flv';
                $this->mimeType = 'video/x-flv';
                $this->typePattern = '/flv$/i';

                break;


            case 'gif':

                $this->acceptPattern = 'image/gif';
                $this->mimeType = 'image/gif';
                $this->typePattern = '/gif$/i';

                break;

            case 'htm':

                $this->acceptPattern = '.html,.htm';
                $this->mimeType = 'text/html';
                $this->typePattern = '/htm(l)?$/i';

                break;

            case 'jpg':

                $this->acceptPattern = 'image/jpeg';
                $this->mimeType = 'image/jpeg';
                $this->typePattern = '/jp(e)?g$/i';

                break;

            case 'mp3':

                $this->acceptPattern = '.mp3';
                $this->mimeType = 'audio/mpeg3';
                $this->typePattern = '/mp3$/i';

                break;

            case 'mp4':

                $this->acceptPattern = '.mp4';
                $this->mimeType = 'video/mp4';
                $this->typePattern = '/mp4$/i';

                break;

            case 'mpg':

                $this->acceptPattern = '.mpg,.mpeg';
                $this->mimeType = 'video/mpeg';
                $this->typePattern = '/mp(e)?g$/i';

                break;

            case 'msg':

                $this->acceptPattern = '.msg';
                $this->mimeType = 'application/vnd.ms-outlook';
                $this->typePattern = '/msg$/i';

                break;

            case 'pdf':

                $this->acceptPattern = '.pdf';
                $this->mimeType = 'application/pdf';
                $this->typePattern = '/pdf$/i';

                break;

            case 'png':

                $this->acceptPattern = 'image/png';
                $this->mimeType = 'image/png';
                $this->typePattern = '/png$/i';

                break;

            case 'rtf':

                $this->acceptPattern = '.rtf';
                $this->mimeType = 'application/rtf';
                $this->typePattern = '/rtf$/i';

                break;

            case 'tar':

                $this->acceptPattern = '.tar';
                $this->mimeType = 'application/x-tar';
                $this->typePattern = '/tar$/i';

                break;

            case 'tif':

                $this->acceptPattern = '.tif,.tiff';
                $this->mimeType = 'image/tiff';
                $this->typePattern = '/tif(f)?$/i';

                break;

            case 'txt':

                $this->acceptPattern = '.txt';
                $this->mimeType = 'text/plain';
                $this->typePattern = '/txt$/i';

                break;

            case 'wma':

                $this->acceptPattern = '.wma';
                $this->mimeType = 'audio/x-ms-wma';
                $this->typePattern = '/wma$/i';

                break;

            case 'wav':

                $this->acceptPattern = '.wav';
                $this->mimeType = 'audio/vnd.wav';
                $this->typePattern = '/wav$/i';

                break;

            case 'wmv':

                $this->acceptPattern = '.wmv';
                $this->mimeType = 'video/x-ms-wmv';
                $this->typePattern = '/wmv$/i';

                break;

            case 'xls':

                $this->acceptPattern = '.xls';
                $this->mimeType = 'application/vnd.ms-excel';
                $this->typePattern = '/xls$/i';

                break;

            case 'xlsx':

                $this->acceptPattern = '.xlsx';
                $this->mimeType = 'application/vnd.openxmlformats-officedocument'
                    . '.spreadsheetml.sheet';
                $this->typePattern = '/xlss$/i';

                break;

            case 'zip':

                $this->acceptPattern = 'application/zip,.gz,.Z';
                $this->mimeType = 'application/zip';
                $this->typePattern = '/zip$/i';

                break;

            default:

                return false;

                break;

        }

        $this->type = $type;

        return true;

    }

    /**
     * @return string
     */
    public function getAcceptPattern()
    {

        return $this->acceptPattern;

    }

    /**
     * @return string
     */
    public function getMimeType()
    {

        return $this->mimeType;

    }

    /**
     * @return string
     */
    public function getType()
    {

        return $this->type;

    }

    /**
     * @return string
     */
    public function getTypePattern()
    {

        return $this->typePattern;

    }

}

?>