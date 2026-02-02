<?php

namespace App\Http\Controllers\Dashboard;

use File;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class DatabaseBackupController extends Controller
{
    public function index()
    {
        $backupDirectory = storage_path('app/Laravel');
        
        // Create directory if it doesn't exist
        if (!File::isDirectory($backupDirectory)) {
            File::makeDirectory($backupDirectory, 0777, true, true);
        }

        return view('database.index', [
            'files' => File::allFiles($backupDirectory)
        ]);
    }

    public function create()
    {
        try {
            // Ensure the Laravel backup directory exists
            $backupDirectory = storage_path('app/Laravel');
            if (!File::isDirectory($backupDirectory)) {
                File::makeDirectory($backupDirectory, 0777, true, true);
            }

            // Use a simpler command that should work in most environments
            // For Windows cmd.exe, use the correct syntax with &&
            $command = 'cd /d "' . base_path() . '" && php artisan backup:run --only-db --disable-notifications';
            
            // Execute the command and capture output
            $output = [];
            $exitCode = 0;
            
            exec($command . ' 2>&1', $output, $exitCode);
            
            $outputString = implode("\n", $output);

            // Check if the command was successful
            if ($exitCode === 0) {
                return Redirect::route('backup.index')->with('success', 'Sauvegarde de la base de données réussie!');
            } else {
                Log::error('Backup command failed with output: ' . $outputString);
                return Redirect::route('backup.index')->with('error', "Échec de la sauvegarde. Code: $exitCode | Détails: " . substr($outputString, 0, 500));
            }
        } catch (\Exception $e) {
            // Log the error
            Log::error('Database backup failed: ' . $e->getMessage());

            // Return an error message
            return Redirect::route('backup.index')->with('error', 'Échec de la sauvegarde de la base de données : ' . $e->getMessage());
        }
    }

    public function download(String $getFileName)
    {
        // Download the specified backup file
        $path = storage_path('app/Laravel/' . $getFileName);

        return response()->download($path);
    }

    public function delete(String $getFileName)
    {
        // Delete the specified backup file
        Storage::delete('Laravel/' . $getFileName);

        return Redirect::route('backup.index')->with('success', 'Sauvegarde de la base de données supprimée avec succès!');
    }

    /**
     * Get the PHP executable path
     */
    private function getPhpExecutable()
    {
        // First try to get from PHP_BINDIR
        if (defined('PHP_BINDIR')) {
            $phpPath = PHP_BINDIR . DIRECTORY_SEPARATOR . 'php';
            if (file_exists($phpPath)) {
                return $phpPath;
            }
        }

        // Try common Windows paths
        $commonPaths = [
            'C:\\xampp\\php\\php.exe',
            'C:\\wamp\\bin\\php\\php.exe', 
            'C:\\Program Files\\xampp\\php\\php.exe',
            'C:\\Program Files (x86)\\xampp\\php\\php.exe',
        ];

        foreach ($commonPaths as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }

        // Fallback to just 'php' and hope it's in PATH
        return 'php';
    }
}
