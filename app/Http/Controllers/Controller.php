<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Query-Parameter als String; Arrays o. Ä. (z. B. ?search[]=x) werden ignoriert.
     */
    protected function queryString(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) ? trim($value) : '';
    }
}
