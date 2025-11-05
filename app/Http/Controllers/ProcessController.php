<?php
namespace App\Http\Controllers;
use Illuminate\Support\Facades\Log;

use App\Models\PollutionSubmission;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

use App\Mail\EmailForm;


use function Laravel\Prompts\select;

class ProcessController extends Controller
{
  
    public function getPlants()
    {
        $plants = DB::table('pcb_store')
                    ->select('loc')
                    ->distinct()
                    ->get();

        return response()->json($plants);
    }
   
    public function checkPlant(Request $request)
    {
        $exists = DB::table('pcb_store')
            ->where('loc', $request->loc)
            ->exists();

        return response()->json(['exists' => $exists]);
    }
    //----------get pcb data agianst the plant/loc------------
      // 1. Get all processes (SNO, PROCESS) from `pcb` table
    public function getProcesses()
    {
        $processes = DB::table('pcb')
            ->select('SNO', 'PROCESS')
            ->orderBy('SNO')
            ->get();

        return response()->json($processes);
    }

    // 2. Get store details (APPLY_DT, DOC_PATH) by plant from `pcb_store` table
    public function getPcbStoreByLoc($loc)
    {
        $storeData = DB::table('pcb_store')
            ->select('PROCESS', 'APPLY_DT', 'DOC_PATH', 'DOC_NAME', 'COMMENTS','UPDATED','EC_AMEND_DATE','EC_AMEND_DOC_PATH','EC_AMEND_DOC_NAME','EC_AMEND_COMMENTS','EC_AMEND_UPDATED','EC_AMEND_STATUS'
            ,'CFE_AMEND_DATE','CFE_AMEND_DOC_PATH','CFE_AMEND_DOC_NAME','CFE_AMEND_COMMENTS','CFE_AMEND_UPDATED','CFE_AMEND_STATUS')
            ->where('LOC', $loc)
            ->get();

        return response()->json($storeData);
    }

    public function getProcessName()
    {
        $processData = DB::table('pcb')
            ->select('PROCESS')
            ->where('LEVEL', 1)
            ->get();
        return response()->json([
            'process' => $processData
        ]);
    }

   public function store(Request $request)
    {
        // 1️⃣ Log request data
        \Log::info('⚡️ PollutionSubmission.store() - Incoming request data', $request->all());

        // 2️⃣ Validate input
        $validated = $request->validate([
            'loc'           => 'required|string',
            'process'       => 'required|string',
            'applyDate'     => 'required|date',
            'comments'      => 'nullable|string',
            'document'      => 'required|array',
            'document.*'    => 'file|mimes:pdf,jpg,png,doc,docx|max:20240',
            'doc_name'      => 'required|array',
            'doc_name.*'    => 'string',

        ]);

        // 3️⃣ Handle uploads
        // $storedPaths = [];
        // $storedNames = [];

        // foreach ($request->file('document') as $index => $file) {
        //     $path = $file->store('pollution_docs', 'public');
        //     $storedPaths[] = $path;

        //     $storedNames[] = $request->input('doc_name')[$index] ?? $file->getClientOriginalName();
        // }

$newDocPaths = [];
if ($request->file('document')) {
    foreach ($request->file('document') as $index => $file) {
        $path = $file->store('pollution_docs', 'public');
        $newDocPaths[] = [
            'stored_path' => $path,
            'file_name'   => $request->input('doc_name')[$index] ?? $file->getClientOriginalName(),
        ];
    }
}






        // 4️⃣ Insert new row
        DB::table('pcb_store')->insert([
            'LOC'       => $validated['loc'],
            'PROCESS'   => $validated['process'],
            'APPLY_DT'  => $validated['applyDate'],
            'COMMENTS'  => $validated['comments'] ?? '',
            'DOC_NAME'  => json_encode($newDocPaths)
            // 'DOC_NAME'  => json_encode($storedNames),
        ]);

        \Log::info('✅ Stored file paths', $newDocPaths);


        // 5️⃣ Log success
        \Log::info('✅ PollutionSubmission.store() - Insert successful');

        return response()->json([
            'message' => 'Form submitted successfully'
        ], 201);
    }

    public function pollutionUpdate(Request $request)
    {
        // ✅ 1. Validate required fields
        $validated = $request->validate([
            'loc'     => 'required|string',
            'process' => 'required|string',
        ]);

        // ✅ 2. Try to update the record
        $affected = DB::table('pcb_store')
            ->where('LOC', $validated['loc'])
            ->where('PROCESS', $validated['process'])
            ->update([
                'UPDATED'    => 'YES',
            ]);

            if($validated['process'] == 'Environment Clearence')
            {
                DB::table('amendments')->insert([
               'LOC' => $request->loc,
               'CATEGORY' => 'EC',
               'PROCESS' => 'Pollution Control Board'
                ]);
            }
            if($validated['process'] == 'Received CFE')
            {
                DB::table('amendments')->insert([
               'LOC' => $request->loc,
               'CATEGORY' => 'CFE',
               'PROCESS' => 'Pollution Control Board'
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


//  public function pcbStoreUpdt(Request $request)
//     {
//         // 1️⃣ Validate request
//         $validated = $request->validate([
//             'loc'        => 'required|string',
//             'process'    => 'required|string',
//             'applyDate'  => 'required|date',
//             'comments'   => 'nullable|string',
//             'document'   => 'nullable|array',
//             'document.*' => 'file|mimes:pdf,jpg,jpeg,png,doc,docx',
//             'doc_name'   => 'nullable|array',
//             'emails'     => 'nullable|array',
//             'emails.*'   => 'email',
//         ]);


        
//         // 2️⃣ Check for existing record
//         $existing = DB::table('pcb_store')
//             ->where('LOC', $validated['loc'])
//             ->where('PROCESS', $validated['process'])
//             ->first();

//         if (!$existing) {
//             return response()->json([
//                 'message' => 'Record not found for update',
//             ], 404);
//         }

//         // 3️⃣ Get existing documents
//         $existingDocs = $existing->DOC_PATH ? explode(',', $existing->DOC_PATH) : [];
//         $existingNames = $existing->DOC_NAME ? explode(',', $existing->DOC_NAME) : [];

//         // 4️⃣ Handle new file uploads
//         $newDocPaths = [];
//         $newDocNames = [];
        
//         if ($request->file('document')) {
//             foreach ($request->file('document') as $index => $file) {
//                 $path = $file->store('pollution_docs', 'public');
//                 $fileName = $request->input('doc_name')[$index] ?? $file->getClientOriginalName();
                
//                 $newDocPaths[] = $path;
//                 $newDocNames[] = $fileName;
//             }
//         }

//         // 5️⃣ Merge existing and new documents
//         $allDocPaths = array_merge($existingDocs, $newDocPaths);
//         $allDocNames = array_merge($existingNames, $newDocNames);

//         // 6️⃣ Update record
//       DB::table('pcb_store')
//             ->where('LOC', $validated['loc'])
//             ->where('PROCESS', $validated['process'])
//             ->update([
//                 'APPLY_DT'  => $validated['applyDate'],
//                 'COMMENTS'  => $validated['comments'],
//                 // 'DOC_PATH'  => json_encode($storedPaths),
//                'DOC_NAME'  => json_encode($newDocPaths)
//             ]);

//         // 7️⃣ Send email notification (if provided)
//         $emailSent = false;
//         if (!empty($validated['emails'])) {
//             $emailData = [
//                 'loc' => $validated['loc'],
//                 'process' => $validated['process'],
//                 'applyDate' => $validated['applyDate'],
//                 'comments' => $validated['comments'] ?? 'No comments provided',
//                 'documentCount' => count($newDocPaths),
//             ];

//             try {
//                 Mail::to($validated['emails'])->send(new EmailForm($emailData));
//                 $emailSent = true;
//                 Log::info('✅ Email sent successfully to: ' . implode(', ', $validated['emails']));
//             } catch (\Exception $e) {
//                 Log::error('❌ Email sending failed: ' . $e->getMessage());
//             }
//         }

//         // 8️⃣ Final response
//         return response()->json([
//             'success' => true,
//             'message' => 'Record updated successfully',
//             'emailSent' => $emailSent,
//             'recipients' => $validated['emails'] ?? [],
//         ]);

//     }

public function pcbStoreUpdt(Request $request)
{
    // 1️⃣ Validate request
    $validated = $request->validate([
        'loc'        => 'required|string',
        'process'    => 'required|string',
        'applyDate'  => 'required|date',
        'comments'   => 'nullable|string',
        'document'   => 'nullable|array',
        'document.*' => 'file|mimes:pdf,jpg,jpeg,png,doc,docx',
        'doc_name'   => 'nullable|array',
        'emails'     => 'nullable|array',
        'emails.*'   => 'email',
    ]);
    
    // 2️⃣ Check for existing record
    $existing = DB::table('pcb_store')
        ->where('LOC', $validated['loc'])
        ->where('PROCESS', $validated['process'])
        ->first();
        
    if (!$existing) {
        return response()->json([
            'message' => 'Record not found for update',
        ], 404);
    }
    
    // 3️⃣ Get existing documents (parse JSON if needed)
    $existingDocs = [];
    $existingNames = [];
    
    if ($existing->DOC_PATH) {
        $existingDocs = is_array($existing->DOC_PATH) 
            ? $existing->DOC_PATH 
            : json_decode($existing->DOC_PATH, true) ?? explode(',', $existing->DOC_PATH);
    }
    
    if ($existing->DOC_NAME) {
        $existingNames = is_array($existing->DOC_NAME) 
            ? $existing->DOC_NAME 
            : json_decode($existing->DOC_NAME, true) ?? explode(',', $existing->DOC_NAME);
    }
    
    // 4️⃣ Handle new file uploads
    $newDocPaths = [];
    $newDocNames = [];
    
    if ($request->file('document')) {
        foreach ($request->file('document') as $index => $file) {
            $path = $file->store('pollution_docs', 'public');
            $fileName = $request->input('doc_name')[$index] ?? $file->getClientOriginalName();
            
            $newDocPaths[] = $path;
            $newDocNames[] = $fileName;
        }
    }
    
    // 5️⃣ Merge existing and new documents
    $allDocPaths = array_merge($existingDocs, $newDocPaths);
    $allDocNames = array_merge($existingNames, $newDocNames);
    
    // 6️⃣ Update record
    DB::table('pcb_store')
        ->where('LOC', $validated['loc'])
        ->where('PROCESS', $validated['process'])
        ->update([
            'APPLY_DT'  => $validated['applyDate'],
            'COMMENTS'  => $validated['comments'],
            'DOC_PATH'  => json_encode($allDocPaths),  // ✅ Fixed: Store merged paths
            'DOC_NAME'  => json_encode($allDocNames),  // ✅ Fixed: Store merged names
           
        ]);
    
    // 7️⃣ Send email notification (if provided)
    $emailSent = false;
    $failedEmails = [];
    
    if (!empty($validated['emails'])) {
        $emailData = [
            'loc' => $validated['loc'],
            'process' => $validated['process'],
            'applyDate' => $validated['applyDate'],
            'comments' => $validated['comments'] ?? 'No comments provided',
            'documentCount' => count($newDocPaths),
            'totalDocuments' => count($allDocPaths),
        ];
        
        // Send to each email individually to track failures
        foreach ($validated['emails'] as $email) {
            try {
                Mail::to($email)->send(new EmailForm($emailData));
                Log::info('✅ Email sent successfully to: ' . $email);
                $emailSent = true;
            } catch (\Exception $e) {
                Log::error('❌ Email sending failed to ' . $email . ': ' . $e->getMessage());
                $failedEmails[] = $email;
            }
        }
    }
    
    // 8️⃣ Final response
    return response()->json([
        'success' => true,
        'message' => 'Record updated successfully',
        'emailSent' => $emailSent,
        'recipients' => $validated['emails'] ?? [],
        'failedEmails' => $failedEmails,
        'totalDocuments' => count($allDocPaths),
    ]);
}












//     public function pcbStoreUpdt(Request $request)
//     {
//         // 1️⃣ Validate request
//         $validated = $request->validate([
//             'loc'        => 'required|string',
//             'process'    => 'required|string',
//             'applyDate'  => 'required|date',
//             'comments'   => 'nullable|string',
//             'document'   => 'nullable|array',
//             'document.*' => 'file|mimes:pdf,jpg,jpeg,png',
//             'doc_name'   => 'nullable|array',
//             'emails'      => 'nullable|array'
//         ]);

//         // 2️⃣ Look for existing record
//         $existing = DB::table('pcb_store')
//             ->where('LOC', $validated['loc'])
//             ->where('PROCESS', $validated['process'])
//             ->first();

//         if (!$existing) {
//             return response()->json([
//                 'message' => 'Record not found for update'
//             ], 404);
//         }
// $newDocPaths = [];
// if ($request->file('document')) {
//     foreach ($request->file('document') as $index => $file) {
//         $path = $file->store('pollution_docs', 'public');
//         $newDocPaths[] = [
//             'stored_path' => $path,
//             'file_name'   => $request->input('doc_name')[$index] ?? $file->getClientOriginalName(),
//         ];
//     }
// }
    

//         // 4️⃣ Update record
//         DB::table('pcb_store')
//             ->where('LOC', $validated['loc'])
//             ->where('PROCESS', $validated['process'])
//             ->update([
//                 'APPLY_DT'  => $validated['applyDate'],
//                 'COMMENTS'  => $validated['comments'],
//                 // 'DOC_PATH'  => json_encode($storedPaths),
//                'DOC_NAME'  => json_encode($newDocPaths)
//             ]);

//                \Mail::to($validated['emails'])->send(
//         new \App\Mail\EmailForm($lead)
//     );

//         return response()->json([
//             'message' => 'Record updated successfully',
    
//         ]);
//     }
//----------------------------------delete edit modal files/docs-------------------------
    public function deleteEditFile(Request $request) {
        $plant = $request->input('plant');
        $process = $request->input('process');
        $docPath = $request->input('docPath');
    
        // Fetch the store record
        $record = DB::table('pcb_store')
            ->where('LOC', $plant)
            ->where('PROCESS', $process)
            ->first();
    
        if (!$record) {
            return response()->json(['error' => 'Record not found'], 404);
        }
    
        $paths = explode(',', $record->DOC_PATH);
        $names = explode(',', $record->DOC_NAME);
    
        // Remove the requested file
        $index = array_search($docPath, $paths);
        if ($index !== false) {
            array_splice($paths, $index, 1);
            array_splice($names, $index, 1);
        }
    
        // Save back
        DB::table('pcb_store')
            ->where('LOC', $plant)
            ->where('PROCESS', $process)
            ->update([
                'DOC_PATH' => implode(',', $paths),
                'DOC_NAME' => implode(',', $names)
            ]);


 



        return response()->json(['success' => true]);
    }
    
   public function getEmails()
    {
        $Email = DB::table('emails')
                 ->select('SNO', 'EMAIL')
            ->orderBy('SNO')
            ->get();

        return response()->json($Email);
    }
}
