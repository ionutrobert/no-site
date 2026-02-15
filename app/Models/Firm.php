<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Firm extends Model
{
    protected $fillable = [
        'name',
        'cui',
        'reg_com',
        'county',
        'location',
        'has_website',
        'website_url',
        'website_age',
        'contacts_json',
        'score',
        'source',
        'fetched_at',
        'caen',
        'founded_at',
        'legal_representatives',
        'activity_description',
        'financial_summary',
        'profile_url',
        'status',
        'phone',
        'email',
        'representatives_json',
        'enrichment_errors',
        'legal_records',
        'targetare_metadata',
        'euid',
        'legal_form',
        'parent_country',
        'onrc_metadata',
    ];

    protected $casts = [
        'has_website' => 'boolean',
        'contacts_json' => 'array',
        'fetched_at' => 'datetime',
        'financial_summary' => 'array',
        'representatives_json' => 'array',
        'enrichment_errors' => 'array',
        'legal_records' => 'array',
        'targetare_metadata' => 'array',
        'onrc_metadata' => 'array',
    ];
}
