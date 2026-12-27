<?php

namespace App\Http\Requests\Support;

class OpenTicketRequest extends PostMessageRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['subject' => ['required', 'string', 'max:150'], ...parent::rules()];
    }
}
