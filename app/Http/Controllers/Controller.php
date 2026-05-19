<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\authorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;

abstract class Controller
{
    use authorizesRequests, ValidatesRequests;
}
