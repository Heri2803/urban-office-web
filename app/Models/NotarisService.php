<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NotarisService extends Model
{
    use HasFactory;

    protected $table = 'notaris_services';

    protected $fillable = [
        'code',
        'name',
        'category',
        'description',
        'base_price',
        'official_fee',
        'service_price_id',
        'notaris_fee',
        'estimated_days',
        'required_docs',
        'is_active',
        'show_in_manual_invoice',
        'sort_order',
    ];

    protected $casts = [
        'base_price'             => 'decimal:2',
        'official_fee'           => 'decimal:2',
        'notaris_fee'            => 'decimal:2',
        'estimated_days'         => 'integer',
        'required_docs'          => 'array',
        'is_active'              => 'boolean',
        'show_in_manual_invoice' => 'boolean',
        'sort_order'             => 'integer',
        'created_at'             => 'datetime',
        'updated_at'             => 'datetime',
    ];

    public function servicePrice()
    {
        return $this->belongsTo(ServicePrice::class, 'service_price_id');
    }

    public function requests(): HasMany
    {
        return $this->hasMany(NotarisServiceRequest::class, 'notaris_service_id');
    }

    /**
     * Scope layanan aktif
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order', 'asc');
    }

    /**
     * Scope berdasarkan kategori
     */
    public function scopeByCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }

    /**
     * Scope layanan yang aktif dan tampil sebagai opsi add-on di Modal Invoice Manual.
     */
    public function scopeManualInvoiceAddons(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('show_in_manual_invoice', true);
    }
}
