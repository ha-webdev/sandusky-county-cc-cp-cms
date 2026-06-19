<?php include HA_RESOURCES . '/views/_fileUtilityHeader.php'; ?>

<div class="row">

    <div class="col-lg-10 col-lg-push-1">

        <div class="panel panel-info">

            <div class="panel-heading">
                <h3>Error</h3>
            </div>
            <div class="panel-body">
                <?php foreach ($this->errors as $error) { ?>

                    <div class="alert alert-danger">
                        <?php print $error; ?>
                    </div>

                <?php } ?>
            </div>

        </div>

    </div>

</div>

<div class="row">
    <div class="col col-xs-12 col-sm-4 col-sm-push-4 col-md-2 col-md-push-5 text-center">
        <a href="/file-utility/close/<?php print $this->key; ?>/" class="btn btn-primary btn-block">All Done</a>
    </div>
</div>

<?php include HA_RESOURCES . '/views/_fileUtilityFooter.php'; ?>
