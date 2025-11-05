<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Master extends Model
{
     protected $table="master_data";
    protected $primaryKey="SNO";
    public $timestamps=false; 
    protected $fillable = [
         'SNO',
        'LOC',
        'PROJECT_NAME',
        'APPLICATION_DATE',
        'NUMBER_OF_TOWERS',
        'PROJECT_BUILD_AREA',
        'TOTAL_PROJECT_AREA',
        'NUMBER_OF_FLATS',
        'ADDRESS',
        'COMPANY_CODE'
    ];
}
