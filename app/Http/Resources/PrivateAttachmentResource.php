<?php

namespace App\Http\Resources;

use App\Models\Admin;
use App\Models\Attachment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A sensitive file (payment proof, identity document). Only admins get a download link,
 * which points to the authenticated download route; there is never a public URL.
 *
 * @mixin Attachment
 */
class PrivateAttachmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'collection' => $this->collection,
            'original_name' => $this->original_name,
            'mime_type' => $this->mime_type,
            'size' => $this->size,
            $this->mergeWhen($request->user() instanceof Admin, fn () => [
                'download_url' => route('admin.attachments.download', $this->id),
            ]),
        ];
    }
}
