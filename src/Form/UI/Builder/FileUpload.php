<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Form\UI\Builder;

use Devgeek\BeaconAdmin\Form\Domain\UploadTarget;

class FileUpload extends Hidden
{
    private ?UploadTarget $upload = null;

    #[\Override]
    protected function uploadTarget(): ?UploadTarget
    {
        return $this->upload;
    }

    public function target(UploadTarget $target): static
    {
        $this->upload = $target;

        return $this;
    }
}
