<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Water;

class WaterController extends Controller
{
    // 1. Get all processes (SNO, PROCESS) from `airport` table
    public function getProcesses()
    {
        $processes = DB::table('water')
            ->select('SNO', 'PROCESS')
            ->orderBy('SNO')
            ->get();

        return response()->json($processes);
    }
    //----------------get plants which are in airport table-------------
    public function getPlants()
    {
        $plants = DB::table('water_store')
                    ->select('loc')
                    ->distinct()
                    ->get();
   
        return response()->json($plants);
    }

    public function getStepDetails($plant, $process)
    {
        $plant = urldecode($plant);
        $process = urldecode($process);

        $stepDetails = DB::table('water_store')
            ->where('LOC', $plant)
            ->where('PROCESS', $process)
            ->first(); // 👈 returns single row as object

        // if (!$stepDetails) {
        //     return response()->json(['message' => 'No data found'], 404);
        // }

        return response()->json([
            'SNO'          => $stepDetails->SNO          ?? null,
            'LOC'         => $stepDetails->LOC          ?? null,
            'PROCESS'     => $stepDetails->PROCESS      ?? null,
            'APPLY_DT'   => $stepDetails->APPLY_DT     ?? null,
            'COMMENTS'    => $stepDetails->COMMENTS     ?? null,
            'NUMBER_OF_FLATS' => $stepDetails->NUMBER_OF_FLATS  ?? null,
     'TOTAL_PROJECT_AREA' => $stepDetails->TOTAL_PROJECT_AREA,
            'PROJECT_BUILD_AREA'  => $stepDetails->PROJECT_BUILD_AREA  ?? null,
            'NUMBER_OF_TOWERS'    =>  $stepDetails->NUMBER_OF_TOWERS  ?? null,
              'KLD'  => $stepDetails->KLD    ?? null,
              'AMOUNT_PAID' =>$stepDetails-> AMOUNT_PAID ?? null,
              'AMOUNT_PAID_DOC_PATH' =>$stepDetails-> AMOUNT_PAID_DOC_PATH?? null,
              'AMOUNT_PAID_DOC_NAME'  => $stepDetails-> AMOUNT_PAID_DOC_NAME?? null,
              'FEAS_DOC_PATH'  =>  $stepDetails-> FEAS_DOC_PATH ?? null,
              'FEAS_DOC_NAME'  =>  $stepDetails-> FEAS_DOC_NAME ?? null,
               'STATUS'       =>   $stepDetails->  STATUS   ?? null,
              'REASON'       => $stepDetails->  REASON   ?? null,
               'GHMC'   =>   $stepDetails->  GHMC  ?? null,
             'OLD_AMOUNT' =>   $stepDetails->  OLD_AMOUNT  ?? null,
             'TOTAL_AMOUNT' =>   $stepDetails->  TOTAL_AMOUNT  ?? null,
             'SIZE_OF_CONNECTION' =>  $stepDetails->  SIZE_OF_CONNECTION  ?? null,
            'PLAN_DOC_PATH' => $stepDetails->PLAN_DOC_PATH ?? null,
            'PLAN_DOC_NAME' => $stepDetails->PLAN_DOC_NAME ?? null,
            'TITLE_DOC_PATH'=> $stepDetails->TITLE_DOC_PATH ?? null,
            'TITLE_DOC_NAME'=> $stepDetails->TITLE_DOC_NAME ?? null,
            'OTH_DOC_PATH'  => $stepDetails->OTH_DOC_PATH ?? null,
            'OTH_DOC_NAME'  => $stepDetails->OTH_DOC_NAME ?? null,
        ]);
    }

    public function store(Request $request)
    {
        \Log::info('⚡️ WaterSubmission.store() - Incoming request data', $request->all());
    
        // ✅ Validate input
        $validated = $request->validate([
            'loc'              => 'required|string',
            'process'          => 'required|string',
            'applyDate'   =>     'nullable|date',
            'comments'         => 'nullable|string',
            'noOfFlats'        => 'nullable|numeric',
             'noOfTowers'      => 'nullable|numeric',
             'projectBuildArea' => 'nullable|numeric',
             'totalProjectArea' => 'nullable|numeric',
            'amountPaid'       => 'nullable|numeric',
            'KLD'              => 'nullable|string',
            'STATUS'           => 'nullable|string|in:YES,NO', 
            'REASON'           => 'nullable|string',
            'GHMC'           => 'nullable|string|in:YES,NO',
            'OldAmount'      =>   'nullable|numeric',
            'TotalAmount'     => 'nullable|numeric',
            'Size_Of_Connection' => 'nullable|string',
            'planDocs.*'       => 'nullable|file|mimes:pdf,jpg,png,doc,docx|max:20240',
            'titleDocs.*'      => 'nullable|file|mimes:pdf,jpg,png,doc,docx|max:20240',
            'othDocs.*'        => 'nullable|file|mimes:pdf,jpg,png,doc,docx|max:20240',
             'feasibilityDocs' => 'nullable',
           'feasibilityDocs.*' => 'file|mimes:pdf,jpg,png,doc,docx|max:20240',
            'amountPaidDocs' => 'nullable',
             'amountPaidDocs.*' => 'file|mimes:pdf,jpg,png,doc,docx|max:20240'
           
        ]);
   
        // ✅ File upload helper
        $storeFiles = function ($files) {
            $paths = [];
            $names = [];
            if ($files) {
                foreach ($files as $file) {
                    $path = $file->store('water_docs', 'public');
                    $paths[] = $path;
                    $names[] = $file->getClientOriginalName();
                }
            }
            return [$paths, $names];
        };
    
        // ✅ Handle multiple uploads
        [$planPaths, $planNames]  = $storeFiles($request->file('planDocs'));
        [$titlePaths, $titleNames]= $storeFiles($request->file('titleDocs'));
        [$othPaths, $othNames]    = $storeFiles($request->file('othDocs'));
        [$feasPaths, $feasNames]  = $storeFiles($request->file('feasibilityDocs'));
        [$amountPaidPaths, $amountPaidNames] = $storeFiles($request->file('amountPaidDocs'));
    
        // ✅ Insert into DB (removed DOCUMENT columns)
        DB::table('water_store')->insert([
            'LOC'              => $validated['loc'],
            'PROCESS'          => $validated['process'],
            'APPLY_DT'         => $validated['applyDate'],
            'COMMENTS'         => $validated['comments'] ?? '',
            'NUMBER_OF_FLATS'      => $validated['noOfFlats'] ?? null,
            'TOTAL_PROJECT_AREA'   => $validated['totalProjectArea'] ?? null,
            'PROJECT_BUILD_AREA'  =>  $validated['projectBuildArea'] ?? null,
            'NUMBER_OF_TOWERS'    =>  $validated['noOfTowers'] ?? null,
            'AMOUNT_PAID'      => $validated['amountPaid'] ?? null,
            'KLD'              => $validated['KLD'] ?? null,
            // 'STATUS' => $validated['STATUS'] ?? '',
            // 'REASON' => $validated['REASON'] ?? null,
            //  'GHMC'  =>  $validated['GHMC'] ?? null,
            //  'OLD_AMOUNT' => $validated['OldAmount'] ?? null,
            //  'TOTAL_AMOUNT' => $validated['TotalAmount'] ?? null,
            //  'SIZE_OF_CONNECTION' => $validated['Size_Of_Connection'] ?? null,
            'PLAN_DOC_PATH'    => json_encode($planPaths),
            'PLAN_DOC_NAME'    => json_encode($planNames),
            'TITLE_DOC_PATH'   => json_encode($titlePaths),
            'TITLE_DOC_NAME'   => json_encode($titleNames),
            'OTH_DOC_PATH'     => json_encode($othPaths),
            'OTH_DOC_NAME'     => json_encode($othNames),
            'FEAS_DOC_PATH'    => json_encode($feasPaths),
            'FEAS_DOC_NAME'    => json_encode($feasNames),
            'AMOUNT_PAID_DOC_PATH' => json_encode($amountPaidPaths),
            'AMOUNT_PAID_DOC_NAME' => json_encode($amountPaidNames),
        ]);
    
        //\Log::info('✅ WaterSubmission.store() - Insert successful');
    
        return response()->json([
            'message' => 'Form submitted successfully',
              'data' => [
        'loc'              => $validated['loc'],
        'process'          => $validated['process'],
        'applyDate'        => $validated['applyDate'],
        'comments'         => $validated['comments'] ?? '',
        'noOfFlats'        =>$validated['noOfFlats'] ?? null,

        'amountPaid'       => $validated['amountPaid'] ?? null,
        'KLD'              => $validated['KLD'] ?? null,
        'REASON'           => $validated['REASON'] ?? null,
        'STATUS'          =>  $validated['STATUS']  ?? null,
          'GHMC'  =>  $validated['GHMC'] ?? null,
        'OldAmount'        => $validated['OldAmount'] ?? null,
        'TotalAmount'      => $validated['TotalAmount'] ?? null,
        'Size_Of_Connection' => $validated['Size_Of_Connection'] ?? null,
        'totalProjectArea'   => $validated['totalProjectArea'] ?? null,
        'projectBuildArea'  => $validated['projectBuildArea'] ?? null,
          'noOfTowers'      => $validated['noOfTowers'] ?? null,
        'planDocs'         => $planNames, 
        'titleDocs'        => $titleNames,
        'othDocs'          => $othNames,
        'feasibilityDocs'  => $feasNames,
        'amountPaidDocs'   => $amountPaidNames,
    ]
            
        ], 201);
    }
    
  public function waterModify(Request $request)
{
    Log::info('⚡️ WaterSubmission.update() - Incoming request data', $request->all());

    // 1. Validate
    $validated = $request->validate([
        'loc'           => 'required|string',
        'process'       => 'required|string',
        'applyDate'     => 'nullable|date',
        'comments'      => 'nullable|string',
        'amountPaid'    => 'nullable|numeric',
        'noOfFlats'     => 'nullable|numeric',
        'totalProjectArea' => 'nullable|numeric',
        'projectBuildArea' => 'nullable|numeric',
        'noOfTowers'      => 'nullable|numeric',
        'KLD'           => 'nullable|numeric',
       'STATUS'           =>  'nullable|string|in:YES,NO',
       'REASON'           => 'nullable|string',
       'GHMC'             => 'nullable|string|in:YES,NO',
       'OldAmount'      =>    'nullable|numeric',
       'TotalAmount'    =>   'nullable|numeric',
       'Size_Of_Connection' => 'nullable|string',
         'FEAS_DOC' => 'nullable',
           'FEAS_DOC.*' => 'file|mimes:pdf,jpg,png,doc,docx|max:20240',
            'AMOUNT_PAID_DOC' => 'nullable',
             'AMOUNT_PAID_DOC.*' => 'file|mimes:pdf,jpg,png,doc,docx|max:20240',
        'Plan_Doc.*'    => 'nullable|file|mimes:pdf,jpg,png,doc,docx|max:20240',
        'Title_Doc.*'   => 'nullable|file|mimes:pdf,jpg,png,doc,docx|max:20240',
        'Oth_Doc.*'     => 'nullable|file|mimes:pdf,jpg,png,doc,docx|max:20240',
    ]);

    // 2. Find record
    $existingRecord = DB::table('water_store')
        ->where('LOC', $validated['loc'])
        ->where('PROCESS', $validated['process'])
        ->first();

    if (!$existingRecord) {
        Log::error('❌ WaterSubmission.update() - Record not found', $validated);
        return response()->json(['message' => 'Record to update not found.'], 404);
    }

    // 3. Handle file uploads
    $storeFiles = function ($files) {
        $paths = [];
        $names = [];
        if ($files) {
            foreach ($files as $file) {
                $path = $file->store('water_docs', 'public');
                $paths[] = $path;
                $names[] = $file->getClientOriginalName();
            }
        }
        return [$paths, $names];
    };

    [$newPlanPaths, $newPlanNames] = $storeFiles($request->file('Plan_Doc'));
    [$newTitlePaths, $newTitleNames] = $storeFiles($request->file('Title_Doc'));
    [$newOthPaths, $newOthNames] = $storeFiles($request->file('Oth_Doc'));
    [$feasibilityPaths, $feasibilityNames] = $storeFiles($request->file('FEAS_DOC'));
    [$amountPaidPaths, $amountPaidNames] = $storeFiles($request->file('AMOUNT_PAID_DOC'));

    $mergeDocs = function ($existingJson, array $newItems) {
        $existingItems = json_decode($existingJson ?? '[]', true);
        $mergedItems = array_merge($existingItems, $newItems);
        return json_encode($mergedItems);
    };

    // 4. Merge with existing
    $finalPlanPaths = $mergeDocs($existingRecord->PLAN_DOC_PATH, $newPlanPaths);
    $finalPlanNames = $mergeDocs($existingRecord->PLAN_DOC_NAME, $newPlanNames);

    $finalTitlePaths = $mergeDocs($existingRecord->TITLE_DOC_PATH, $newTitlePaths);
    $finalTitleNames = $mergeDocs($existingRecord->TITLE_DOC_NAME, $newTitleNames);

    $finalOthPaths = $mergeDocs($existingRecord->OTH_DOC_PATH, $newOthPaths);
    $finalOthNames = $mergeDocs($existingRecord->OTH_DOC_NAME, $newOthNames);

    $finalFeasPaths = $mergeDocs($existingRecord->FEAS_DOC_PATH, $feasibilityPaths);
    $finalFeasNames = $mergeDocs($existingRecord->FEAS_DOC_NAME, $feasibilityNames);

    $finalAmountPaths = $mergeDocs($existingRecord->AMOUNT_PAID_DOC_PATH, $amountPaidPaths);
    $finalAmountNames = $mergeDocs($existingRecord->AMOUNT_PAID_DOC_NAME, $amountPaidNames);

    // 5. Update record
    DB::table('water_store')
        ->where('LOC', $validated['loc'])
        ->where('PROCESS', $validated['process'])
    ->update([
    'APPLY_DT'         => $validated['applyDate'],
    'COMMENTS'         => $validated['comments'] ?? '',
    'NUMBER_OF_FLATS' => $validated['noOfFlats'] ?? '',
    'TOTAL_PROJECT_AREA' => $validated['totalProjectArea'] ?? null,
    'PROJECT_BUILD_AREA' => $validated['projectBuildArea'] ?? null,
    'NUMBER_OF_TOWERS'   =>$validated['noOfTowers'] ?? null,
    'KLD'              => $validated['KLD'] ?? null,
    'AMOUNT_PAID'      => $validated['amountPaid'] ?? null,
    'STATUS'           => $validated['STATUS'] ?? null,
    'REASON'           => $validated['REASON'] ?? null,
    'GHMC'             => $validated['GHMC'] ?? null,
    'OLD_AMOUNT'       => $validated['OldAmount'] ?? null,
    'TOTAL_AMOUNT'     => $validated['TotalAmount'] ?? null,
    'SIZE_OF_CONNECTION' => $validated['Size_Of_Connection'] ?? null,
    'PLAN_DOC_PATH'    => $finalPlanPaths,
    'PLAN_DOC_NAME'    => $finalPlanNames,
    'TITLE_DOC_PATH'   => $finalTitlePaths,
    'TITLE_DOC_NAME'   => $finalTitleNames,
    'OTH_DOC_PATH'     => $finalOthPaths,
    'OTH_DOC_NAME'     => $finalOthNames,
    'FEAS_DOC_PATH'    => $finalFeasPaths,
    'FEAS_DOC_NAME'    => $finalFeasNames,
    'AMOUNT_PAID_DOC_PATH' => $finalAmountPaths,
    'AMOUNT_PAID_DOC_NAME' => $finalAmountNames,
]);


    // 6. Get updated record
    $updatedRecord = DB::table('water_store')
        ->where('LOC', $validated['loc'])
        ->where('PROCESS', $validated['process'])
        ->first();

    Log::info('✅ WaterSubmission.update() - Update successful for LOC: ' . $validated['loc']);

    // 7. Response with fields
    return response()->json([
        'message' => 'Record updated successfully',
        'data' => $updatedRecord
    ], 200);
}


    public function waterStoreUpdt(Request $request)
    {
        // ✅ 1. Validate required fields
        $validated = $request->validate([
            'loc'     => 'required|string',
            'process' => 'required|string',
        ]);

        // ✅ 2. Try to update the record
        $affected = DB::table('water_store')
            ->where('LOC', $validated['loc'])
            ->where('PROCESS', $validated['process'])
            ->update([
                'UPDATED'    => 'YES',
            ]);

    
        if ($affected) {
            return response()->json([
                'message' => 'Record updated successfully',
                'updated' => true
            ]);
        } else {
            return response()->json([
                'message' => 'No matching record found',
                'updated' => false
            ], 404);
        }
    }

    public function getStepData(Request $request)
    {
        $plant = $request->query('plant'); // or $request->get('plant');

        if (!$plant) {
            return response()->json(['error' => 'Missing plant parameter'], 400);
        }

        // Assuming your table is 'airport_processes' or similar
        $data = DB::table('water_store')
            ->where('LOC', $plant)
            ->select('*') // Add other columns if needed
            ->orderBy('SNO') // Optional: ensure steps are in sequence
            ->get();

        return response()->json($data);
    }

    public function deleteDocument(Request $request)
{
    // 1️⃣ Validate input
    $validated = $request->validate([
        'loc'       => 'required|string',
        'process'   => 'required|string',
        'doc_type'  => 'required|string|in:PLAN,TITLE,OTH,FEAS,AMOUNT_PAID',
        'file_name' => 'required|string', 
    ]);

    $loc = $validated['loc'];
    $process = $validated['process'];
    $docType = $validated['doc_type'];
    $fileName = $validated['file_name'];

   
    $record = DB::table('water_store')
        ->where('LOC', $loc)
        ->where('PROCESS', $process)
        ->first();

    if (!$record) {
        return response()->json(['message' => 'Record not found'], 404);
    }

    // 3️⃣ Map doc_type to DB columns
    $columns = [
        'PLAN'        => ['PLAN_DOC_PATH', 'PLAN_DOC_NAME'],
        'TITLE'       => ['TITLE_DOC_PATH', 'TITLE_DOC_NAME'],
        'OTH'         => ['OTH_DOC_PATH', 'OTH_DOC_NAME'],
        'FEAS'        => ['FEAS_DOC_PATH', 'FEAS_DOC_NAME'],
        'AMOUNT_PAID' => ['AMOUNT_PAID_DOC_PATH', 'AMOUNT_PAID_DOC_NAME'],
    ];

    $pathColumn = $columns[$docType][0];
    $nameColumn = $columns[$docType][1];

    $paths = json_decode($record->$pathColumn ?? '[]', true);
    $names = json_decode($record->$nameColumn ?? '[]', true);

    // 4️⃣ Find index of file
    $index = array_search($fileName, $names);
    if ($index === false) {
        return response()->json(['message' => 'File not found'], 404);
    }

    // 5️⃣ Delete file from storage
    if (isset($paths[$index]) && \Storage::disk('public')->exists($paths[$index])) {
        \Storage::disk('public')->delete($paths[$index]);
    }

    // 6️⃣ Remove file info from arrays
    array_splice($paths, $index, 1);
    array_splice($names, $index, 1);

    // 7️⃣ Update DB
    DB::table('water_store')
        ->where('LOC', $loc)
        ->where('PROCESS', $process)
        ->update([
            $pathColumn => json_encode($paths),
            $nameColumn => json_encode($names),
        ]);

    return response()->json([
        'message' => 'Document deleted successfully',
        'remaining_docs' => $names
    ], 200);
}

}
