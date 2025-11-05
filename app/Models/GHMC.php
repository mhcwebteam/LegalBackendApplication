<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GHMC extends Model
{
    // Table name
    protected $table = 'ghmc';
    // Primary key
    protected $primaryKey = 'ghmc_Id';
    // Fillable columns
    protected $fillable = [
        'loc',
        'process',
        'Organization',
        'applyDate',
        'noOfTowers',
        'Comments',
        'document_type',
        'document_name',
        'feas_doc_name',
        'amount_doc_name',
        'tower_doc_name',
        'created_at',
        'updated_at'
    ];
}
