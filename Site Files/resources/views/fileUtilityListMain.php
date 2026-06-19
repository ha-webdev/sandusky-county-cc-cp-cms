<?php include HA_RESOURCES . '/views/_fileUtilityHeader.php'; ?>

<div id="modalPreview" class="modal fade">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"
                        aria-hidden="true">&times;
                </button>
                <h4 class="modal-title">File Preview</h4>
            </div>
            <div class="modal-body"></div>
        </div>
    </div>
</div>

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

            <div class="row mt-4">
                <div class="col col-lg-12">
                    <?php if (is_dir($this->listPath)) { ?>

                        <div class="panel panel-default">
                            <div class="container-fluid container-file-list container-scroll container-scroll-3">

                                <?php include HA_RESOURCES . '/views/_fileUtilityListPathFileList.php'; ?>

                            </div>
                        </div>

                    <?php } else { ?>

                        <div class="alert alert-danger">
                            The configured list directory does not exist
                            on the server.
                        </div>

                    <?php } ?>
                </div>
            </div>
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

<?php include HA_RESOURCES . '/views/_fileUtilityFooter.php'; ?>
