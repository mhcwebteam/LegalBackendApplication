<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rera extends Model
{
   protected $table="rera";
    protected $primaryKey="SNO";
    public $timestamps=false;  
    protected $fillable = [
        'SNO',
        'PLANT_NAME',
        'PROCESS_TYPE',
        'APPLICATION_DATE',
        'UPLOAD_DOC',
         'PROJECT_NAME',
         'ADDRESS',
         'COMMENTS'
    ];
    
  

}
