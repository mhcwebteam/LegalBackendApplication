<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\Log;

use App\Models\PollutionSubmission;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

use function Laravel\Prompts\select;

class AirportController extends Controller
{
      // 1. Get all processes (SNO, PROCESS) from `airport` table
      public function getProcesses()
      {
          $processes = DB::table('airport')
              ->select('SNO', 'PROCESS')
              ->orderBy('SNO')
              ->get();
  
          return response()->json($processes);
      }
       //----------------get plants which are in airport table-------------
    public function getPlants()
    {
        $plants = DB::table('airport_store')
                    ->select('loc')
                    ->distinct()
                    ->get();

        return response()->json($plants);
    }

      public function store(Request $request)
      {
          \Log::info('⚡️ AirportSubmission.store() - Incoming request data', $request->all());
      
          // Validate input
          $validated = $request->validate([
              'loc'           => 'required|string',
              'process'       => 'required|string',
              'applyDate'     => 'required|date',
              'comments'      => 'nullable|string',
              'totalPrjArea'  => 'required|numeric',
              'noOfNocs'      => 'required|integer',
            //   'document'      => 'nullable|file|mimes:pdf,jpg,png,doc,docx|max:20240',
              'link_docs.*'   => 'nullable|file|mimes:pdf,jpg,png,doc,docx|max:20240',
              'land_docs.*'   => 'nullable|file|mimes:pdf,jpg,png,doc,docx|max:20240',
              'oth_docs.*'    => 'nullable|file|mimes:pdf,jpg,png,doc,docx|max:20240',
          ]);
      
          // Function to handle multiple uploads for each category
          $storeFiles = function ($files) {
              $paths = [];
              $names = [];
              if ($files) {
                  foreach ($files as $file) {
                      $path = $file->store('airport_docs', 'public');
                      $paths[] = $path;
                      $names[] = $file->getClientOriginalName();
                  }
              }
              return [$paths, $names];
          };
      
          // Process each document category
          [$linkPaths, $linkNames] = $storeFiles($request->file('link_docs'));
          [$landPaths, $landNames] = $storeFiles($request->file('land_docs'));
          [$othPaths, $othNames]   = $storeFiles($request->file('oth_docs'));
      
          // Insert into DB
          DB::table('airport_store')->insert([
              'LOC'            => $validated['loc'],
              'PROCESS'        => $validated['process'],
              'APPLY_DT'       => $validated['applyDate'],
              'COMMENTS'       => $validated['comments'] ?? '',
              'TOTAL_PRJ_AREA' => $validated['totalPrjArea'],
              'NO_OF_NOCS'     => $validated['noOfNocs'],
            //   'DOCUMENT_PATH'  => $documentPath,
            //   'DOCUMENT_NAME'  => $documentName,
              'LINK_DOC_PATH'  => json_encode($linkPaths),
              'LINK_DOC_NAME'  => json_encode($linkNames),
              'LAND_DOC_PATH'  => json_encode($landPaths),
              'LAND_DOC_NAME'  => json_encode($landNames),
              'OTH_DOC_PATH'   => json_encode($othPaths),
              'OTH_DOC_NAME'   => json_encode($othNames),
          ]);
      
          \Log::info('✅ AirportSubmission.store() - Insert successful');
      
          return response()->json([
              'message' => 'Form submitted successfully'
          ], 201);
      }

      public function getStepData(Request $request)
      {
          $plant = $request->query('plant'); // or $request->get('plant');
  
          if (!$plant) {
              return response()->json(['error' => 'Missing plant parameter'], 400);
          }
  
          // Assuming your table is 'airport_processes' or similar
          $data = DB::table('airport_store')
              ->where('LOC', $plant)
              ->select('*') // Add other columns if needed
              ->orderBy('SNO') // Optional: ensure steps are in sequence
              ->get();
  
          return response()->json($data);
      }

      public function getStepDetails($plant, $process)
      {
          // Optional: Decode URL encoding
          $plant = urldecode($plant);
          $process = urldecode($process);
      
          // Example query
          $stepDetails = DB::table('airport_store')
              ->where('LOC', $plant)
              ->where('PROCESS', $process)
              ->get();
      
          return response()->json($stepDetails);
      }



    public function airportModify(Request $request)
    {
        Log::info('⚡️ AirportSubmission.update() - Incoming request data', $request->all());

        // 1. Validate the incoming data (same as store)
        $validated = $request->validate([
            'loc'           => 'required|string',
            'process'       => 'required|string',
            'applyDate'     => 'required|date',
            'comments'      => 'nullable|string',
            'totalPrjArea'  => 'required|numeric',
            'noOfNocs'      => 'required|integer',
            'link_docs.*'   => 'nullable|file|mimes:pdf,jpg,png,doc,docx|max:20240',
            'land_docs.*'   => 'nullable|file|mimes:pdf,jpg,png,doc,docx|max:20240',
            'oth_docs.*'    => 'nullable|file|mimes:pdf,jpg,png,doc,docx|max:20240',
        ]);

        // 2. Find the existing record to update
        $existingRecord = DB::table('airport_store')
            ->where('LOC', $validated['loc'])
            ->where('PROCESS', $validated['process'])
            ->first();

        // If no record is found, return an error
        if (!$existingRecord) {
            Log::error('❌ AirportSubmission.update() - Record not found', $validated);
            return response()->json(['message' => 'Record to update not found.'], 404);
        }

        // 3. Process the NEWLY uploaded files (if any)
        $storeFiles = function ($files) {
            $paths = [];
            $names = [];
            if ($files) {
                foreach ($files as $file) {
                    $path = $file->store('airport_docs', 'public');
                    $paths[] = $path;
                    $names[] = $file->getClientOriginalName();
                }
            }
            return [$paths, $names];
        };

        [$newLinkPaths, $newLinkNames] = $storeFiles($request->file('link_docs'));
        [$newLandPaths, $newLandNames] = $storeFiles($request->file('land_docs'));
        [$newOthPaths, $newOthNames]   = $storeFiles($request->file('oth_docs'));


        // 4. MERGE new file data with existing file data
        // Helper function to decode old JSON, merge with new data, and re-encode
        $mergeDocs = function ($existingJson, array $newItems) {
            // Decode existing JSON into a PHP array. Default to an empty array if null/invalid.
            $existingItems = json_decode($existingJson ?? '[]', true);
            // Merge the old array with the new one
            $mergedItems = array_merge($existingItems, $newItems);
            // Re-encode the merged array back to a JSON string
            return json_encode($mergedItems);
        };

        $finalLinkPaths = $mergeDocs($existingRecord->LINK_DOC_PATH, $newLinkPaths);
        $finalLinkNames = $mergeDocs($existingRecord->LINK_DOC_NAME, $newLinkNames);

        $finalLandPaths = $mergeDocs($existingRecord->LAND_DOC_PATH, $newLandPaths);
        $finalLandNames = $mergeDocs($existingRecord->LAND_DOC_NAME, $newLandNames);

        $finalOthPaths = $mergeDocs($existingRecord->OTH_DOC_PATH, $newOthPaths);
        $finalOthNames = $mergeDocs($existingRecord->OTH_DOC_NAME, $newOthNames);

        // 5. Update the record in the database
        DB::table('airport_store')
            ->where('LOC', $validated['loc'])
            ->where('PROCESS', $validated['process'])
            ->update([
                'APPLY_DT'       => $validated['applyDate'],
                'COMMENTS'       => $validated['comments'] ?? '',
                'TOTAL_PRJ_AREA' => $validated['totalPrjArea'],
                'NO_OF_NOCS'     => $validated['noOfNocs'],
                'LINK_DOC_PATH'  => $finalLinkPaths,
                'LINK_DOC_NAME'  => $finalLinkNames,
                'LAND_DOC_PATH'  => $finalLandPaths,
                'LAND_DOC_NAME'  => $finalLandNames,
                'OTH_DOC_PATH'   => $finalOthPaths,
                'OTH_DOC_NAME'   => $finalOthNames,
            ]);

        Log::info('✅ AirportSubmission.update() - Update successful for LOC: ' . $validated['loc']);

        return response()->json([
            'message' => 'Record updated successfully'
        ], 200);
    }

    public function airportStoreUpdt(Request $request)
    {
        // ✅ 1. Validate required fields
        $validated = $request->validate([
            'loc'     => 'required|string',
            'process' => 'required|string',
        ]);

        // ✅ 2. Try to update the record
        $affected = DB::table('airport_store')
            ->where('LOC', $validated['loc'])
            ->where('PROCESS', $validated['process'])
            ->update([
                'UPDATED'    => 'YES',
            ]);

            if($validated['process'] == 'NOC Received or Not')
            {
                DB::table('amendments')->insert([
               'LOC' => $request->loc,
               'PROCESS' => 'Airport Authority'
                ]);
            }
            
        // ✅ 3. Return success/failure response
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
      
}
