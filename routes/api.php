<?php

use Illuminate\Http\Request;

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

Route::middleware('auth:api')->get('/user', function (Request $request) {
    return $request->user();
});

Route::get('loyalty/{userId}/transactions', 'LoyaltyLedgerController@index');
Route::post('loyalty/redeem', 'LoyaltyLedgerController@redeem');
Route::post('loyalty/expire', 'LoyaltyLedgerController@expireOldPoints');
Route::post('loyalty/reverse/{transactionId}', 'LoyaltyLedgerController@reverse');
