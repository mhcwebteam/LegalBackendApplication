<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Master;
class MasterController extends Controller
{

    public function Master(Request $request)
    {
        // ✅ Log incoming request
        Log::info('⚡️ MasterController.Master() - Incoming request data', $request->all());

        // ✅ Validate input
        $validated = $request->validate([
            'loc'              => 'required|string',
            'projectname'       => 'required|string',
            'applicationDate'     => 'required|date',
            'address'              =>  'nullable|string|max:100',
            'noOfTowers'        => 'nullable|numeric',
            'projectBuildArea'      => 'nullable|numeric',
            'totalProjectArea'     =>    'nullable|numeric',
            'noOfFlats'           =>    'nullable|numeric',
            'streetName'         =>    'nullable|string',
            'district'           =>     'nullable|string',
             'city'             =>        'nullable|string',
             'mandal'           =>        'nullable|string',
             'pincode'           =>      'nullable|numeric'
        ]);

            DB::table('master_data')->insert([
            'LOC'              => $validated['loc'],
            'PROJECT_NAME'     => $validated['projectname'] ?? null,
            'APPLICATION_DATE' => $validated['applicationDate'],
            'NUMBER_OF_TOWERS'  => $validated['noOfTowers'] ?? null,
            'PROJECT_BUILD_AREA' => $validated['projectBuildArea'] ?? null,
            'TOTAL_PROJECT_AREA' => $validated['totalProjectArea'] ?? null,
            'NUMBER_OF_FLATS'  => $validated['noOfFlats'] ?? null,
             'ADDRESS' => $validated['address'] ?? null,
            'STREET_NAME'    =>   $validated['streetName'] ?? null,
              'DISTRICT'    =>    $validated['district'] ?? null,
              'CITY'       =>      $validated['city'] ?? null,
              'MANDAL'     =>     $validated['mandal'] ?? null,
              'PIN_CODE'   =>     $validated['pincode'] ?? null,
        ]);

     
        return response()->json([
            'message' => 'Validation successful',
            'data'    => $validated
        ], 200);

        
    }

   public function getByLoc($loc)
{
    $data = DB::table('master_data')
        ->where('LOC', $loc)
        ->orderBy('APPLICATION_DATE', 'desc')
        ->first(); 

    if (!$data) {
        return response()->json([
            'message' => "No records found for loc: $loc"
        ], 404);
    }

    return response()->json([
        'message' => "Master data for loc: $loc",
        'data'    => $data
    ], 200);
}
   public function GetMasterDataAll()
    {
        return response()->json(Master::all(), 200);
    }
}
