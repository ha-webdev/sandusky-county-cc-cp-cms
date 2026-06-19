<div class="container--image-chunk">

    <?php foreach ($this->files as $index => $info) { ?>

        <?php list($caption, $path) = explode('::::', trim($info)); ?>

        <?php $file = $this->getFileInfo($path); ?>

        <div class="panel panel-default">
            <div class="panel-heading">
                <h3><?php print $caption; ?></h3>
            </div>
            <div class="panel-body">
                <?php /* TODO: iframe seems to be the only way to embed pdf for IE and Edge ?>
                <object type="<?php print $this->getMimeType($file); ?>"
                        class="image-preview"
                        data="/image-viewer/preview/<?php print $this->key; ?>/<?php print $index; ?>/#view=FitH"
                        width="850" height="1100" style="height: calc(100vh - 250px);">
                        <embed src="/image-viewer/preview/<?php print $this->key; ?>/<?php print $index; ?>/#view=FitH"
                               class="image-preview"
                               style="width: 850px; height: calc(100vh - 250px);"></object>
                <?php */ ?>
                <?php if (!file_exists($path)) { ?>

                    <div class="alert alert-danger">
                        The requested file (<?php print $file->fileName; ?>)
                        could not be displayed.
                    </div>


                <?php } elseif (preg_match('/\.djv(u)?$/i', $file->fileName)) { ?>

                    <?php // DjVu Images cannot be embedded reliably with iFrame ?>

                    <object type="<?php print $file->mimeType; ?>"
                            class="image-preview"
                            data="/image-viewer/preview/<?php print $this->key; ?>/<?php print $index; ?>/?zoom=page">
                        <param name="zoom" value="page">
                    </object>

                <?php } else { ?>

                    <iframe class="image-preview"
                            src="/image-viewer/preview/<?php print $this->key; ?>/<?php print $index; ?>/#view=FitH">
                    </iframe>

                <?php } ?>

            </div>
        </div>

    <?php } ?>

</div>