<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Rera;

class ReraController extends Controller
{
    public function reraStore(Request $request)
    {
        // ✅ Validate request first
        $validated = $request->validate([
            'PLANT_NAME'      => 'required|string|max:255',
            'PROCESS_TYPE'    => 'required|string|max:255',
            'APPLICATION_DATE'=> 'required|date',
             'UPLOAD_DOC'   => 'nullable|array',
              'UPLOAD_DOC.*' => 'file|mimes:pdf,jpg,png,docx|max:2048',
            'PROJECT_NAME'    => 'required|string|max:255',
            'ADDRESS'         => 'required|string|max:500',
            'COMMENTS'        => 'nullable|string|max:500'
        ]);

$uploadDocPaths = [];
if ($request->hasFile('UPLOAD_DOC')) {
    foreach ($request->file('UPLOAD_DOC') as $file) {
        // store file
        $path = $file->store('uploads/rera_docs', 'public');

        // get only original filename (without path)
        $uploadDocPaths[] = $file->getClientOriginalName(); 
        // if you want only name without extension:
        // $uploadDocPaths[] = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
    }
}

        // ✅ Store into database
        $rera = Rera::create([
            'PLANT_NAME'      => $validated['PLANT_NAME'],
            'PROCESS_TYPE'    => $validated['PROCESS_TYPE'],
            'APPLICATION_DATE'=> $validated['APPLICATION_DATE'],
            'UPLOAD_DOC'      => json_encode($uploadDocPaths),
            'PROJECT_NAME'    => $validated['PROJECT_NAME'],
            'ADDRESS'         => $validated['ADDRESS'],
            'COMMENTS'        => $validated['COMMENTS'] ?? null,
        ]);

        // ✅ Return response
        return response()->json([
            'message' => 'Rera record created successfully!',
            'data' => $rera
        ], 201);
    }


    // ✅ GET all records
    public function index()
    {
        $rera = Rera::all();
        return response()->json([
            'message' => 'Rera records fetched successfully!',
            'data' => $rera
        ], 200);
    }

    // ✅ GET single record by ID (SNO)
    public function show($id)
    {
        $rera = Rera::find($id);

        if (!$rera) {
            return response()->json([
                'message' => 'Rera record not found!',
            ], 404);
        }

        return response()->json([
            'message' => 'Rera record fetched successfully!',
            'data' => $rera
        ], 200);
    }
}

