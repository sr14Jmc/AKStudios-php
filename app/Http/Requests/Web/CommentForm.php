<?php

/**
 * Comentario de un lector en Actualidad AK: nombre y texto (más el campo
 * trampa antispam). La revisión de enlaces la hace Domain\News.
 */

namespace App\Http\Requests\Web;

class CommentForm extends PublicFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'body' => ['required', 'string', 'min:3', 'max:1000'],
            // Campo trampa: oculto para personas; si viene lleno, es un robot.
            'website' => ['nullable', 'max:0'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Escribe tu nombre',
            'name.min' => 'Escribe tu nombre',
            'name.max' => 'Máximo 80 caracteres',
            'body.required' => 'Escribe tu comentario',
            'body.min' => 'Escribe tu comentario',
            'body.max' => 'Máximo 1000 caracteres',
        ] + parent::messages();
    }
}
