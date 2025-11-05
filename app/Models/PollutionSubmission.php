<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PollutionSubmission extends Model
{
    protected $table="pcb_store";
    protected $primaryKey="SNO";
    protected $fillable = [
        'SNO',
        'LOC',
        'PROCESS',
        'APPLY_DT',
        'DOC_PATH'
    ];
    public $timestamps = false;
}
