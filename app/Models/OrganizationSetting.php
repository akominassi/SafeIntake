<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrganizationSetting extends Model
{
    protected $fillable = ['name', 'public_key', 'key_fingerprint', 'key_created_on'];

    protected function casts(): array
    {
        return ['key_created_on' => 'date'];
    }

    public static function current(): self
    {
        return static::query()->first() ?? new static;
    }

    public function hasKey(): bool
    {
        return ! empty($this->public_key) && ! empty($this->key_fingerprint);
    }

    public function displayName(): string
    {
        return $this->name ?: __('ui.default_org_name');
    }
}
