<?php

namespace App\Http\Controllers;

use App\Models\ModelConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ModelConfigController extends Controller
{
    /**
     * Display the model configuration page.
     */
    public function index(): Response
    {
        $user = Auth::user();
        $config = ModelConfig::where('user_id', $user->id)->first();
        
        return Inertia::render('apps/ModelConfig', [
            'apiKey' => $config ? $config->masked_api_key : ''
        ]);
    }

    /**
     * Store or update the model configuration.
     */
    public function store(Request $request)
    {
        $request->validate([
            'api_key' => 'required|string|min:10'
        ], [
            'api_key.required' => 'API Key wajib diisi',
            'api_key.min' => 'API Key minimal 10 karakter'
        ]);

        $user = Auth::user();
        
        ModelConfig::updateOrCreate(
            ['user_id' => $user->id],
            [
                'api_key' => $request->api_key,
                'model_name' => 'ibm-granite/granite-3.3-8b-instruct',
                'is_active' => true
            ]
        );

        return redirect()->back()->with('success', 'Konfigurasi berhasil disimpan');
    }

    /**
     * Get the current user's model configuration.
     */
    public function show()
    {
        $user = Auth::user();
        $config = ModelConfig::where('user_id', $user->id)->first();
        
        return response()->json([
            'config' => $config ? [
                'model_name' => $config->model_name,
                'is_active' => $config->is_active,
                'masked_api_key' => $config->masked_api_key
            ] : null
        ]);
    }
}
