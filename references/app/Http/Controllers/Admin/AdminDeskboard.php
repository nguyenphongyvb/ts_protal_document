<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\View;


class AdminDeskboard extends Controller
{
    function __construct(){
        // view name space
        $this->view = array();
        $this->view['dir'] = 'deskboard';

        //css and js
        $this->static = array();
        $this->static['css'] = array();
        $this->static['css'][] = 'assets/common/css/bootstrap5/bootstrap.min.css';
        $this->static['css'][] = '/assets/admin/css/layout.css';

        $this->static['js'] = array();
        $this->static['js'][] = 'assets/common/js/bootstrap5/bootstrap.min.js';
        $this->static['js'][] = 'https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js';



        // menu bar
        $menu = array();
        $menu['active'] = 'home';
        $menu['name_lv1'] = 'home';
        $menu['name_lv2'] = 'home';

        //share
        view::share([
            'menu'=>$menu,
        ]);

    }
    public function show(){
        $this->static['css'][] = '/assets/admin/css/deskboard.css';

        return view('admin.pages.'. $this->view['dir'].'.show',[
            'static' => $this->static,
        ]);
    }
}
