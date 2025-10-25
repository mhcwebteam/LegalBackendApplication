<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Water extends Model
{
    protected $table="water_store";
    protected $primaryKey="SNO";
    public $timestamps=false;  
    protected $fillable = [
        'SNO',
        'LOC',
        'PROCESS',
        'APPLY_DT',
        'NUMBER_OF_FLATS',
         'PLAN_DOC_PATH',
         'PLAN_DOC_NAME',
         'TITLE_DOC_PATH',
         'TITLE_DOC_NAME',
         'OTH_DOC_PATH',
         'COMMENTS',
         'AMOUNT_PAID',
         
         'KLD',
         'STATUS',
         'REASON',
         'GHMC',
         'OLD_AMOUNT',
          'SIZE_OF_CONNECTION',
          'TOTAL_AMOUNT',
         'AMOUNT_PAID_DOC_PATH',
         'AMOUNT_PAID_DOC_NAME',
         'FEAS_DOC_PATH',
         'FEAS_DOC_NAME',
         'NUMBER_OF_TOWERS',
         'PROJECT_BUILD_AREA',
         'TOTAL_PROJECT_AREA'
    ];
}
