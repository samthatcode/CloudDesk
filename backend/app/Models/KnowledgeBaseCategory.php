<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KnowledgeBaseCategory extends Model
{
    protected $fillable = [
        'organization_id',
        'parent_id',
        'name',
        'slug',
        'order',
    ];

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<KnowledgeBaseCategory, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(KnowledgeBaseCategory::class, 'parent_id');
    }

    /** @return HasMany<KnowledgeBaseCategory, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(KnowledgeBaseCategory::class, 'parent_id');
    }

    /** @return HasMany<KnowledgeBaseArticle, $this> */
    public function articles(): HasMany
    {
        return $this->hasMany(KnowledgeBaseArticle::class);
    }
}
