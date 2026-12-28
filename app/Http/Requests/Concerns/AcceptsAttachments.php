<?php

namespace App\Http\Requests\Concerns;

trait AcceptsAttachments
{
    /** @return array<string, list<string>> */
    protected function attachmentRules(): array
    {
        $limits = config('portal.uploads');

        return [
            'attachments' => ['array', 'max:'.$limits['attachments_per_message']],
            'attachments.*' => [
                'file',
                'max:'.$limits['attachment_size'],
                'mimes:'.implode(',', $limits['attachment_types']),
            ],
        ];
    }
}
