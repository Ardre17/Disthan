<?php
// Copiar dentro del grupo Route::middleware('auth')->group(...) de routes/web.php.
use App\Http\Controllers\DalsaGuideController;
Route::prefix('dalsa/guias')->name('dalsa.guides.')->controller(DalsaGuideController::class)->group(function(){
 Route::get('/','index')->name('index');
 Route::get('/crear','create')->name('create');
 Route::post('/','store')->name('store');
 Route::get('/kardex','kardex')->name('kardex');
 Route::get('/{guide}/imprimir','print')->whereNumber('guide')->name('print');
 Route::get('/{guide}','show')->whereNumber('guide')->name('show');
 Route::post('/{guide}/confirmar','confirm')->whereNumber('guide')->name('confirm');
});