<?php

use App\Http\Controllers\api\ProcessController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/
Route::post('signup',[ProcessController::class,'signup']);
Route::post('login',[ProcessController::class,'login']);
Route::post('logout',[ProcessController::class,'logout']);

Route::group(['middleware' => ['user']], function () {
Route::post('addProcess',[ProcessController::class,'addProcess']);
Route::post('createProcess',[ProcessController::class,'createProcess']);
Route::post('createCategory',[ProcessController::class,'createCategory']);
Route::post('createTag',[ProcessController::class,'createTag']);
Route::post('createItem',[ProcessController::class,'createItem']);
Route::post('createDependence',[ProcessController::class,'createDependence']);
});
Route::post('updateProcessLogo',[ProcessController::class,'updateProcessLogo']);
Route::delete('deleteProcess',[ProcessController::class,'deleteProcess']);
Route::get('getAllProcess',[ProcessController::class,'getAllProcess']);
Route::get('getProcessDataBySearch',[ProcessController::class,'getProcessDataBySearch']);
Route::get('getByIdProcess',[ProcessController::class,'getByIdProcess']);


