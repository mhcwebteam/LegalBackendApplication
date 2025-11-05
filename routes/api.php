
<?php

use App\Http\Controllers\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProcessController;
use App\Http\Controllers\AirportController;
use App\Http\Controllers\WaterController;
use App\Http\Controllers\ReraController;
use App\Http\Controllers\AmendmentController;
use App\Http\Controllers\MasterController;
// MasterController

Route::get('/test', function () {
    return response()->json(['message' => 'API is working']);
});

Route::post('/login', [AuthController::class, 'login']);
Route::get('processname', [ProcessController::class, 'getProcessName']);

Route::get('/pcb-store/{loc}', [ProcessController::class, 'getPcbStoreByLoc']);
Route::post('/pollution-update', [ProcessController::class, 'pollutionUpdate']);
Route::post('/pcb-store-update', [ProcessController::class, 'pcbStoreUpdt']);

Route::get('/pcb-processes', [ProcessController::class, 'getProcesses']);
// Route::get('/pcb-details', [ProcessController::class, 'getDetails']);

Route::get('/pcb-emails', [ProcessController::class, 'getEmails']);

Route::post('/pollution-submit', [ProcessController::class, 'store']);
Route::get('/plants', [ProcessController::class, 'getPlants']);
Route::get('/amnd_plants', [AmendmentController::class, 'getamnd_Plants']);
Route::get('/categories/{plant}', [AmendmentController::class, 'getCategoriesForPlant']);

Route::post('/amendments',[AmendmentController::class, 'store']);
Route::post('/airport-amendment-submit', [AmendmentController::class, 'updtAirportAmendment']);
Route::post('/ec-amendment-submit', [AmendmentController::class, 'submitAmendmentEC']);
Route::post('/ec-amendment-updt', [AmendmentController::class, 'updtAmendmentEC']);
Route::post('/ec-amendment-update', [AmendmentController::class, 'amend_updt_ec']);
Route::post('/cfe-amendment-submit', [AmendmentController::class, 'submitAmendmentCFE']);
Route::post('/cfe-amendment-updt', [AmendmentController::class, 'updtAmendmentCFE']);
Route::post('/cfe-amendment-update', [AmendmentController::class, 'amend_updt_cfe']);
Route::get('/amendment-data/{loc}/{process}', [AmendmentController::class, 'getAmendmentData']);
Route::get('/amendments/{loc}/{process}',[AmendmentController::class, 'check']);
Route::post('/delete-amendment-file',[AmendmentController::class, 'deleteAmendmentFile']);
Route::post('/delete-edit-file',[ProcessController::class, 'deleteEditFile']);

Route::post('/check-plant-exists', [ProcessController::class, 'checkPlant']);

//-------------airport----------------
Route::get('/airport-process', [AirportController::class, 'getProcesses']);
Route::post('/airport-submit', [AirportController::class, 'store']); 
Route::post('/airport-modify', [AirportController::class, 'airportModify']);
Route::post('/airport-update', [AirportController::class, 'airportStoreUpdt']);
Route::get('/airport-plants', [AirportController::class, 'getPlants']);
Route::get('/airport-data', [AirportController::class, 'getStepData']);
Route::get('/airport-step-details/{plant}/{process}', [AirportController::class, 'getStepDetails']);
Route::get('/airport-amendment-status', [AirportAmendmentController::class, 'checkStatus']);

//-------------water----------------
Route::get('/water-process', [WaterController::class, 'getProcesses']);
Route::get('/water-plants', [WaterController::class, 'getPlants']);
Route::post('/water-submit', [WaterController::class, 'store']);
Route::post('/water-modify', [WaterController::class, 'waterModify']);
Route::post('/water-update', [WaterController::class, 'waterStoreUpdt']);
Route::get('/water-data', [WaterController::class, 'getStepData']);
Route::delete('/water/document', [WaterController::class, 'deleteDocument']);
Route::get('/water-step-details/{plant}/{process}', [WaterController::class, 'getStepDetails']);


//-----------------GHMC----------------------
Route::post('GHMC-modify',[WaterController::class, 'GhmcModify']);
Route::get('/get-loc', [WaterController::class, 'getAllGHMC']);
Route::get('/get-all', [WaterController::class, 'getTotalGHMC']);
Route::post('ghmc-data-store',[WaterController::class, 'ghmcDataStore']);
Route::get('/GHMC-data', [WaterController::class, 'getPlantGhmc']);
Route::get('/GHMC-process', [WaterController::class, 'getGhmcProcess']);
Route::post('/GHMC-update', [WaterController::class, 'GhmcUpdate']);
Route::post('unique-plant-gen',[MasterController::class, 'getRandomNewPlant']);
// GhmcUpdate
Route::get('/GHMC-step-details/{plant}/{process}', [WaterController::class, 'getGhmcDetails']);



//-----------------------HMDA----------------------------------

Route::get('/HMDA-process', [WaterController::class, 'getHmdaProcess']);


//--------------rera---------------------------
Route::post('rera-data',[ReraController::class,'reraStore']);

//-----------------master-------------------------------
// POST - Insert new master data
Route::post('/master-submit', [MasterController::class, 'Master']);

// GET - Fetch records by LOC
Route::get('/master/{loc}', [MasterController::class, 'getByLoc']);

Route::get('/master', [MasterController::class, 'GetMasterDataAll']); 
?>
