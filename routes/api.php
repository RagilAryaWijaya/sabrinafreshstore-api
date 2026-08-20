<?php
use App\Http\Controllers\ApiController;
use Illuminate\Support\Facades\Route;
Route::post('/register',[ApiController::class,'register']); Route::post('/login',[ApiController::class,'login']); Route::get('/products',[ApiController::class,'products']); Route::post('/midtrans/notification',[ApiController::class,'notification']);
Route::middleware('auth:sanctum')->group(function(){ Route::get('/me',fn(Illuminate\Http\Request $r)=>$r->user()); Route::put('/profile',[ApiController::class,'updateProfile']); Route::get('/orders',[ApiController::class,'orders']); Route::post('/checkout',[ApiController::class,'checkout']); Route::middleware('admin')->group(function(){Route::get('/admin/products',[ApiController::class,'adminProducts']);Route::post('/admin/products',[ApiController::class,'storeProduct']);Route::put('/admin/products/{product}',[ApiController::class,'updateProduct']);Route::delete('/admin/products/{product}',[ApiController::class,'deleteProduct']);});});
