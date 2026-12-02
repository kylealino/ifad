<?php

namespace App\Controllers\Fods;

use App\Controllers\BaseController;

class MyDashboardDev extends BaseController
{
    public function index(){
        if (!session('__xsys_myuserzicas_is_logged__')) {
            return view('MyLogin');
        }

        return view('fods/MyDashboardDev');
    }

}
