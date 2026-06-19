<?php include HA_RESOURCES . '/views/_imageViewerHeader.php'; ?>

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
                <div class="col col-sm-12 col-caption-primary text-center">
                    <h3><?php print $this->caption1; ?></h3>
                </div>
            </div>
        </div>
        <div class="panel-body">

            <div class="row">
                <div class="col col-sm-12 text-center">
                    <h4><?php print $this->caption2; ?></h4>
                </div>
            </div>

            <div class="row mt-4">
                <div class="col col-lg-12 container--image-list"></div>
            </div>
        </div>

        <div class="panel-footer">

            <div class="row">
                <div class="col col-xs-12 col-sm-4 col-sm-push-4 col-md-2 col-md-push-5 text-center">
                    <a href="/image-viewer/close/<?php print $this->key; ?>/" class="btn btn-primary btn-block">All Done</a>
                </div>
            </div>

        </div>

    </div>

</div>

<input type="hidden" name="chunk" value="0"/>
<input type="hidden" name="key" value="<?php print $this->key; ?>"/>
<input type="hidden" name="chunkSize" value="<?php print $this->chunkSize; ?>"/>
<input type="hidden" name="fileCount" value="<?php print $this->fileCount; ?>"/>

<?php include HA_RESOURCES . '/views/_imageViewerFooter.php'; ?>
