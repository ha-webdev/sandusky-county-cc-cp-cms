<table class="table table-striped">

    <?php foreach ($this->listFilesInPath() as $file) { ?>

        <tr>
            <td><?php print $file->fileName; ?></td>
            <td><?php print $file->size; ?></td>
            <td>
                <button class="btn btn-default btn-download"
                        title="Click to download this file"
                        data-toggle="tooltip"
                        data-file-name="<?php print $file->fileName; ?>"
                        data-key="<?php print $this->key; ?>"
                        data-placement="left">
                    <span class="fa fa-fw fa-download"></span>
                </button>
                <button class="btn btn-default btn-preview
                        <?php print (!$this->canPreviewFileType($file->extension) ? 'disabled' : ''); ?>"
                        <?php if ($this->canPreviewFileType($file->extension)) { ?>
                        title="Click to preview this file"
                        <?php } else { ?>
                        title="This file type cannot be previewed in your browser"
                        <?php } ?>
                        data-toggle="tooltip"
                        data-file-name="<?php print $file->fileName; ?>"
                        data-key="<?php print $this->key; ?>"
                        data-mime-type="<?php print $file->mimeType; ?>"
                        data-placement="left">
                    <span class="fa fa-fw fa-search"></span>
                </button>
            </td>
        </tr>

    <?php } ?>

</table>