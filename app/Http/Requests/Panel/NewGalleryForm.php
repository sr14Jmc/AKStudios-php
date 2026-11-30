<?php

/**
 * Nueva galería sin reserva (Panel → Galerías → Nueva galería): para
 * clientes que contrataron en persona o por WhatsApp. Pide el nombre y el
 * WhatsApp del cliente, el título y cuántas fotos elige.
 */

namespace App\Http\Requests\Panel;

class NewGalleryForm extends PanelFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'fullName' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9\s-]{7,20}$/'],
            'title' => ['required', 'string', 'min:3', 'max:80'],
            'selectionLimit' => ['required', 'integer', 'min:0', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'fullName.*' => 'Escribe el nombre del cliente',
            'phone.*' => 'Escribe un número de WhatsApp válido',
            'title.*' => 'Escribe un título',
            'selectionLimit.*' => 'Un número de 0 a 2000',
        ];
    }

    /** @return array{contact: array{fullName: string, phone: string}, title: string, selectionLimit: int} */
    public function payload(): array
    {
        $v = $this->validated();

        return [
            'contact' => ['fullName' => trim($v['fullName']), 'phone' => trim($v['phone'])],
            'title' => trim($v['title']),
            'selectionLimit' => (int) $v['selectionLimit'],
        ];
    }
}
