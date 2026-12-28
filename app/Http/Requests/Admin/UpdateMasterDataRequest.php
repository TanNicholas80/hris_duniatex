<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Support\MasterDataRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMasterDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $config = MasterDataRegistry::resolve((string) $this->route('type'));
        $id = (int) $this->route('id');

        $rules = [
            'name' => ['required', 'string', 'max:150', Rule::unique($config['table'], 'name')->ignore($id)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];

        if ($config['flag_column'] !== null) {
            $rules[$config['flag_column']] = ['nullable', 'boolean'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama data master wajib diisi.',
            'name.unique' => 'Nama data master tersebut sudah terdaftar.',
            'name.max' => 'Nama data master maksimal 150 karakter.',
        ];
    }
}
