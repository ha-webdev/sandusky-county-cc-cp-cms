<?php include HA_RESOURCES . '/views/_fileUtilityHeader.php'; ?>

<?php
/*
 * Limit the file type(s) accepted by the dropzone form to the type of the
 * defined destination file.
 */
?>

<div id="modalConfirm" class="modal fade">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"
                        aria-hidden="true">&times;
                </button>
                <h4 class="modal-title">Confirm</h4>
            </div>
            <div class="modal-body">
                <p>
                    Are you sure you want to upload the selected file
                    (<span class="file-name"></span>)?  If you say
                    &quot;Yes&quot; the file will be <em>moved</em> from the
                    source location to the destination location.
                </p>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default btn-confirm-yes"
                        data-dismiss="modal">Yes</button>
                <button type="button" class="btn btn-default btn-confirm-no"
                        data-dismiss="modal">No</button>
            </div>
        </div>
    </div>
</div>

<!--<div class="row">-->

    <div class="col-lg-10 col-lg-push-1">

        <div class="panel panel-info">

            <div class="panel-heading">
                <div class="row">
                    <div class="col-sm-10 col-caption-primary text-center">
                        <h3><?php print $this->caption1; ?></h3>
                    </div>
                    <div class="col-sm-2 col-session-message text-center"></div>
                </div>

            </div>
            <div class="panel-body">

                <div class="row">
                    <div class="col col-sm-12 text-center">
                        <h4><?php print $this->caption2; ?></h4>
                    </div>
                </div>

                <div class="row">
                    <div class="col col-sm-12 col-message text-center">
                        <!-- Placeholder for the status messages -->
                    </div>
                </div>

                <?php if ($this->browseLocal) { ?>
                <form action="/file-utility/upload/save/" method="post"
                      enctype="multipart/form-data" class="dropzone"
                      id="formDropzone">
                    <input type="hidden" name="key"
                           value="<?php print $this->key; ?>">
                    <input type="hidden" name="destinationFile" value="" />
                </form>
                <?php } ?>

                <?php if ($this->browseLocal && !is_null($this->sourcePath)) { ?>

                    <?php /* ?>
                    <?php // TODO: Source Path feature unavailable; see note in FileUtility class
                    <div class="row mt-4">

                        <div class="col col-lg-12 text-center">
                            <h4>...or...</h4>
                        </div>

                    </div>

                    <?php */ ?>

                <?php } ?>

                <?php if (!is_null($this->sourcePath)) { ?>

                    <?php /* ?>
                    <?php // TODO: Source Path feature unavailable; see note in FileUtility class
                    <div class="row mt-4">
                        <div class="col col-lg-12">
                    <?php if (is_dir($this->sourcePath)) { ?>

                        <div class="well well-source-path-container">
                            <h4>Select a file that is already on the server</h4>
                            <div class="panel panel-default">
                                <div class="container-fluid container-upload-file-list container-scroll container-scroll-3">

                                    <?php include HA_RESOURCES . '/views/_fileUtilitySourcePathFileList.php'; ?>

                                </div>

                                    <!--
                                    <div class="col col-xs-4 col-sm-3 col-md-2 my-3 text-center">
                                        <div class="icon">
                                            <span class="fa fa-fw fa-5x fa-file-o"></span>
                                            <div class="caption"><?php print $file['basename']; ?></div>
                                        </div>

                                    </div>
                                    -->

                            </div>
                        </div>

                    <?php } else { ?>

                        <div class="alert alert-danger">
                            The configured source directory does not exist on
                            the server.
                        </div>

                    <?php } ?>
                        </div>
                    </div>

                    <?php */ ?>
                <?php } ?>
            </div>

            <div class="panel-footer">

                <div class="row">
                    <div class="col col-xs-12 col-sm-4 col-sm-push-4 col-md-2 col-md-push-5 text-center">
                        <a href="/file-utility/close/<?php print $this->key; ?>/" class="btn btn-primary btn-block">All Done</a>
                    </div>
                </div>

            </div>

        </div>

    </div>

<!--</div>-->

<?php include HA_RESOURCES . '/views/_fileUtilityFooter.php'; ?>
