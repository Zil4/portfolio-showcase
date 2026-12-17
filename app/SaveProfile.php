<?php

namespace App;

use App\Models\Profile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class SaveProfile
{
    public function handle(FormRequest $request, array $fields): void
    {
        $profile = Profile::current();
        $excluded = $fields;
        foreach ($fields as $field) {
            $excluded[] = 'remove_'.$field;
        }
        $profile->fill($request->safe()->except($excluded));
        $uploaded = [];
        $obsolete = [];

        try {
            foreach ($fields as $field) {
                $file = $request->file($field);
                if (! $file && ! $request->boolean('remove_'.$field)) {
                    continue;
                }

                $column = $field.'_path';
                if ($profile->$column) {
                    $obsolete[] = $profile->$column;
                }

                $path = $file?->store('profile', 'local');
                if ($path === false) {
                    throw ValidationException::withMessages([$field => 'Berkas gagal disimpan. Coba lagi.']);
                }
                if ($path) {
                    $uploaded[] = $path;
                }
                $profile->$column = $path;
            }

            $profile->saveOrFail();
        } catch (Throwable $error) {
            Storage::disk('local')->delete($uploaded);
            throw $error;
        }

        Storage::disk('local')->delete($obsolete);
    }
}
