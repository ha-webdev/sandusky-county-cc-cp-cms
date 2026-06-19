<?php include HA_RESOURCES . '/views/_fileUtilityHeader.php'; ?>

<div class="row">

    <div class="col-lg-10 col-lg-push-1">

        <div class="panel panel-info">

            <div class="panel-heading">
                <h3><span class="fa fa-check-circle"></span> Success</h3>
            </div>
            <div class="panel-body">
                <?php if ($this->successMessage) { ?>

                    Your file was successfully uploaded and your session has
                    been closed.  You can close this window.

                <?php } else { ?>

                    Thank you for closing your session.  You can close
                    this window.

                <?php } ?>

            </div>

        </div>

    </div>

</div>

<?php include HA_RESOURCES . '/views/_fileUtilityFooter.php'; ?>
