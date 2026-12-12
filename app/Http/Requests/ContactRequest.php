<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Line breaks in either would be an attempt at header injection.
            'name' => ['required', 'string', 'max:100', 'not_regex:/[\r\n]/'],
            'email' => ['required', 'string', 'max:254', 'email:rfc', 'not_regex:/[\r\n]/'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Please add your name',
            'email.*' => 'Enter a valid email address',
            'message.required' => 'Tell us a little more (10+ characters)',
            'message.min' => 'Tell us a little more (10+ characters)',
            'message.max' => 'Please keep your message under 5,000 characters',
        ];
    }

    /** A hidden field people never see. Only a script fills it in. */
    public function looksAutomated(): bool
    {
        return filled($this->input('website'));
    }
}
