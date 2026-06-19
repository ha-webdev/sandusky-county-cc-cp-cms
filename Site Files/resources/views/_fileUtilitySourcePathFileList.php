<table class="table table-striped">

    <?php foreach ($this->listFilesInPath() as $file) { ?>

        <tr>
            <td>
                <?php print $file->fileName; ?>
            </td>
            <td>
                <?php print $file->size; ?>
            </td>
            <td>
                <button class="btn btn-default"
                        title="Click to use this file. This will MOVE the file into the destination location."
                        data-toggle="tooltip"
                        data-file-name="<?php print $file->fileName; ?>"
                        data-key="<?php print $this->key; ?>"
                        data-placement="left">
                    <span class="fa fa-fw fa-upload"></span>
                </button>
            </td>
        </tr>

    <?php } ?>

</table>