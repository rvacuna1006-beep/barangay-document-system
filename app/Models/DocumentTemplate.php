<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentTemplate extends Model
{
    protected $fillable = ['document_type_id','title','body','footer'];
    public function type(): BelongsTo { return $this->belongsTo(DocumentType::class, 'document_type_id'); }
}
