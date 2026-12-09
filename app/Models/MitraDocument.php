<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MitraDocument extends Model
{
    use HasFactory;

    protected $table = 'mitra_documents';

    protected $fillable = [
        'mitra_id',
        'type',
        'title',
        'document_number',
        'start_date',
        'end_date',
        'file_path',
        'description',
        'status',
        'created_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function mitra()
    {
        return $this->belongsTo(Mitra::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isPksUtama()
    {
        return $this->type === 'pks_utama';
    }

    public function isAddendum()
    {
        return $this->type === 'addendum';
    }
}
