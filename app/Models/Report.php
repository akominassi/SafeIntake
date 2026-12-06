<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Report extends Model
{
    use HasUuids;

    public const STATUSES = ['received', 'in_review', 'closed'];

    public $timestamps = false;

    protected $fillable = [
        'lookup_id',
        'code_hash',
        'status',
        'key_fingerprint',
        'wrapped_key',
        'payload_iv',
        'payload_ciphertext',
        'attachment_iv',
        'attachment_size',
        'received_on',
        'status_changed_on',
    ];

    protected $hidden = ['code_hash', 'lookup_id'];

    protected function casts(): array
    {
        return [
            'received_on' => 'date',
            'status_changed_on' => 'date',
            'attachment_size' => 'integer',
        ];
    }

    public function hasAttachment(): bool
    {
        return $this->attachment_iv !== null;
    }

    /** Encrypted attachments live outside the web root, as raw ciphertext. */
    public function attachmentPath(): string
    {
        return 'reports/'.$this->id.'.bin';
    }

    public function deleteAttachment(): void
    {
        Storage::disk('local')->delete($this->attachmentPath());
    }
}
