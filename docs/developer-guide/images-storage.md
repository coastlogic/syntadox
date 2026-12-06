# Images & storage

Images are part of the editor workflow. Uploads are served through `/docs/media/...` by default. A `public/storage` symlink is not required.

| Stage | What happens |
| --- | --- |
| Editor paste / drop / upload | Temporary files |
| Save draft | Referenced temps move into the draft area |
| Publish | Referenced images move into the published tree |
| Unreferenced files | Pruned when no longer used |

Include documentation image storage in backups. A database dump is not enough.

The package ships a cleanup command for leftover temporary images; schedule it if you need periodic cleanup.

How authors insert and resize images is in [Editor Guide → Images](../editor-guide/editor-images.md).
